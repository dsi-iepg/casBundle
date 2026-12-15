<?php

namespace Iepg\Bundle\Cas\Security;

use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * Connexion CAS refusée par le résolveur. Seul le code est montré à l'utilisateur ; le message va dans les logs.
 */
final class CasUserResolutionException extends AuthenticationException
{
    //---- authentifié par le CAS mais sans rôle dans l'application (résolveur par défaut)
    public const string NO_ROLE = 'no_role';
    //---- utilisateur inconnu du provider de l'application (mode sans mapping ni résolveur)
    public const string UNKNOWN_USER = 'unknown_user';
    //---- toute autre erreur pendant la résolution
    public const string ERROR = 'error';

    private const string CODE_PATTERN = '/^[a-z0-9_]{1,40}$/';

    private string $errorCode;

    public function __construct(string $errorCode, string $message = '', ?\Throwable $previous = null)
    {
        //---- le code est affiché tel quel : on n'accepte qu'un identifiant court
        if (1 !== preg_match(self::CODE_PATTERN, $errorCode)) {
            throw new \InvalidArgumentException(\sprintf('A CAS error code must match %s, got "%s".', self::CODE_PATTERN, $errorCode));
        }

        parent::__construct('' === $message ? $errorCode : $message, 0, $previous);
        $this->errorCode = $errorCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getMessageKey(): string
    {
        return 'CAS user resolution failed.';
    }

    public function __serialize(): array
    {
        return [$this->errorCode, parent::__serialize()];
    }

    public function __unserialize(array $data): void
    {
        [$this->errorCode, $parentData] = $data;
        parent::__unserialize($parentData);
    }
}
