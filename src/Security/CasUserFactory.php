<?php

namespace Iepg\Bundle\Cas\Security;

//---- seul endroit qui choisit les attributs CAS gardés en session (liste blanche user_attributes)
final class CasUserFactory
{
    public function __construct(
        private readonly array $casConfig,
    ) {}

    /**
     * @param list<string>                 $roles
     * @param array<string, list<string>> $attributes attributs normalisés par CasClient
     */
    public function create(string $identifier, array $roles, array $attributes): CasUser
    {
        $kept = array_intersect_key($attributes, array_flip($this->casConfig['user_attributes']));

        return new CasUser($identifier, $roles, $kept);
    }
}
