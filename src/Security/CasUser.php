<?php

namespace Iepg\Bundle\Cas\Security;

use Symfony\Component\Security\Core\User\UserInterface;

//---- utilisateur sans base de données : login + rôles calculés à la connexion, figés pour la session
final class CasUser implements UserInterface
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        private readonly string $identifier,
        private readonly array $roles,
    ) {}

    public function getUserIdentifier(): string
    {
        return $this->identifier;
    }

    public function getRoles(): array
    {
        return $this->roles;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }
}
