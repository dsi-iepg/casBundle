<?php

namespace Iepg\Bundle\Cas\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Seul endroit qui choisit les attributs CAS gardés (liste blanche user_attributes), et résolveur par défaut :
 * crée un CasUser avec les rôles du mapping, refuse une personne sans rôle.
 */
final class CasUserFactory implements CasUserResolverInterface
{
    public function __construct(
        private readonly array $casConfig,
    ) {}

    /**
     * @param list<string>                 $roles
     * @param array<string, list<string>> $attributes attributs normalisés par CasClient
     */
    public function identity(string $login, array $roles, array $attributes): CasIdentity
    {
        return new CasIdentity($login, $roles, array_intersect_key($attributes, array_flip($this->casConfig['user_attributes'])));
    }

    public function resolve(CasIdentity $identity): UserInterface
    {
        if ([] === $identity->roles) {
            throw new CasUserResolutionException(CasUserResolutionException::NO_ROLE, 'Your CAS account has no role in this application.');
        }

        return new CasUser($identity->login, $identity->roles, $identity->attributes);
    }

    public function supportsClass(string $class): bool
    {
        return CasUser::class === $class;
    }

    /**
     * @deprecated since 3.3, use identity() then resolve()
     *
     * @param list<string>                 $roles
     * @param array<string, list<string>> $attributes attributs normalisés par CasClient
     */
    public function create(string $identifier, array $roles, array $attributes): CasUser
    {
        return new CasUser($identifier, $roles, $this->identity($identifier, $roles, $attributes)->attributes);
    }
}
