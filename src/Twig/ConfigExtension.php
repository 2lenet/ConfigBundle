<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Twig;

use Doctrine\ORM\EntityManagerInterface;
use Lle\ConfigBundle\Contracts\ConfigInterface;
use Lle\ConfigBundle\Contracts\TenantInterface;
use Lle\ConfigBundle\Repository\AbstractConfigRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class ConfigExtension extends AbstractExtension
{
    private const TYPES = [
        ConfigInterface::BOOL,
        ConfigInterface::STRING,
        ConfigInterface::TEXT,
        ConfigInterface::INT,
        ConfigInterface::FLOAT,
        ConfigInterface::PASSWORD,
    ];

    public function __construct(
        protected EntityManagerInterface $em,
        protected bool $usingTenant = false,
        protected ?TenantInterface $tenantService = null,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('get_config_value', [$this, 'getConfigValue']),
        ];
    }

    /**
     * Read only: a missing key is not created, it gives the default (created by the warm-up or by your code, init*()).
     * The default is converted to the requested type: a missing default is the empty value of that type.
     * With "using_tenant", the value of the current tenant is read if it has one, otherwise the global value.
     */
    public function getConfigValue(string $type, string $group, string $name, mixed $default = null): bool|string|int|null|float
    {
        if (!in_array($type, self::TYPES, true)) {
            return null;
        }

        /** @var AbstractConfigRepository $configRepository */
        $configRepository = $this->em->getRepository(ConfigInterface::class);

        return $configRepository->readValue($type, $group, $name, $this->convertDefault($type, $default), $this->getCurrentTenantId());
    }

    protected function getCurrentTenantId(): ?int
    {
        if (!$this->usingTenant) {
            return null;
        }

        return $this->tenantService?->getTenantId() ?: null;
    }

    private function convertDefault(string $type, mixed $default): bool|string|int|float
    {
        return match ($type) {
            ConfigInterface::BOOL => (bool) $default,
            ConfigInterface::INT => (int) $default,
            ConfigInterface::FLOAT => (float) $default,
            default => (string) $default,
        };
    }
}
