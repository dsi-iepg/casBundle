<?php

namespace Iepg\Bundle\Cas\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('cas_connection');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->scalarNode('cas_host')->isRequired()->end()
                ->scalarNode('cas_path')->defaultValue('')->end()
                ->integerNode('cas_port')->defaultValue(443)->end()
                //---- 3.0 recommandé dès qu'on lit des attributs (roles.mapping)
                ->enumNode('cas_version')->values(['2.0', '3.0'])->defaultValue('2.0')->end()
                ->booleanNode('cas_ca')->defaultValue(false)->end()
                //---- vide : bundle de CA du système ; relatif : depuis la racine du projet
                ->scalarNode('cas_ca_path')->defaultValue('')->end()
                ->scalarNode('cas_dispatcher_name')->defaultValue('cas_dispatcher')->end()
                //---- route de la page « authentifié par le CAS mais inconnu de l'application », repli sur cas_unknow-home
                ->scalarNode('cas_user_unknown')->defaultValue('cas_unknow-home')->end()
                ->arrayNode('roles')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('attribute')->defaultValue('seeAlso')->cannotBeEmpty()->end()
                        //---- rôle => liste de valeurs de l'attribut (DN complets, comparaison exacte)
                        ->arrayNode('mapping')
                            ->useAttributeAsKey('role')
                            ->normalizeKeys(false)
                            ->arrayPrototype()
                                ->scalarPrototype()->end()
                            ->end()
                            ->validate()
                                ->ifTrue(static fn (array $mapping): bool => [] !== array_filter(
                                    array_keys($mapping),
                                    static fn (string $role): bool => !str_starts_with($role, 'ROLE_')
                                ))
                                ->thenInvalid('Every key of "roles.mapping" must be a role starting with "ROLE_", got %s.')
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
