<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Tests\Repository;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Lle\ConfigBundle\Tests\Fixtures\Config;
use Lle\ConfigBundle\Tests\Support\DoctrineTestCase;

/**
 * Two requests that create the same key at the same time: with a unique constraint on the table the second one reads
 * the row of the first; without it, the oldest row is always the one read.
 */
class ConcurrentCreationTest extends DoctrineTestCase
{
    private const GROUP = 'Calendar';
    private const LABEL = 'title';
    private const TENANT_ID = 7;
    private const FIRST_VALUE = 'first';
    private const SECOND_VALUE = 'second';

    public function testTheInsertOfAKeyCreatedInTheMeantimeReadsTheExistingRow(): void
    {
        $this->entityManager->getConnection()->executeStatement(
            'CREATE UNIQUE INDEX uniq_config_key ON ' . self::CONFIG_TABLE . ' ("group", label, tenant_id)',
        );
        $this->saveConfig(Config::create(self::GROUP, self::LABEL, self::TENANT_ID)->setValueString(self::FIRST_VALUE));
        $this->entityManager->clear();

        $inserted = $this->insertConfig(Config::create(self::GROUP, self::LABEL, self::TENANT_ID)->setValueString(self::SECOND_VALUE));

        self::assertSame(self::FIRST_VALUE, $inserted->getValueString());
        self::assertSame(1, $this->countStoredConfigs(self::GROUP, self::LABEL));
    }

    public function testAViolationOfAnotherConstraintIsNotHidden(): void
    {
        $this->entityManager->getConnection()->executeStatement(
            'CREATE UNIQUE INDEX uniq_config_value ON ' . self::CONFIG_TABLE . ' (value_string)',
        );
        $this->saveConfig(Config::create(self::GROUP, 'other', self::TENANT_ID)->setValueString(self::FIRST_VALUE));
        $this->entityManager->clear();

        $this->expectException(UniqueConstraintViolationException::class);

        $this->insertConfig(Config::create(self::GROUP, self::LABEL, self::TENANT_ID)->setValueString(self::FIRST_VALUE));
    }

    public function testTheOldestRowIsReadWhenAKeyIsDuplicated(): void
    {
        $this->saveConfig(Config::create(self::GROUP, self::LABEL)->setValueString(self::FIRST_VALUE));
        $this->saveConfig(Config::create(self::GROUP, self::LABEL)->setValueString(self::SECOND_VALUE));
        $this->entityManager->clear();

        self::assertSame(self::FIRST_VALUE, $this->repository->getString(self::GROUP, self::LABEL, 'default'));
    }

    private function insertConfig(Config $config): Config
    {
        $method = new \ReflectionMethod($this->repository, 'insertConfig');

        /** @var Config $inserted */
        $inserted = $method->invoke($this->repository, $config);

        return $inserted;
    }
}
