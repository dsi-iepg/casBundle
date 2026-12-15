<?php

namespace Iepg\Bundle\Cas\Tests\DependencyInjection;

use Iepg\Bundle\Cas\DependencyInjection\Compiler\CheckUserResolverPass;
use Iepg\Bundle\Cas\Security\CasUserFactory;
use Iepg\Bundle\Cas\Security\CasUserResolverInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

final class CheckUserResolverPassTest extends TestCase
{
    #[Test]
    public function itAcceptsAResolver(): void
    {
        $container = $this->container('app.resolver', CasUserFactory::class);

        (new CheckUserResolverPass())->process($container);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function itRefusesAMissingService(): void
    {
        $container = new ContainerBuilder();
        $container->setAlias(CasUserResolverInterface::class, 'app.missing');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"app.missing" does not exist');
        (new CheckUserResolverPass())->process($container);
    }

    #[Test]
    public function itRefusesAServiceThatIsNotAResolver(): void
    {
        $container = $this->container('app.resolver', \stdClass::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must implement');
        (new CheckUserResolverPass())->process($container);
    }

    private function container(string $id, string $class): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->register($id, $class);
        $container->setAlias(CasUserResolverInterface::class, $id);

        return $container;
    }
}
