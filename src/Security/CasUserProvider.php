<?php

namespace Iepg\Bundle\Cas\Security;

use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Provider à utiliser avec "roles.mapping" : les rôles viennent du CAS, pas d'une base.
 *
 * @implements UserProviderInterface<CasUser>
 */
final class CasUserProvider implements UserProviderInterface
{
    //---- un CasUser n'existe que par une connexion CAS (créé par CasAuthenticator)
    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $exception = new UserNotFoundException('A CAS user can only be created by a CAS login.');
        $exception->setUserIdentifier($identifier);

        throw $exception;
    }

    //---- l'utilisateur en session est renvoyé tel quel : les rôles ne changent pas pendant la session
    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof CasUser) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }

        return $user;
    }

    public function supportsClass(string $class): bool
    {
        return CasUser::class === $class;
    }
}
