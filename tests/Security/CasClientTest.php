<?php

namespace Iepg\Bundle\Cas\Tests\Security;

use Iepg\Bundle\Cas\Security\CasClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CasClientTest extends TestCase
{
    #[Test]
    public function itNormalizesEveryAttributeToAList(): void
    {
        //---- phpCAS renvoie une chaîne quand l'attribut n'a qu'une valeur
        self::assertSame(
            [
                'uid' => ['delacouv'],
                'seeAlso' => ['cn=a,dc=org', 'cn=b,dc=org'],
                'isFromNewLogin' => ['false'],
            ],
            CasClient::normalizeAttributes([
                'uid' => 'delacouv',
                'seeAlso' => ['cn=a,dc=org', 'cn=b,dc=org'],
                'isFromNewLogin' => 'false',
            ])
        );
    }

    #[Test]
    public function itSupportsCas2And3AndEmptyAsDefault(): void
    {
        self::assertTrue(CasClient::isSupportedVersion('2.0'));
        self::assertTrue(CasClient::isSupportedVersion('3.0'));
        self::assertTrue(CasClient::isSupportedVersion(''));
        self::assertFalse(CasClient::isSupportedVersion('3'));
        self::assertFalse(CasClient::isSupportedVersion('1.0'));
    }
}
