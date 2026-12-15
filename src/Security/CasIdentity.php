<?php

namespace Iepg\Bundle\Cas\Security;

//---- ce que le CAS a dit de la personne : login, rôles du mapping (éventuellement vides), attributs gardés (user_attributes)
final readonly class CasIdentity
{
    /**
     * @param list<string>                 $roles
     * @param array<string, list<string>> $attributes
     */
    public function __construct(
        public string $login,
        public array $roles = [],
        public array $attributes = [],
    ) {}

    /**
     * @return list<string> liste vide si l'attribut n'est pas gardé ou absent
     */
    public function getAttribute(string $name): array
    {
        return $this->attributes[$name] ?? [];
    }

    public function getFirstAttribute(string $name): ?string
    {
        return $this->getAttribute($name)[0] ?? null;
    }
}
