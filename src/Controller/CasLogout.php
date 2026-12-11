<?php
namespace Iepg\Bundle\Cas\Controller;

use Iepg\Bundle\Cas\Security\CasClient;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Security\Http\Event\LogoutEvent;

//---- Branché sur le logout du firewall : redirige vers la déconnexion du serveur CAS
#[AsEventListener(event: LogoutEvent::class)]
class CasLogout
{
    public function __construct(
        private readonly CasClient $casClient,
    ) {}

    public function __invoke(LogoutEvent $event): void
    {
        //---- pas de phpCAS::logout() : il fait un exit() qui court-circuite le nettoyage du firewall
        $event->setResponse(new RedirectResponse($this->casClient->getLogoutUrl()));
    }
}
