<?php

namespace Iepg\Bundle\Cas\Tests\Security;

use Iepg\Bundle\Cas\Security\CasUserResolutionException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CasUserResolutionExceptionTest extends TestCase
{
    #[Test]
    public function itRefusesACodeThatIsNotAShortIdentifier(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new CasUserResolutionException('<script>');
    }

    #[Test]
    public function itKeepsItsCodeThroughSerialization(): void
    {
        //---- les exceptions d'authentification sont sérialisées en session par le firewall
        $exception = unserialize(serialize(new CasUserResolutionException('source_unavailable', 'referential down')));

        self::assertInstanceOf(CasUserResolutionException::class, $exception);
        self::assertSame('source_unavailable', $exception->getErrorCode());
    }
}
