<?php

namespace Iepg\Bundle\Cas\Security;

use Symfony\Component\HttpFoundation\RequestStack;

//---- seul endroit qui initialise phpCAS (connexion et déconnexion)
final class CasClient
{
    //---- valeurs de phpCAS CAS_VERSION_2_0 et CAS_VERSION_3_0 ; vide = 2.0
    public const array SUPPORTED_VERSIONS = ['2.0', '3.0'];

    public function __construct(
        private readonly array $casConfig,
        private readonly string $projectDir,
        private readonly RequestStack $requestStack,
    ) {}

    //---- redirige vers le serveur CAS si besoin, renvoie le login validé
    public function authenticate(): string
    {
        $this->initialize();
        \phpCAS::forceAuthentication();

        return \phpCAS::getUser();
    }

    /**
     * @return array<string, list<string>>
     */
    public function getAttributes(): array
    {
        $this->initialize();

        return self::normalizeAttributes(\phpCAS::getAttributes());
    }

    /**
     * Seul endroit qui normalise les attributs : phpCAS renvoie une chaîne pour une seule valeur, un tableau pour plusieurs.
     *
     * @internal public pour être testé sans phpCAS
     *
     * @param array<string, mixed> $attributes
     *
     * @return array<string, list<string>>
     */
    public static function normalizeAttributes(array $attributes): array
    {
        return array_map(
            static fn (mixed $values): array => array_values(array_map('strval', \is_array($values) ? $values : [$values])),
            $attributes
        );
    }

    public static function isSupportedVersion(string $version): bool
    {
        return '' === $version || \in_array($version, self::SUPPORTED_VERSIONS, true);
    }

    public function getLogoutUrl(): string
    {
        $this->initialize();

        return \phpCAS::getServerLogoutURL() . '?service=' . urlencode($this->getServiceUrl());
    }

    private function initialize(): void
    {
        //---- phpCAS::client() ne peut être appelé qu'une fois par requête
        if (\phpCAS::isInitialized()) {
            return;
        }

        \phpCAS::client(
            $this->getProtocolVersion(),
            $this->casConfig['cas_host'],
            (int) $this->casConfig['cas_port'],
            (string) $this->casConfig['cas_path'],
            $this->getServiceUrl(),
        );

        if (false === (bool) $this->casConfig['cas_ca']) {
            \phpCAS::setNoCasServerValidation();

            return;
        }

        \phpCAS::setCasServerCACert($this->resolveCaFile());
    }

    //---- revérifiée à l'exécution : une valeur venant du .env n'est pas connue à la compilation
    private function getProtocolVersion(): string
    {
        $version = (string) $this->casConfig['cas_version'];

        if (!self::isSupportedVersion($version)) {
            throw new \LogicException(\sprintf('Unsupported CAS version "%s", use one of "%s".', $version, implode('", "', self::SUPPORTED_VERSIONS)));
        }

        return '' === $version ? CAS_VERSION_2_0 : $version;
    }

    //---- scheme + host + base url : l'application peut être dans un sous-dossier
    private function getServiceUrl(): string
    {
        $request = $this->requestStack->getCurrentRequest();

        if (null === $request) {
            return 'http://localhost';
        }

        return $request->getSchemeAndHttpHost() . $request->getBaseUrl();
    }

    private function resolveCaFile(): string
    {
        $path = (string) $this->casConfig['cas_ca_path'];

        if ('' === $path) {
            return $this->getSystemCaFile();
        }

        if ($this->isAbsolutePath($path)) {
            if (!is_file($path)) {
                throw new \LogicException(\sprintf('The CAS CA file "%s" does not exist.', $path));
            }

            return $path;
        }

        $fromProject = $this->projectDir . '/' . $path;
        if (is_file($fromProject)) {
            return $fromProject;
        }

        //---- compatibilité 3.0 : chemin relatif au dossier courant (le DocumentRoot en web), à supprimer en v4
        if (is_file($path)) {
            trigger_deprecation(
                'dsi-iepg/cas-connection',
                '3.1',
                'Resolving "cas_ca_path" ("%s") from the current directory is deprecated, make it relative to the project directory.',
                $path
            );

            return $path;
        }

        throw new \LogicException(\sprintf('The CAS CA file "%s" was not found in "%s".', $path, $this->projectDir));
    }

    //---- bundle de CA maintenu par le système : rien à suivre quand le certificat du serveur CAS est renouvelé
    private function getSystemCaFile(): string
    {
        $candidates = [
            (string) ini_get('openssl.cafile'),
            (string) ini_get('curl.cainfo'),
            \function_exists('openssl_get_cert_locations') ? (openssl_get_cert_locations()['default_cert_file'] ?? '') : '',
        ];

        foreach ($candidates as $candidate) {
            if ('' !== $candidate && is_file($candidate)) {
                return $candidate;
            }
        }

        throw new \LogicException('No system CA bundle found: set "cas_ca_path" to the CA certificate of your CAS server.');
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || 1 === preg_match('#^[A-Za-z]:[\\\\/]#', $path);
    }
}
