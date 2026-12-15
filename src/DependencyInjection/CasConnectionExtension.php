<?php

namespace Iepg\Bundle\Cas\DependencyInjection;

use Iepg\Bundle\Cas\Security\CasUserFactory;
use Iepg\Bundle\Cas\Security\CasUserResolverInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class CasConnectionExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('cas_connection.config', $config);

        $loader = new YamlFileLoader(
            $container,
            new FileLocator(__DIR__ . '/../Resources/config')
        );
        $loader->load('services.yaml');

        //---- résolveur de l'utilisateur : celui de l'application ("user_resolver") ou CasUser par défaut
        //---- (vérifié par CheckUserResolverPass, une fois les services de l'application connus)
        $container->setAlias(CasUserResolverInterface::class, $config['user_resolver'] ?? CasUserFactory::class);
    }
}
