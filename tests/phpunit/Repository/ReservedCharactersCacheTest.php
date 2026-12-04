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
}
