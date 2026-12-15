<?php

namespace Iepg\Bundle\Cas\Tests\Security;

use Iepg\Bundle\Cas\Security\CasUser;
use Iepg\Bundle\Cas\Security\CasUserFactory;
use Iepg\Bundle\Cas\Security\CasUserProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class CasUserProviderTest extends TestCase
{
    #[Test]
    public function itReturnsTheSessionUserAsIs(): void
    {
        $user = new CasUser('delacouv', ['ROLE_USER']);

        self::assertSame($user, $this->provider()->refreshUser($user));
    }

    #[Test]
    public function itRefusesAClassTheResolverDoesNotProduce(): void
    {
        self::assertFalse($this->provider()->supportsClass(InMemoryUser::class));

        $this->expectException(UnsupportedUserException::class);
        $this->provider()->refreshUser(new InMemoryUser('delacouv', null));
    }

    private function provider(): CasUserProvider
    {
        return new CasUserProvider(new CasUserFactory(['user_attributes' => []]));
    }
}
