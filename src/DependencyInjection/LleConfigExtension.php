<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\DependencyInjection;

use Lle\ConfigBundle\Security\ConfigCredentialWarmup;
use Lle\CredentialBundle\Contracts\CredentialWarmupInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader;
use Symfony\Component\DependencyInjection\Extension\Extension;

/**
 * This is the class that loads and manages your bundle configuration.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class LleConfigExtension extends Extension
{
    /**
     * {@inheritdoc}
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__ . "/../Resources/config"));
        $loader->load("services.yaml");

        $configuration = new Configuration();
        $processedConfig = $this->processConfiguration($configuration, $configs);

        $container->setParameter('lle_config.using_tenant', $processedConfig['using_tenant']);
        $container->setParameter('lle_config.group_roles', $processedConfig['group_roles']);
        if ($processedConfig['tenant_service']) {
            $container->setAlias('lle_config.tenant_service', $processedConfig['tenant_service']);
        }

        // the credential bundle is optional: tagged "credential.warmup" through its autoconfiguration
        if (interface_exists(CredentialWarmupInterface::class)) {
            $container->register(ConfigCredentialWarmup::class)
                ->setAutowired(true)
                ->setAutoconfigured(true);
        }
    }
}
