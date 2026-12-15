<?php

namespace Iepg\Bundle\Cas\Controller;

use Iepg\Bundle\Cas\Security\CasClient;
use Iepg\Bundle\Cas\Security\CasUserFactory;
use Iepg\Bundle\Cas\Security\CasUserResolutionException;
use Iepg\Bundle\Cas\Security\CasUserResolverInterface;
use Iepg\Bundle\Cas\Security\RoleMapper;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class CasAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    use TargetPathTrait;

    //---- clé de session du code d'erreur affiché par la page « inconnu » (lu puis supprimé par CasController)
    public const string ERROR_CODE_SESSION_KEY = '_cas_connection.error_code';

    public function __construct(
        private readonly array $casConfig,
        private readonly UrlGeneratorInterface $router,
        private readonly CasClient $casClient,
        private readonly RoleMapper $roleMapper,
        private readonly CasUserFactory $casUserFactory,
        //---- résolveur de "user_resolver", CasUserFactory par défaut (alias posé par CasConnectionExtension)
        private readonly ?CasUserResolverInterface $userResolver = null,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    public function supports(Request $request): ?bool
    {
        return ($request->getMethod() === 'GET' &&
            $request->attributes->get('_route') === 'cas_login'
        );
    }

    public function authenticate(Request $request): Passport
    {
        return $this->createPassport($this->casClient->authenticate(), $this->casClient->getAttributes(...));
    }

    /**
     * Passeport d'un login validé par le CAS, sans appel à phpCAS (testable).
     *
     * @internal public pour être testé
     *
     * @param callable(): array<string, list<string>> $attributes lu seulement si le mapping ou un résolveur est actif
     */
    public function createPassport(string $username, callable $attributes): Passport
    {
        //---- sans mapping ni résolveur : l'utilisateur et ses rôles viennent du provider de l'application
        if (!$this->roleMapper->isEnabled() && !$this->hasCustomResolver()) {
            return new SelfValidatingPassport(new UserBadge($username));
        }

        //---- sinon : identité CAS (rôles du mapping, attributs gardés) => résolveur, qui décide seul (refus compris)
        $casAttributes = $attributes();
        $identity = $this->casUserFactory->identity($username, $this->roleMapper->map($casAttributes), $casAttributes);
        $resolver = $this->userResolver ?? $this->casUserFactory;

        try {
            $user = $resolver->resolve($identity);
        } catch (AuthenticationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            //---- une panne du résolveur (web service…) refuse la connexion au lieu de donner une erreur 500
            throw new CasUserResolutionException(CasUserResolutionException::ERROR, $exception->getMessage(), $exception);
        }

        return new SelfValidatingPassport(new UserBadge($username, static fn () => $user));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        //---- la page demandée avant la connexion (stockée en session par le firewall) gagne toujours
        $session = $request->hasSession() ? $request->getSession() : null;
        $targetPath = $session ? $this->getTargetPath($session, $firewallName) : null;

        if (null !== $targetPath) {
            $this->removeTargetPath($session, $firewallName);

            return new RedirectResponse($targetPath);
        }

        return new RedirectResponse($this->generateDispatcherUrl());
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        //---- authentifié par le CAS mais refusé par l'application : code seulement à l'écran, détail dans les logs
        if (null != ($_SESSION['phpCAS']['user'] ?? null)) {
            $code = self::errorCode($exception);
            $this->logger?->warning('CAS login refused for "{login}" with code "{code}": {reason}', [
                'login' => $_SESSION['phpCAS']['user'],
                'code' => $code,
                'reason' => $exception->getMessage(),
                'exception' => $exception,
            ]);

            if ($request->hasSession()) {
                $request->getSession()->set(self::ERROR_CODE_SESSION_KEY, $code);
            }

            return new RedirectResponse(
                $this->generateConfiguredUrl($this->casConfig['cas_user_unknown'], 'cas_unknow-home')
            );
        }

        return new RedirectResponse($this->generateDispatcherUrl());
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return new RedirectResponse(
            $this->router->generate('cas_login')
        );
    }

    private function hasCustomResolver(): bool
    {
        return null !== ($this->casConfig['user_resolver'] ?? null);
    }

    private static function errorCode(AuthenticationException $exception): string
    {
        return match (true) {
            $exception instanceof CasUserResolutionException => $exception->getErrorCode(),
            $exception instanceof UserNotFoundException => CasUserResolutionException::UNKNOWN_USER,
            default => CasUserResolutionException::ERROR,
        };
    }

    private function generateDispatcherUrl(): string
    {
        return $this->generateConfiguredUrl($this->casConfig['cas_dispatcher_name'], 'cas_dispatcher');
    }

    //---- route configurée si elle existe, sinon la page par défaut du bundle
    private function generateConfiguredUrl(?string $routeName, string $defaultRouteName): string
    {
        if (null !== $routeName && '' !== $routeName) {
            try {
                return $this->router->generate($routeName);
            } catch (RouteNotFoundException) {
            }
        }

        return $this->router->generate($defaultRouteName);
    }
}
