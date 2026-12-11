<?php

namespace Iepg\Bundle\Cas\Security;

use Symfony\Component\HttpFoundation\RequestStack;

//---- seul endroit qui initialise phpCAS (connexion et déconnexion)
final class CasClient
{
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
     * @return array<string, string|list<string>>
     */
    public function getAttributes(): array
    {
        $this->initialize();

        return \phpCAS::getAttributes();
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
            '3.0' === (string) $this->casConfig['cas_version'] ? CAS_VERSION_3_0 : CAS_VERSION_2_0,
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
