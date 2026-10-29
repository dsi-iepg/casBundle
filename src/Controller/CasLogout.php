<?php
namespace Iepg\Bundle\Cas\Controller;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Security\Http\Event\LogoutEvent;

//---- Branché sur le logout du firewall : redirige vers la déconnexion du serveur CAS
#[AsEventListener(event: LogoutEvent::class)]
class CasLogout
{
    public function __construct(
        private readonly array $casConfig
    ) {}

    public function __invoke(LogoutEvent $event): void
    {
        $request = $event->getRequest();
        $service = $request->getSchemeAndHttpHost() . $request->getBaseUrl();

        \phpCAS::client(
            CAS_VERSION_2_0,
            $this->casConfig['cas_host'],
            (int) $this->casConfig['cas_port'],
            $this->casConfig['cas_path'],
            $service,
        );

        //---- pas de phpCAS::logout() : il fait un exit() qui court-circuite le nettoyage du firewall
        $event->setResponse(new RedirectResponse(
            \phpCAS::getServerLogoutURL() . '?service=' . urlencode($service)
        ));
    }
}
