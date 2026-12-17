<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Tests\Twig;

use Doctrine\ORM\EntityManagerInterface;
use Lle\ConfigBundle\Contracts\ConfigInterface;
use Lle\ConfigBundle\Contracts\TenantInterface;
use Lle\ConfigBundle\Repository\AbstractConfigRepository;
use Lle\ConfigBundle\Twig\ConfigExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ConfigExtensionTest extends TestCase
{
    private const GROUP = 'Mail';
    private const NAME = 'host';
    private const TENANT_ID = 7;

    /** @var AbstractConfigRepository&MockObject */
    private AbstractConfigRepository $repository;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(AbstractConfigRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->entityManager->method('getRepository')->with(ConfigInterface::class)->willReturn($this->repository);
    }

    public function testPasswordIsRead(): void
    {
        $this->repository->expects(self::once())
            ->method('readValue')
            ->with(ConfigInterface::PASSWORD, self::GROUP, self::NAME, 'fallback', null)
            ->willReturn('secret');

        self::assertSame('secret', $this->createExtension()->getConfigValue(ConfigInterface::PASSWORD, self::GROUP, self::NAME, 'fallback'));
    }

    /**
     * @return array<string, array{string, bool|float|int|string}>
     */
    public static function missingDefaultProvider(): array
    {
        return [
            'bool' => [ConfigInterface::BOOL, false],
            'string' => [ConfigInterface::STRING, ''],
            'text' => [ConfigInterface::TEXT, ''],
            'int' => [ConfigInterface::INT, 0],
            'float' => [ConfigInterface::FLOAT, 0.0],
            'password' => [ConfigInterface::PASSWORD, ''],
        ];
    }

    #[DataProvider('missingDefaultProvider')]
    public function testMissingDefaultIsTheEmptyValueOfTheType(string $type, bool|float|int|string $expectedDefault): void
    {
        $this->repository->expects(self::once())
            ->method('readValue')
            ->with($type, self::GROUP, self::NAME, $expectedDefault, null)
            ->willReturn($expectedDefault);

        self::assertSame($expectedDefault, $this->createExtension()->getConfigValue($type, self::GROUP, self::NAME));
    }

    public function testDefaultIsConvertedToTheRequestedType(): void
    {
        $this->repository->expects(self::once())
            ->method('readValue')
            ->with(ConfigInterface::INT, self::GROUP, self::NAME, 25, null)
            ->willReturn(25);

        self::assertSame(25, $this->createExtension()->getConfigValue(ConfigInterface::INT, self::GROUP, self::NAME, '25'));
    }

    public function testUnknownTypeReturnsNull(): void
    {
        $this->repository->expects(self::never())->method('readValue');

        self::assertNull($this->createExtension()->getConfigValue('Unknown', self::GROUP, self::NAME, 'fallback'));
    }

    public function testTheCurrentTenantIsUsedWithUsingTenant(): void
    {
        $this->repository->expects(self::once())
            ->method('readValue')
            ->with(ConfigInterface::STRING, self::GROUP, self::NAME, '', self::TENANT_ID)
            ->willReturn('of the tenant');

        $extension = $this->createExtension(true, $this->createTenantService(self::TENANT_ID));

        self::assertSame('of the tenant', $extension->getConfigValue(ConfigInterface::STRING, self::GROUP, self::NAME));
    }

    public function testTheTenantIsIgnoredWithoutUsingTenant(): void
    {
        $this->repository->expects(self::once())
            ->method('readValue')
            ->with(ConfigInterface::STRING, self::GROUP, self::NAME, '', null)
            ->willReturn('global');

        $extension = $this->createExtension(false, $this->createTenantService(self::TENANT_ID));

        self::assertSame('global', $extension->getConfigValue(ConfigInterface::STRING, self::GROUP, self::NAME));
    }

    public function testWithoutTenantServiceOnlyTheGlobalValueIsRead(): void
    {
        $this->repository->expects(self::once())
            ->method('readValue')
            ->with(ConfigInterface::STRING, self::GROUP, self::NAME, '', null)
            ->willReturn('global');

        self::assertSame('global', $this->createExtension(true)->getConfigValue(ConfigInterface::STRING, self::GROUP, self::NAME));
    }

    private function createExtension(bool $usingTenant = false, ?TenantInterface $tenantService = null): ConfigExtension
    {
        return new ConfigExtension($this->entityManager, $usingTenant, $tenantService);
    }

    private function createTenantService(?int $tenantId): TenantInterface
    {
        $tenantService = $this->createStub(TenantInterface::class);
        $tenantService->method('getTenantId')->willReturn($tenantId);

        return $tenantService;
    }
}
