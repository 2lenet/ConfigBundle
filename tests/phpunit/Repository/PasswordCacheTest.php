<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Tests\Repository;

use Lle\ConfigBundle\Contracts\ConfigInterface;
use Lle\ConfigBundle\Service\CacheManager;
use Lle\ConfigBundle\Tests\Fixtures\Config;
use Lle\ConfigBundle\Tests\Support\DoctrineTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * A password is never written to the cache pool: every reading goes to the database.
 */
class PasswordCacheTest extends DoctrineTestCase
{
    private const GROUP = 'Mail';
    private const LABEL = 'password';
    private const STORED_PASSWORD = 'first-secret';

    public function testAPasswordIsReadFromTheDatabaseEachTime(): void
    {
        $this->saveConfig(
            Config::create(self::GROUP, self::LABEL)->setValueType(ConfigInterface::PASSWORD)->setValueString(self::STORED_PASSWORD),
        );
        $this->entityManager->clear();

        self::assertSame(self::STORED_PASSWORD, $this->repository->getPassword(self::GROUP, self::LABEL, ''));
        $this->changeStoredPassword('changed-in-database');

        self::assertSame('changed-in-database', $this->repository->getPassword(self::GROUP, self::LABEL, ''));
    }

    public function testNothingOfAPasswordReachesTheCachePool(): void
    {
        $pool = new ArrayAdapter();
        $cacheManager = new CacheManager($pool);
        $config = Config::create(self::GROUP, self::LABEL)->setValueType(ConfigInterface::PASSWORD)->setValueString(self::STORED_PASSWORD);

        $cacheManager->set($config);

        $key = $cacheManager->generateCacheKey(self::GROUP, self::LABEL, ConfigInterface::PASSWORD);
        self::assertFalse($pool->hasItem($key));
        self::assertNull($cacheManager->get(self::GROUP, self::LABEL, ConfigInterface::PASSWORD));
    }

    public function testAnEntryLeftByAnOlderVersionIsRemoved(): void
    {
        $pool = new ArrayAdapter();
        $cacheManager = new CacheManager($pool);
        $key = $cacheManager->generateCacheKey(self::GROUP, self::LABEL, ConfigInterface::PASSWORD);
        $pool->save($pool->getItem($key)->set(self::STORED_PASSWORD));

        $cacheManager->set(Config::create(self::GROUP, self::LABEL)->setValueType(ConfigInterface::PASSWORD)->setValueString('x'));

        self::assertFalse($pool->hasItem($key));
    }

    public function testAWrittenPasswordIsReadBack(): void
    {
        $this->repository->getPassword(self::GROUP, self::LABEL, self::STORED_PASSWORD);

        $this->repository->setPassword(self::GROUP, self::LABEL, 'new-secret');

        self::assertSame('new-secret', $this->repository->getPassword(self::GROUP, self::LABEL, self::STORED_PASSWORD));
    }

    private function changeStoredPassword(string $password): void
    {
        $this->entityManager->getConnection()->executeStatement(
            'UPDATE ' . self::CONFIG_TABLE . ' SET value_string = ? WHERE label = ?',
            [$password, self::LABEL],
        );
        $this->entityManager->clear();
    }
}
