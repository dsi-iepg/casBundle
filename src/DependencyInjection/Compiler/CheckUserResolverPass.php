<?php

namespace Iepg\Bundle\Cas\DependencyInjection\Compiler;

use Iepg\Bundle\Cas\Security\CasUserResolverInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

//---- erreur claire au build du conteneur si "user_resolver" désigne un service absent ou d'une autre classe
final class CheckUserResolverPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasAlias(CasUserResolverInterface::class)) {
            return;
        }

        $id = (string) $container->getAlias(CasUserResolverInterface::class);
        if (!$container->has($id)) {
            throw new InvalidArgumentException(\sprintf('cas_connection.user_resolver: the service "%s" does not exist.', $id));
        }

        $class = $container->getParameterBag()->resolveValue($container->findDefinition($id)->getClass() ?? $id);
        if (!\is_string($class) || !is_subclass_of($class, CasUserResolverInterface::class)) {
            throw new InvalidArgumentException(\sprintf('cas_connection.user_resolver: the service "%s" must implement "%s".', $id, CasUserResolverInterface::class));
        }
    }
}
