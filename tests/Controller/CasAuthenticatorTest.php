<?php

namespace Iepg\Bundle\Cas\Tests\Controller;

use Iepg\Bundle\Cas\Controller\CasAuthenticator;
use Iepg\Bundle\Cas\Security\CasClient;
use Iepg\Bundle\Cas\Security\CasUserFactory;
use Iepg\Bundle\Cas\Security\RoleMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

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

    /**
     * @param array<string, mixed> $config
     */
    private function authenticator(array $config): CasAuthenticator
    {
        $config += [
            'cas_dispatcher_name' => '',
            'cas_user_unknown' => '',
            'user_attributes' => [],
            'roles' => ['attribute' => 'seeAlso', 'mapping' => []],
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
        );
    }
}
