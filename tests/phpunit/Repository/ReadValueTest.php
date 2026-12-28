<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Tests\Repository;

use Lle\ConfigBundle\Contracts\ConfigInterface;
use Lle\ConfigBundle\Tests\Fixtures\Config;
use Lle\ConfigBundle\Tests\Support\DoctrineTestCase;

/**
 * Read only lookup (Twig function): never creates the key, the value of the tenant wins over the global one.
 */
class ReadValueTest extends DoctrineTestCase
{
    private const GROUP = 'Design';
    private const LABEL = 'Logo Url';
    private const TENANT_ID = 7;
    private const OTHER_TENANT_ID = 8;
    private const GLOBAL_VALUE = 'global.png';
    private const TENANT_VALUE = 'tenant.png';
    private const DEFAULT_VALUE = 'default.png';

    public function testAMissingKeyGivesTheDefaultAndIsNotCreated(): void
    {
        self::assertSame(self::DEFAULT_VALUE, $this->readString(self::DEFAULT_VALUE));
        self::assertSame(self::DEFAULT_VALUE, $this->readString(self::DEFAULT_VALUE, self::TENANT_ID));

        self::assertSame(0, $this->countStoredConfigs(self::GROUP, self::LABEL));
    }

    public function testTheGlobalValueIsRead(): void
    {
        $this->saveConfig(Config::create(self::GROUP, self::LABEL)->setValueString(self::GLOBAL_VALUE));

        self::assertSame(self::GLOBAL_VALUE, $this->readString(self::DEFAULT_VALUE));
    }

    public function testTheValueOfTheTenantWinsOverTheGlobalOne(): void
    {
        $this->saveConfig(Config::create(self::GROUP, self::LABEL)->setValueString(self::GLOBAL_VALUE));
        $this->saveConfig(Config::create(self::GROUP, self::LABEL, self::TENANT_ID)->setValueString(self::TENANT_VALUE));

        self::assertSame(self::TENANT_VALUE, $this->readString(self::DEFAULT_VALUE, self::TENANT_ID));
        self::assertSame(self::GLOBAL_VALUE, $this->readString(self::DEFAULT_VALUE));
    }

    public function testATenantWithoutValueReadsTheGlobalOneNotTheOneOfAnotherTenant(): void
    {
        $this->saveConfig(Config::create(self::GROUP, self::LABEL)->setValueString(self::GLOBAL_VALUE));
        $this->saveConfig(Config::create(self::GROUP, self::LABEL, self::OTHER_TENANT_ID)->setValueString(self::TENANT_VALUE));

        self::assertSame(self::GLOBAL_VALUE, $this->readString(self::DEFAULT_VALUE, self::TENANT_ID));
    }

    public function testTheValueOfTheTenantIsNotServedAfterItsDeletion(): void
    {
        $this->saveConfig(Config::create(self::GROUP, self::LABEL)->setValueString(self::GLOBAL_VALUE));
        $line = $this->saveConfig(Config::create(self::GROUP, self::LABEL, self::TENANT_ID)->setValueString(self::TENANT_VALUE));
        self::assertSame(self::TENANT_VALUE, $this->readString(self::DEFAULT_VALUE, self::TENANT_ID));

        $this->cacheManager->delete($line);
        $this->entityManager->remove($line);
        $this->entityManager->flush();

        self::assertSame(self::GLOBAL_VALUE, $this->readString(self::DEFAULT_VALUE, self::TENANT_ID));
    }

    public function testValuesAreReturnedWithTheirType(): void
    {
        $this->saveConfig(Config::create(self::GROUP, 'rows')->setValueType(ConfigInterface::INT)->setValueInt(12));
        $this->saveConfig(Config::create(self::GROUP, 'on')->setValueType(ConfigInterface::BOOL)->setValueBool(true));

        self::assertSame(12, $this->repository->readValue(ConfigInterface::INT, self::GROUP, 'rows', 0));
        self::assertTrue($this->repository->readValue(ConfigInterface::BOOL, self::GROUP, 'on', false));
    }

    private function readString(string $default, ?int $tenantId = null): bool|string|int|float|null
    {
        return $this->repository->readValue(ConfigInterface::STRING, self::GROUP, self::LABEL, $default, $tenantId);
    }
}
