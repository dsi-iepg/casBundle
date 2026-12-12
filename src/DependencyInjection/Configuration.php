<?php

namespace Iepg\Bundle\Cas\DependencyInjection;

use Iepg\Bundle\Cas\Security\CasClient;
use Iepg\Bundle\Cas\Security\RoleMapper;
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
                //---- 3.0 recommandé dès qu'on lit des attributs (roles.mapping) ; vide = 2.0
                //---- scalarNode et non enumNode : une enum refuse les variables d'environnement
                ->scalarNode('cas_version')
                    ->defaultValue('2.0')
                    ->validate()
                        ->ifTrue(static fn (mixed $version): bool => !CasClient::isSupportedVersion((string) $version))
                        ->thenInvalid('"cas_version" must be one of "' . implode('", "', CasClient::SUPPORTED_VERSIONS) . '", got %s.')
                    ->end()
                ->end()
                ->booleanNode('cas_ca')->defaultValue(false)->end()
                //---- vide : bundle de CA du système ; relatif : depuis la racine du projet
                ->scalarNode('cas_ca_path')->defaultValue('')->end()
                ->scalarNode('cas_dispatcher_name')->defaultValue('cas_dispatcher')->end()
                //---- route de la page « authentifié par le CAS mais inconnu de l'application », repli sur cas_unknow-home
                ->scalarNode('cas_user_unknown')->defaultValue('cas_unknow-home')->end()
                //---- attributs CAS gardés dans CasUser (liste blanche), utilisés seulement avec roles.mapping
                ->arrayNode('user_attributes')
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                ->end()
                ->arrayNode('roles')
                    ->addDefaultsIfNotSet()
                    ->children()
                        //---- vide = seeAlso (même convention que les autres clés venant du .env)
                        ->scalarNode('attribute')->defaultValue(RoleMapper::DEFAULT_ATTRIBUTE)->end()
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
            ->end()
            //---- sans mapping il n'y a pas de CasUser : user_attributes serait ignoré sans le dire
            ->validate()
                ->ifTrue(static fn (array $config): bool => [] !== $config['user_attributes'] && [] === $config['roles']['mapping'])
                ->thenInvalid('"user_attributes" requires "roles.mapping": attributes are only kept on CasUser.')
            ->end();

        return $treeBuilder;
    }
}
