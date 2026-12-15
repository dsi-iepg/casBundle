<?php

namespace Iepg\Bundle\Cas\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CasController extends AbstractController
{
    #[Route('/cas_login', name: 'cas_login')]
    public function cas_authenticator(): Response
    {
        return $this->redirectToRoute('cas_dispatcher');
    }

    #[Route('/cas_unknow-home', name: 'cas_unknow-home', methods: 'GET')]
    public function indexUserUnknow(Request $request): Response
    {
        //---- code posé par CasAuthenticator::onAuthenticationFailure(), affiché une seule fois
        $errorCode = $request->hasSession() ? $request->getSession()->remove(CasAuthenticator::ERROR_CODE_SESSION_KEY) : null;

        return $this->render('@cas_connection/index.html.twig', [
            'controller_name' => 'HomeController',
            'error_code' => \is_string($errorCode) ? $errorCode : null,
        ]);
    }

    //---- intercepté par le logout du firewall (CasLogout), cette méthode n'est jamais exécutée
    #[Route('/cas_logout', name: 'cas_logout')]
    public function logout(): never
    {
        throw new \LogicException('Activer "logout" sur le firewall avec path: cas_logout.');
    }

    #[Route('/cas_dispatcher', name: 'cas_dispatcher', methods: 'GET')]
    public function dispatcher()
    {
        if ($this->isGranted('ROLE_ADMIN')) {

            $admin = $this->getUser();

            return $this->render('@cas_connection/index_admin.html.twig', [
                'controller_name' => 'HomeController',
                'admin' => $admin,
            ]);
        };

        if ($this->isGranted('ROLE_USER')) {

            $user = $this->getUser();

            return $this->render('@cas_connection/index_user.html.twig', [
                'controller_name' => 'HomeController',
                'user' => $user,
            ]);
        };

        return $this->render('@cas_connection/index.html.twig', [
            'controller_name' => 'HomeController',
        ]);
    }
}
