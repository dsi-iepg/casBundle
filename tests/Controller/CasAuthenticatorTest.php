<?php

namespace Iepg\Bundle\Cas\Tests\Controller;

use Iepg\Bundle\Cas\Controller\CasAuthenticator;
use Iepg\Bundle\Cas\Security\CasClient;
use Iepg\Bundle\Cas\Security\CasIdentity;
use Iepg\Bundle\Cas\Security\CasUser;
use Iepg\Bundle\Cas\Security\CasUserFactory;
use Iepg\Bundle\Cas\Security\CasUserResolutionException;
use Iepg\Bundle\Cas\Security\CasUserResolverInterface;
use Iepg\Bundle\Cas\Security\RoleMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

final class CasAuthenticatorTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SESSION['phpCAS']);
    }

    #[Test]
    #[DataProvider('unknownUserRoutes')]
    public function itSendsAUserKnownByCasButNotByTheAppToTheUnknownUserPage(string $configuredRoute, string $expectedUrl): void
    {
        $_SESSION['phpCAS']['user'] = 'delacouv';

        $response = $this->authenticator(['cas_user_unknown' => $configuredRoute])
            ->onAuthenticationFailure(new Request(), new AuthenticationException());

        self::assertSame($expectedUrl, $response?->headers->get('Location'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unknownUserRoutes(): iterable
    {
        yield 'configured route' => ['app_no_access', '/no-access'];
        yield 'empty: bundle page' => ['', '/cas_unknow-home'];
        yield 'missing route: bundle page' => ['app_missing', '/cas_unknow-home'];
    }

    #[Test]
    public function itSendsAUserNotAuthenticatedByCasToTheDispatcher(): void
    {
        $response = $this->authenticator(['cas_user_unknown' => 'app_no_access'])
            ->onAuthenticationFailure(new Request(), new AuthenticationException());

        self::assertSame('/cas_dispatcher', $response?->headers->get('Location'));
    }

    private const array ATTRIBUTES = [
        'displayName' => ['Vincent Delacour'],
        'clientIpAddress' => ['192.0.2.10'],
        'seeAlso' => ['cn=dev,ou=groupes', 'cn=autre,ou=groupes'],
    ];

    #[Test]
    public function withoutMappingNorResolverTheAppProviderLoadsTheUserAndAttributesAreNotRead(): void
    {
        $passport = $this->authenticator([])->createPassport('delacouv', static fn (): never => throw new \LogicException('attributes read'));

        self::assertSame('delacouv', $passport->getBadge(UserBadge::class)?->getUserIdentifier());
    }

    #[Test]
    public function theDefaultResolverGivesACasUserWithTheMappedRoles(): void
    {
        $passport = $this->authenticator(['roles' => ['attribute' => 'seeAlso', 'mapping' => ['ROLE_DEV' => ['cn=dev,ou=groupes']]], 'user_attributes' => ['displayName']])
            ->createPassport('delacouv', static fn (): array => self::ATTRIBUTES);

        $user = $passport->getUser();
        self::assertInstanceOf(CasUser::class, $user);
        self::assertSame(['ROLE_DEV'], $user->getRoles());
        self::assertSame('Vincent Delacour', $user->getFirstAttribute('displayName'));
        self::assertSame([], $user->getAttribute('clientIpAddress'));
    }

    #[Test]
    public function theDefaultResolverRefusesAUserWithoutRole(): void
    {
        try {
            $this->authenticator(['roles' => ['attribute' => 'seeAlso', 'mapping' => ['ROLE_DEV' => ['cn=nobody']]]])
                ->createPassport('delacouv', static fn (): array => self::ATTRIBUTES);
            self::fail('A user without role must be refused.');
        } catch (CasUserResolutionException $exception) {
            self::assertSame(CasUserResolutionException::NO_ROLE, $exception->getErrorCode());
        }
    }

    #[Test]
    public function aCustomResolverReceivesTheCasIdentityAndDecides(): void
    {
        $resolver = new class implements CasUserResolverInterface {
            public ?CasIdentity $identity = null;

            public function resolve(CasIdentity $identity): UserInterface
            {
                $this->identity = $identity;

                //---- sans rôle CAS, le résolveur peut quand même accepter (rôles venant d'ailleurs)
                return new InMemoryUser($identity->login, null, ['ROLE_MANAGER']);
            }

            public function supportsClass(string $class): bool
            {
                return InMemoryUser::class === $class;
            }
        };

        $passport = $this->authenticator(['user_resolver' => 'app.resolver', 'user_attributes' => ['displayName']], $resolver)
            ->createPassport('delacouv', static fn (): array => self::ATTRIBUTES);

        self::assertSame(['ROLE_MANAGER'], $passport->getUser()->getRoles());
        self::assertEquals(new CasIdentity('delacouv', [], ['displayName' => ['Vincent Delacour']]), $resolver->identity);
    }

    #[Test]
    public function aFailingResolverRefusesTheLoginWithTheGenericCode(): void
    {
        $resolver = new class implements CasUserResolverInterface {
            public function resolve(CasIdentity $identity): UserInterface
            {
                throw new \RuntimeException('referential timeout');
            }

            public function supportsClass(string $class): bool
            {
                return false;
            }
        };

        try {
            $this->authenticator(['user_resolver' => 'app.resolver'], $resolver)->createPassport('delacouv', static fn (): array => []);
            self::fail('A failing resolver must refuse the login.');
        } catch (CasUserResolutionException $exception) {
            self::assertSame(CasUserResolutionException::ERROR, $exception->getErrorCode());
            self::assertSame('referential timeout', $exception->getPrevious()?->getMessage());
        }
    }

    #[Test]
    #[DataProvider('errorCodes')]
    public function theRefusalCodeIsStoredForTheUnknownUserPage(AuthenticationException $exception, string $expectedCode): void
    {
        $_SESSION['phpCAS']['user'] = 'delacouv';
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));

        $this->authenticator([])->onAuthenticationFailure($request, $exception);

        self::assertSame($expectedCode, $request->getSession()->get(CasAuthenticator::ERROR_CODE_SESSION_KEY));
    }

    /**
     * @return iterable<string, array{AuthenticationException, string}>
     */
    public static function errorCodes(): iterable
    {
        yield 'resolver code' => [new CasUserResolutionException('source_unavailable', 'referential down'), 'source_unavailable'];
        yield 'user unknown to the app provider' => [new UserNotFoundException(), CasUserResolutionException::UNKNOWN_USER];
        yield 'anything else' => [new AuthenticationException('secret detail'), CasUserResolutionException::ERROR];
    }

    /**
     * @param array<string, mixed> $config
     */
    private function authenticator(array $config, ?CasUserResolverInterface $resolver = null): CasAuthenticator
    {
        $config += [
            'cas_dispatcher_name' => '',
            'cas_user_unknown' => '',
            'user_attributes' => [],
            'roles' => ['attribute' => 'seeAlso', 'mapping' => []],
            'user_resolver' => null,
        ];

        $routes = new RouteCollection();
        foreach (['cas_dispatcher' => '/cas_dispatcher', 'cas_unknow-home' => '/cas_unknow-home', 'app_no_access' => '/no-access'] as $name => $path) {
            $routes->add($name, new Route($path));
        }

        return new CasAuthenticator(
            $config,
            new UrlGenerator($routes, new RequestContext()),
            new CasClient($config, '/project', new RequestStack()),
            new RoleMapper($config),
            new CasUserFactory($config),
            $resolver,
        );
    }
}
