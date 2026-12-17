<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Tests\DependencyInjection;

use Lle\ConfigBundle\DependencyInjection\LleConfigExtension;
use Lle\ConfigBundle\Security\ConfigCredentialWarmup;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class LleConfigExtensionTest extends TestCase
{
    private const PARAMETER_GROUP_ROLES = 'lle_config.group_roles';

    public function testGroupRolesAreDisabledByDefault(): void
    {
        $container = $this->load([]);

        self::assertFalse($container->getParameter(self::PARAMETER_GROUP_ROLES));
    }

    public function testGroupRolesCanBeEnabled(): void
    {
        $container = $this->load([['group_roles' => true]]);

        self::assertTrue($container->getParameter(self::PARAMETER_GROUP_ROLES));
    }

    public function testUsingTenantIsDisabledByDefaultAndCanBeEnabled(): void
    {
        self::assertFalse($this->load([])->getParameter('lle_config.using_tenant'));
        self::assertTrue($this->load([['using_tenant' => true]])->getParameter('lle_config.using_tenant'));
    }

    public function testUsingTenantRefusesAValueThatIsNotABoolean(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load([['using_tenant' => ['yes']]]);
    }

    public function testTheTenantServiceIsAnAliasWhenGiven(): void
    {
        $container = $this->load([['using_tenant' => true, 'tenant_service' => 'app.tenant']]);

        self::assertSame('app.tenant', (string) $container->getAlias('lle_config.tenant_service'));
    }

    public function testAnExplicitNullTenantServiceIsAccepted(): void
    {
        $container = $this->load([['using_tenant' => false, 'tenant_service' => null]]);

        self::assertFalse($container->hasAlias('lle_config.tenant_service'));
    }

    public function testAnEmptyTenantServiceIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load([['tenant_service' => '  ']]);
    }

    public function testCredentialWarmupIsRegisteredWhenTheCredentialBundleIsActivated(): void
    {
        $container = $this->load([], ['LleCredentialBundle' => 'Lle\\CredentialBundle\\LleCredentialBundle']);

        self::assertTrue($container->hasDefinition(ConfigCredentialWarmup::class));
        self::assertTrue($container->getDefinition(ConfigCredentialWarmup::class)->isAutoconfigured());
    }

    public function testCredentialWarmupIsNotRegisteredWithoutTheCredentialBundle(): void
    {
        self::assertFalse($this->load([], [])->hasDefinition(ConfigCredentialWarmup::class));
    }

    public function testCredentialWarmupIsNotRegisteredWithoutTheListOfBundles(): void
    {
        self::assertFalse($this->load([])->hasDefinition(ConfigCredentialWarmup::class));
    }

    /**
     * @param array<array<string, mixed>> $configs
     * @param array<string, class-string>|null $bundles activated bundles, null: no "kernel.bundles" parameter
     */
    private function load(array $configs, ?array $bundles = null): ContainerBuilder
    {
        $container = new ContainerBuilder();
        if ($bundles !== null) {
            $container->setParameter('kernel.bundles', $bundles);
        }
        $extension = new LleConfigExtension();
        $extension->load($configs, $container);

        return $container;
    }
}
