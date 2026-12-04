<?php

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

    public function set(ConfigInterface $config): void
    {
        $cacheKey = $this->generateCacheKey(
            (string) $config->getGroup(),
            (string) $config->getLabel(),
            (string) $config->getValueType(),
            $config->getTenantId(),
        );

        $item = $this->cache->getItem($cacheKey);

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
            case ConfigInterface::PASSWORD:
                $value = $config->getValueString();
                break;
            case ConfigInterface::FLOAT:
                $value = $config->getValueFloat();
                break;
            default:
                $value = null;
        }

        if ($value !== null) {
            $item->set($value);
            $this->cache->save($item);
        }
    }

    public function get(string $group, string $label, string $valueType, ?int $tenantId = null): int|string|bool|null|float
    {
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
     * Each part is URL-encoded: a group or a label may contain characters a PSR-6 key reserves
     * ({}()/\@:), such as "from (0 - 23)", which Symfony < 8.1 refuses. Encoding keeps the key
     * readable and two distinct labels of a group never share a key.
     */
    public function generateCacheKey(string $group, string $label, string $valueType, ?int $tenantId = null): string
    {
        $parts = [self::KEY_PREFIX, $group, $label, $valueType];
        if ($tenantId) {
            $parts[] = (string) $tenantId;
        }

        return implode(self::KEY_SEPARATOR, array_map(rawurlencode(...), $parts));
    }
}
