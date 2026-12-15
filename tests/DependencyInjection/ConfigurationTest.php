<?php

namespace Iepg\Bundle\Cas\Tests\DependencyInjection;

use Iepg\Bundle\Cas\DependencyInjection\Configuration;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase
{
    #[Test]
    public function itAppliesDefaults(): void
    {
        $config = $this->process(['cas_host' => 'cas.example.org']);

        self::assertSame('2.0', $config['cas_version']);
        self::assertSame(443, $config['cas_port']);
        self::assertFalse($config['cas_ca']);
        self::assertSame('', $config['cas_ca_path']);
        self::assertSame('cas_dispatcher', $config['cas_dispatcher_name']);
        self::assertSame(['attribute' => 'seeAlso', 'mapping' => []], $config['roles']);
        self::assertSame([], $config['user_attributes']);
        self::assertNull($config['user_resolver']);
    }

    #[Test]
    public function itKeepsUserAttributesWithAResolver(): void
    {
        $config = $this->process(['cas_host' => 'cas.example.org', 'user_resolver' => 'app.resolver', 'user_attributes' => ['email']]);

        self::assertSame('app.resolver', $config['user_resolver']);
        self::assertSame(['email'], $config['user_attributes']);
    }

    #[Test]
    public function itKeepsUserAttributesWithAMapping(): void
    {
        $config = $this->process([
            'cas_host' => 'cas.example.org',
            'user_attributes' => ['displayName', 'email'],
            'roles' => ['mapping' => ['ROLE_USER' => ['cn=x']]],
        ]);

        self::assertSame(['displayName', 'email'], $config['user_attributes']);
    }

    #[Test]
    public function itRejectsUserAttributesWithoutMapping(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"user_attributes" requires "roles.mapping"');

        $this->process(['cas_host' => 'cas.example.org', 'user_attributes' => ['displayName']]);
    }

    #[Test]
    public function itKeepsTheMappingAsIs(): void
    {
        $mapping = [
            'ROLE_USER' => ['cn=iep-personnels,ou=groupes,ou=uga,dc=agalan,dc=org'],
            'ROLE_SUPER-ADMIN' => ['cn=iep-simsu_Appli-RTSIMSU_Role-iep_DSI,ou=groupes,ou=uga,dc=agalan,dc=org'],
        ];

        $config = $this->process(['cas_host' => 'cas.example.org', 'roles' => ['mapping' => $mapping]]);

        //---- les clés (rôles) ne sont pas normalisées : ROLE_SUPER-ADMIN reste tel quel
        self::assertSame($mapping, $config['roles']['mapping']);
    }

    #[Test]
    public function itRejectsAMappingKeyThatIsNotARole(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process(['cas_host' => 'cas.example.org', 'roles' => ['mapping' => ['ADMIN' => ['cn=x']]]]);
    }

    #[Test]
    public function itRejectsAnUnknownCasVersion(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process(['cas_host' => 'cas.example.org', 'cas_version' => '1.0']);
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function process(array $config): array
    {
        return (new Processor())->processConfiguration(new Configuration(), [$config]);
    }
}
