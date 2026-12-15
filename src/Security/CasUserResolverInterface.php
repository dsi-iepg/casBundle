<?php

namespace Iepg\Bundle\Cas\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Construit l'utilisateur de l'application à partir d'une connexion CAS (option "user_resolver").
 * Appelé une fois par connexion ; l'utilisateur renvoyé est gardé tel quel en session par CasUserProvider.
 */
interface CasUserResolverInterface
{
    /**
     * @throws CasUserResolutionException pour refuser la connexion, avec un code affiché sur la page « inconnu »
     */
    public function resolve(CasIdentity $identity): UserInterface;

    //---- classes d'utilisateur que ce résolveur produit (CasUserProvider s'en sert pour la session)
    public function supportsClass(string $class): bool;
}
