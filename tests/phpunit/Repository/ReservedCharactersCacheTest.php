<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Tests\Repository;

use Lle\ConfigBundle\Contracts\ConfigInterface;
use Lle\ConfigBundle\Tests\Support\DoctrineTestCase;
use Symfony\Component\Cache\CacheItem;

/**
 * A group or a label may contain characters a PSR-6 cache key reserves ({}()/\@:), such as
 * "from (0 - 23)". Symfony < 8.1 refuses such a key on every pool (8.1 only checks it in an
 * assert()): the key itself must be free of them.
 */
class ReservedCharactersCacheTest extends DoctrineTestCase
{
    private const GROUP = 'opening_hours';
    private const LABEL = 'from (0 - 23)';
    private const TENANT_ID = 122;

    public function testTheCacheKeyHasNoReservedCharacter(): void
    {
        $cacheKey = $this->cacheManager->generateCacheKey('a{b}/c', 'd(e)\\f@g:h', ConfigInterface::FLOAT, self::TENANT_ID);

        self::assertFalse(strpbrk($cacheKey, CacheItem::RESERVED_CHARACTERS));
    }

    public function testAConfigWithReservedCharactersIsReadAndWritten(): void
    {
        self::assertSame(0.0, $this->repository->getFloat(self::GROUP, self::LABEL, 0, self::TENANT_ID));

        $this->repository->setFloat(self::GROUP, self::LABEL, 7, self::TENANT_ID);

        self::assertSame(7.0, $this->repository->getFloat(self::GROUP, self::LABEL, 0, self::TENANT_ID));
    }

    /**
     * Labels that differ only by a reserved character keep their own cache entry.
     */
    public function testLabelsDifferingByAReservedCharacterDoNotShareTheirCacheEntry(): void
    {
        $this->repository->setFloat(self::GROUP, 'to (0 - 23)', 23, self::TENANT_ID);
        $this->repository->setFloat(self::GROUP, 'to (0 - 23', 20, self::TENANT_ID);

        self::assertSame(23.0, $this->repository->getFloat(self::GROUP, 'to (0 - 23)', 0, self::TENANT_ID));
        self::assertSame(20.0, $this->repository->getFloat(self::GROUP, 'to (0 - 23', 0, self::TENANT_ID));
    }

    /**
     * The separator of the key is a character of the labels too: "A_B"/"C" and "A"/"B_C" are two configurations.
     */
    public function testConfigsWhoseNamesJoinToTheSameStringDoNotShareTheirCacheEntry(): void
    {
        self::assertNotSame(
            $this->cacheManager->generateCacheKey('CONFIG_api', 'secret', ConfigInterface::STRING),
            $this->cacheManager->generateCacheKey('CONFIG', 'api_secret', ConfigInterface::STRING),
        );

        $this->repository->setString('CONFIG_api', 'secret', 'first');
        $this->repository->setString('CONFIG', 'api_secret', 'second');

        self::assertSame('first', $this->repository->getString('CONFIG_api', 'secret', ''));
        self::assertSame('second', $this->repository->getString('CONFIG', 'api_secret', ''));
    }

    public function testTheKeyOfATenantDiffersFromTheGlobalOne(): void
    {
        self::assertNotSame(
            $this->cacheManager->generateCacheKey('g', 'l', ConfigInterface::STRING),
            $this->cacheManager->generateCacheKey('g', 'l', ConfigInterface::STRING, self::TENANT_ID),
        );
    }
}
