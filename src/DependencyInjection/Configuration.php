<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('lle_config');
        $rootNode = $treeBuilder->getRootNode();
        $children = $rootNode->children();
        $children
            ->booleanNode('using_tenant')
            ->info('One value per tenant on top of the global one (needs tenant_service)')
            ->defaultFalse()
            ->end();
        $children
            ->scalarNode('tenant_service')
            ->info('Id of a service implementing Lle\\ConfigBundle\\Contracts\\TenantInterface')
            ->defaultNull()
            ->validate()
                ->ifTrue(static fn (mixed $value): bool => $value !== null && (!is_string($value) || trim($value) === ''))
                ->thenInvalid('"lle_config.tenant_service" must be the id of a service, "%s" given.')
            ->end()
            ->end();
        $children
            ->booleanNode('group_roles')
            ->info('Restrict the configuration screen group by group with ROLE_CONFIG_ACTION_* roles')
            ->defaultFalse()
            ->end();

        return $treeBuilder;
    }
}
