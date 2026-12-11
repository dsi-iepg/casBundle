<?php

namespace Iepg\Bundle\Cas\Security;

//---- seul endroit qui traduit un attribut CAS (ex. seeAlso chez UGA) en rôles Symfony
final class RoleMapper
{
    public function __construct(
        private readonly array $casConfig,
    ) {}

    public function isEnabled(): bool
    {
        return [] !== $this->casConfig['roles']['mapping'];
    }

    /**
     * @param array<string, mixed> $attributes attributs renvoyés par le serveur CAS
     *
     * @return list<string>
     */
    public function map(array $attributes): array
    {
        //---- phpCAS renvoie une chaîne pour une seule valeur, un tableau pour plusieurs
        $values = $attributes[$this->casConfig['roles']['attribute']] ?? [];
        $values = array_map('strval', \is_array($values) ? $values : [$values]);

        $roles = [];
        foreach ($this->casConfig['roles']['mapping'] as $role => $expectedValues) {
            //---- comparaison exacte : pas de préfixe ni de joker
            if ([] !== array_intersect($values, $expectedValues)) {
                $roles[] = $role;
            }
        }

        return $roles;
    }
}
