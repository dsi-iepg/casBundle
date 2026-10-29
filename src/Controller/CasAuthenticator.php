<?php

namespace Iepg\Bundle\Cas\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Util\TargetPathTrait;
use Symfony\Component\HttpFoundation\RequestStack;

class CasAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    use TargetPathTrait;

    public function __construct(
        private readonly array $casConfig,
        private readonly UrlGeneratorInterface $router,
        private RequestStack $requestStack
    ) {}
    

    public function supports(Request $request): ?bool
    {
        return ($request->getMethod() === 'GET' &&
            $request->attributes->get('_route') === 'cas_login'
        );
    }

    public function authenticate(Request $request): Passport
    {
        $fullBaseUrl = $this->getUrlDynamique();

    // Initialisez phpCAS
        \phpCAS::client(
            CAS_VERSION_2_0,
            $this->casConfig['cas_host'],
            (int) $this->casConfig['cas_port'],
            $this->casConfig['cas_path'],
            $fullBaseUrl,
        );

        if ($this->casConfig['cas_ca'] === false) {
            \phpCAS::setNoCasServerValidation();
        } elseif (!empty($this->casConfig['cas_ca_path'])) {
            \phpCAS::setCasServerCACert($this->casConfig['cas_ca_path']);
        }

        \phpCAS::forceAuthentication();
        $username = \phpCAS::getUser();

        return new SelfValidatingPassport(
            new UserBadge($username)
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
        if (null != ($_SESSION['phpCAS']['user'] ?? null)) {

            return new RedirectResponse(
                $this->router->generate('cas_unknow-home')
            );
        };

        return new RedirectResponse($this->generateDispatcherUrl());
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return new RedirectResponse(
            $this->router->generate('cas_login')
        );
    }

    //---- route configurée si elle existe, sinon la page par défaut du bundle (cas_dispatcher)
    private function generateDispatcherUrl(): string
    {
        $name = $this->casConfig['cas_dispatcher_name'];

        if (!empty($name)) {
            try {
                return $this->router->generate($name);
            } catch (RouteNotFoundException) {
            }
        }

        return $this->router->generate('cas_dispatcher');
    }

    private function getUrlDynamique(): string
    {
        // Récupère la requête courante (peut être null en CLI)
        $request = $this->requestStack->getCurrentRequest();

        if (!$request) {
            return 'http://localhost'; // Valeur de repli pour la CLI
        }

        // Cas 1 : Récupérer "https://monsite.com" (Schéma + Hôte)
        $domain = $request->getSchemeAndHttpHost();

        // Cas 2 : Récupérer "https://monsite.com/mon-app" (Si installé dans un sous-dossier)
        $fullBaseUrl = $request->getSchemeAndHttpHost() . $request->getBaseUrl();

        return $fullBaseUrl;
    }
}
