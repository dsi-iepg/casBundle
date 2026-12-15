<?php
namespace Iepg\Bundle\Cas;

use Iepg\Bundle\Cas\DependencyInjection\Compiler\CheckUserResolverPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class CasConnectionBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new CheckUserResolverPass());
    }
}
