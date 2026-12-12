<?php

namespace Iepg\Bundle\Cas\Tests\Security;

use Iepg\Bundle\Cas\Security\CasUser;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CasUserTest extends TestCase
{
    #[Test]
    public function itGivesTheFirstValueOfAnAttribute(): void
    {
        $user = new CasUser('delacouv', ['ROLE_USER'], ['email' => ['a@example.org', 'b@example.org']]);

        self::assertSame(['a@example.org', 'b@example.org'], $user->getAttribute('email'));
        self::assertSame('a@example.org', $user->getFirstAttribute('email'));
        self::assertNull($user->getFirstAttribute('displayName'));
    }

    #[Test]
    public function itSurvivesASerializationRoundTrip(): void
    {
        $user = unserialize(serialize(new CasUser('delacouv', ['ROLE_USER'], ['displayName' => ['Vincent Delacour']])));

        self::assertSame('Vincent Delacour', $user->getFirstAttribute('displayName'));
    }

    #[Test]
    public function itReadsAUserSerializedBy31WithoutAttributes(): void
    {
        //---- session ouverte avant le déploiement de la 3.2 : seules les propriétés identifier et roles existent
        $class = CasUser::class;
        $property = static fn (string $name): string => "\0{$class}\0{$name}";
        $serialized = \sprintf(
            'O:%d:"%s":2:{s:%d:"%s";s:8:"delacouv";s:%d:"%s";a:1:{i:0;s:9:"ROLE_USER";}}',
            \strlen($class),
            $class,
            \strlen($property('identifier')),
            $property('identifier'),
            \strlen($property('roles')),
            $property('roles'),
        );

        $user = unserialize($serialized);

        self::assertInstanceOf(CasUser::class, $user);
        self::assertSame('delacouv', $user->getUserIdentifier());
        self::assertSame(['ROLE_USER'], $user->getRoles());
        self::assertSame([], $user->getAttribute('displayName'));
        self::assertNull($user->getFirstAttribute('displayName'));
    }
}
