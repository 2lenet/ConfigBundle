<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Tests\Service;

use Lle\ConfigBundle\Contracts\ConfigInterface;
use Lle\ConfigBundle\Service\CacheManager;
use Lle\ConfigBundle\Tests\Fixtures\Config;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

class CacheManagerTest extends TestCase
{
    private const GROUP = 'Mail';
    private const LABEL = 'host';

    public function testAValueIsCachedThenReplaced(): void
    {
        $cacheManager = new CacheManager(new ArrayAdapter());

        $cacheManager->set(Config::create(self::GROUP, self::LABEL)->setValueString('smtp.old'));
        $cacheManager->set(Config::create(self::GROUP, self::LABEL)->setValueString('smtp.new'));

        self::assertSame('smtp.new', $cacheManager->get(self::GROUP, self::LABEL, ConfigInterface::STRING));
    }

    public function testAValueThatBecomesNullIsNoLongerServedFromTheCache(): void
    {
        $cacheManager = new CacheManager(new ArrayAdapter());
        $cacheManager->set(Config::create(self::GROUP, self::LABEL)->setValueString('smtp.old'));

        $cacheManager->set(Config::create(self::GROUP, self::LABEL)->setValueString(null));

        self::assertNull($cacheManager->get(self::GROUP, self::LABEL, ConfigInterface::STRING));
    }
}
