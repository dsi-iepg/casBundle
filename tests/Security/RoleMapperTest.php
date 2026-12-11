<?php

namespace Iepg\Bundle\Cas\Tests\Security;

use Iepg\Bundle\Cas\Security\RoleMapper;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RoleMapperTest extends TestCase
{
    private const string PERSONNELS = 'cn=iep-personnels,ou=groupes,ou=uga,dc=agalan,dc=org';
    private const string DSI = 'cn=iep-simsu_Appli-RTSIMSU_Role-iep_DSI,ou=groupes,ou=uga,dc=agalan,dc=org';

    #[Test]
    public function itIsDisabledWithoutMapping(): void
    {
        self::assertFalse($this->mapper([])->isEnabled());
        self::assertTrue($this->mapper(['ROLE_USER' => [self::PERSONNELS]])->isEnabled());
    }

    #[Test]
    public function itGivesEveryRoleWhoseGroupIsPresent(): void
    {
        $mapper = $this->mapper(['ROLE_USER' => [self::PERSONNELS], 'ROLE_ADMIN' => [self::DSI]]);

        self::assertSame(['ROLE_USER', 'ROLE_ADMIN'], $mapper->map(['seeAlso' => [self::PERSONNELS, self::DSI]]));
        self::assertSame(['ROLE_USER'], $mapper->map(['seeAlso' => [self::PERSONNELS, 'cn=autre,dc=org']]));
    }

    #[Test]
    public function itAcceptsASingleValueAsAString(): void
    {
        //---- phpCAS renvoie une chaîne quand l'attribut n'a qu'une valeur
        $mapper = $this->mapper(['ROLE_USER' => [self::PERSONNELS]]);

        self::assertSame(['ROLE_USER'], $mapper->map(['seeAlso' => self::PERSONNELS]));
    }

    #[Test]
    public function itGivesNoRoleWithoutMatchingGroupOrAttribute(): void
    {
        $mapper = $this->mapper(['ROLE_USER' => [self::PERSONNELS]]);

        self::assertSame([], $mapper->map(['seeAlso' => ['cn=autre,dc=org']]));
        self::assertSame([], $mapper->map(['uid' => 'delacouv']));
    }

    #[Test]
    public function itComparesValuesExactly(): void
    {
        $mapper = $this->mapper(['ROLE_USER' => ['cn=iep-habU_appli-ficel_role-utilisateur,ou=groupes,ou=uga,dc=agalan,dc=org']]);

        //---- même groupe à la casse près, ou simple préfixe : aucun rôle
        self::assertSame([], $mapper->map(['seeAlso' => ['cn=iep-habU_appli-FICEL_role-utilisateur,ou=groupes,ou=uga,dc=agalan,dc=org']]));
        self::assertSame([], $mapper->map(['seeAlso' => ['cn=iep-habU_appli-ficel_role-utilisateur']]));
    }

    #[Test]
    public function itReadsTheConfiguredAttribute(): void
    {
        $mapper = $this->mapper(['ROLE_USER' => [self::PERSONNELS]], 'memberOf');

        self::assertSame(['ROLE_USER'], $mapper->map(['memberOf' => [self::PERSONNELS]]));
        self::assertSame([], $mapper->map(['seeAlso' => [self::PERSONNELS]]));
    }

    /**
     * @param array<string, list<string>> $mapping
     */
    private function mapper(array $mapping, string $attribute = 'seeAlso'): RoleMapper
    {
        return new RoleMapper(['roles' => ['attribute' => $attribute, 'mapping' => $mapping]]);
    }
}
