<?php

namespace Iepg\Bundle\Cas\Security;

use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Provider à utiliser avec "roles.mapping" ou "user_resolver" : l'utilisateur vient de la connexion CAS, pas d'une base.
 * Sert toute classe produite par le résolveur configuré (CasUser par défaut).
 *
 * @implements UserProviderInterface<UserInterface>
 */
final class CasUserProvider implements UserProviderInterface
{
    public function __construct(
        private readonly CasUserResolverInterface $userResolver,
    ) {}

    //---- un utilisateur CAS n'existe que par une connexion CAS (créé par CasAuthenticator)
    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $exception = new UserNotFoundException('A CAS user can only be created by a CAS login.');
        $exception->setUserIdentifier($identifier);

        throw $exception;
    }

    //---- l'utilisateur en session est renvoyé tel quel : ses droits ne changent pas pendant la session
    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$this->supportsClass($user::class)) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }

        return $user;
    }

    public function supportsClass(string $class): bool
    {
        return $this->userResolver->supportsClass($class);
    }
}
