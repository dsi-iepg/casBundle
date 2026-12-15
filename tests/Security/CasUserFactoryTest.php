<?php

namespace Iepg\Bundle\Cas\Tests\Security;

use Iepg\Bundle\Cas\Security\CasIdentity;
use Iepg\Bundle\Cas\Security\CasUser;
use Iepg\Bundle\Cas\Security\CasUserFactory;
use Iepg\Bundle\Cas\Security\CasUserResolutionException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CasUserFactoryTest extends TestCase
{
    private const array ATTRIBUTES = [
        'displayName' => ['Vincent Delacour'],
        'email' => ['vincent.delacour@example.org'],
        'clientIpAddress' => ['192.0.2.10'],
        'userAgent' => ['Mozilla/5.0'],
        'seeAlso' => ['cn=iep-personnels,ou=groupes,ou=uga,dc=agalan,dc=org'],
    ];

    #[Test]
    public function itKeepsOnlyTheWhitelistedAttributes(): void
    {
        $user = (new CasUserFactory(['user_attributes' => ['displayName', 'email']]))
            ->create('delacouv', ['ROLE_USER'], self::ATTRIBUTES);

        self::assertSame('delacouv', $user->getUserIdentifier());
        self::assertSame(['ROLE_USER'], $user->getRoles());
        self::assertSame('Vincent Delacour', $user->getFirstAttribute('displayName'));
        self::assertSame(['vincent.delacour@example.org'], $user->getAttribute('email'));
        self::assertSame([], $user->getAttribute('clientIpAddress'));
        self::assertSame([], $user->getAttribute('userAgent'));
        self::assertSame([], $user->getAttribute('seeAlso'));
    }

    #[Test]
    public function theIdentityKeepsOnlyTheWhitelistedAttributes(): void
    {
        $identity = (new CasUserFactory(['user_attributes' => ['displayName']]))->identity('delacouv', ['ROLE_USER'], self::ATTRIBUTES);

        self::assertSame(['displayName' => ['Vincent Delacour']], $identity->attributes);
        self::assertSame('Vincent Delacour', $identity->getFirstAttribute('displayName'));
    }

    #[Test]
    public function theDefaultResolverCreatesACasUser(): void
    {
        $factory = new CasUserFactory(['user_attributes' => []]);
        $user = $factory->resolve(new CasIdentity('delacouv', ['ROLE_USER'], ['email' => ['x@example.org']]));

        self::assertInstanceOf(CasUser::class, $user);
        self::assertSame(['ROLE_USER'], $user->getRoles());
        self::assertSame('x@example.org', $user->getFirstAttribute('email'));
        self::assertTrue($factory->supportsClass(CasUser::class));
    }

    #[Test]
    public function theDefaultResolverRefusesAUserWithoutRole(): void
    {
        $this->expectException(CasUserResolutionException::class);

        (new CasUserFactory(['user_attributes' => []]))->resolve(new CasIdentity('delacouv'));
    }

    #[Test]
    public function itKeepsNothingByDefault(): void
    {
        $user = (new CasUserFactory(['user_attributes' => []]))->create('delacouv', ['ROLE_USER'], self::ATTRIBUTES);

        self::assertNull($user->getFirstAttribute('displayName'));
    }

    #[Test]
    public function itIgnoresAWhitelistedAttributeNotSentByCas(): void
    {
        $user = (new CasUserFactory(['user_attributes' => ['givenName']]))->create('delacouv', ['ROLE_USER'], self::ATTRIBUTES);

        self::assertSame([], $user->getAttribute('givenName'));
        self::assertNull($user->getFirstAttribute('givenName'));
    }
}
