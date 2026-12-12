<?php

namespace Iepg\Bundle\Cas\Controller;

use Iepg\Bundle\Cas\Security\CasClient;
use Iepg\Bundle\Cas\Security\CasUser;
use Iepg\Bundle\Cas\Security\CasUserFactory;
use Iepg\Bundle\Cas\Security\RoleMapper;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class CasAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    use TargetPathTrait;

    public function __construct(
        private readonly array $casConfig,
        private readonly UrlGeneratorInterface $router,
        private readonly CasClient $casClient,
        private readonly RoleMapper $roleMapper,
        private readonly CasUserFactory $casUserFactory,
    ) {}

    public function supports(Request $request): ?bool
    {
        return ($request->getMethod() === 'GET' &&
            $request->attributes->get('_route') === 'cas_login'
        );
    }

    public function authenticate(Request $request): Passport
    {
        $username = $this->casClient->authenticate();

        //---- sans mapping : l'utilisateur et ses rôles viennent du provider de l'application
        if (!$this->roleMapper->isEnabled()) {
            return new SelfValidatingPassport(new UserBadge($username));
        }

        //---- avec mapping : les rôles viennent de l'attribut CAS ; aucun rôle => utilisateur inconnu de l'application
        $attributes = $this->casClient->getAttributes();
        $roles = $this->roleMapper->map($attributes);

        if ([] === $roles) {
            throw new CustomUserMessageAuthenticationException('Your CAS account has no role in this application.');
        }

        return new SelfValidatingPassport(
            new UserBadge($username, fn (string $identifier): CasUser => $this->casUserFactory->create($identifier, $roles, $attributes))
        );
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
        //---- authentifié par le CAS mais inconnu de l'application (ou sans rôle avec roles.mapping)
        if (null != ($_SESSION['phpCAS']['user'] ?? null)) {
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
