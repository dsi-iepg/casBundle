<?php

namespace Iepg\Bundle\Cas\Security;

use Symfony\Component\Security\Core\User\UserInterface;

//---- utilisateur sans base de données : login, rôles et attributs gardés, figés pour la session
final class CasUser implements UserInterface
{
    //---- ni promue ni readonly : un CasUser sérialisé en 3.1 (sans attributs) se relit avec la valeur par défaut
    /** @var array<string, list<string>> */
    private array $attributes = [];

    /**
     * @param list<string>                 $roles
     * @param array<string, list<string>> $attributes
     */
    public function __construct(
        private readonly string $identifier,
        private readonly array $roles,
        array $attributes = [],
    ) {
        $this->attributes = $attributes;
    }

    public function getUserIdentifier(): string
    {
        return $this->identifier;
    }

    public function getRoles(): array
    {
        return $this->roles;
    }

    /**
     * @return list<string> liste vide si l'attribut n'est pas gardé ou absent
     */
    public function getAttribute(string $name): array
    {
        return $this->attributes[$name] ?? [];
    }

    //---- pour l'affichage (displayName, email…)
    public function getFirstAttribute(string $name): ?string
    {
        return $this->getAttribute($name)[0] ?? null;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }
}
