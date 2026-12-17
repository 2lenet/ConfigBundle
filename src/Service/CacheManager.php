<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Service;

use Lle\ConfigBundle\Contracts\ConfigInterface;
use Psr\Cache\CacheItemPoolInterface;

class CacheManager
{
    private const KEY_PREFIX = 'lle_config_cache';
    private const KEY_SEPARATOR = '_';

    public function __construct(
        protected CacheItemPoolInterface $cache,
    ) {
    }

    /**
     * A Password is never written to the cache pool (shared Redis, files of var/cache, backups…): it is read from the
     * database each time. An entry left by an older version is removed.
     */
    public function set(ConfigInterface $config): void
    {
        if ($config->getValueType() === ConfigInterface::PASSWORD) {
            $this->delete($config);

            return;
        }

        $cacheKey = $this->generateCacheKey(
            (string) $config->getGroup(),
            (string) $config->getLabel(),
            (string) $config->getValueType(),
            $config->getTenantId(),
        );

        switch ($config->getValueType()) {
            case ConfigInterface::INT:
                $value = $config->getValueInt();
                break;
            case ConfigInterface::BOOL:
                $value = $config->getValueBool();
                break;
            case ConfigInterface::TEXT:
                $value = $config->getValueText();
                break;
            case ConfigInterface::STRING:
                $value = $config->getValueString();
                break;
            case ConfigInterface::FLOAT:
                $value = $config->getValueFloat();
                break;
            default:
                $value = null;
        }

        if ($value === null) {
            // no value any more: the previous one must not be served from the cache
            $this->cache->deleteItem($cacheKey);

            return;
        }

        $item = $this->cache->getItem($cacheKey);
        $item->set($value);
        $this->cache->save($item);
    }

    /**
     * A deleted configuration must not be served from the cache any longer.
     */
    public function delete(ConfigInterface $config): void
    {
        $this->cache->deleteItem($this->generateCacheKey(
            (string) $config->getGroup(),
            (string) $config->getLabel(),
            (string) $config->getValueType(),
            $config->getTenantId(),
        ));
    }

    public function get(string $group, string $label, string $valueType, ?int $tenantId = null): int|string|bool|null|float
    {
        if ($valueType === ConfigInterface::PASSWORD) {
            return null;
        }

        $cacheKey = $this->generateCacheKey(
            $group,
            $label,
            $valueType,
            $tenantId
        );

        $item = $this->cache->getItem($cacheKey);
        if ($item->isHit()) {
            return $item->get();
        }

        return null;
    }

    /**
     * The key is a hash of the (group, label, type, tenant) tuple: a group or a label may contain any character,
     * including the ones a PSR-6 key reserves ({}()/\@:) and the separator itself, and two distinct tuples never
     * share a key ("A_B"/"C" and "A"/"B_C" would with a plain join).
     */
    public function generateCacheKey(string $group, string $label, string $valueType, ?int $tenantId = null): string
    {
        $parts = [$group, $label, $valueType];
        if ($tenantId) {
            $parts[] = $tenantId;
        }

        return self::KEY_PREFIX . self::KEY_SEPARATOR . hash('sha256', json_encode($parts, JSON_THROW_ON_ERROR));
    }
}
