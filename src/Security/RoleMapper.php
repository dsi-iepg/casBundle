<?php

namespace Iepg\Bundle\Cas\Security;

//---- seul endroit qui traduit un attribut CAS (ex. seeAlso chez UGA) en rôles Symfony
final class RoleMapper
{
    public const string DEFAULT_ATTRIBUTE = 'seeAlso';

    public function __construct(
        private readonly array $casConfig,
    ) {}

    public function isEnabled(): bool
    {
        return [] !== $this->casConfig['roles']['mapping'];
    }

    /**
     * @param array<string, list<string>> $attributes attributs normalisés par CasClient
     *
     * @return list<string>
     */
    public function map(array $attributes): array
    {
        $attribute = (string) $this->casConfig['roles']['attribute'];
        $values = $attributes['' === $attribute ? self::DEFAULT_ATTRIBUTE : $attribute] ?? [];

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
