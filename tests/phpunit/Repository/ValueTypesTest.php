<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Tests\Repository;

use Lle\ConfigBundle\Contracts\ConfigInterface;
use Lle\ConfigBundle\Tests\Support\DoctrineTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * get*(), set*() and init*() behave the same way for the six types.
 */
class ValueTypesTest extends DoctrineTestCase
{
    private const GROUP = 'Types';
    private const LABEL = 'key';
    private const TENANT_ID = 7;

    /**
     * @return iterable<string, array{string, string, bool|string|int|float, bool|string|int|float}>
     */
    public static function types(): iterable
    {
        yield 'bool' => [ConfigInterface::BOOL, 'Bool', true, false];
        yield 'string' => [ConfigInterface::STRING, 'String', 'default', 'written'];
        yield 'text' => [ConfigInterface::TEXT, 'Text', "first\nline", "other\ntext"];
        yield 'int' => [ConfigInterface::INT, 'Int', 12, 0];
        yield 'float' => [ConfigInterface::FLOAT, 'Float', 1.5, 2.25];
        yield 'password' => [ConfigInterface::PASSWORD, 'Password', 'secret', 'new-secret'];
    }

    #[DataProvider('types')]
    public function testAMissingKeyIsCreatedWithItsTypeAndDefault(string $type, string $method, bool|string|int|float $default, bool|string|int|float $other): void
    {
        self::assertSame($default, $this->call('get' . $method, $default));
        $this->entityManager->clear();

        self::assertSame(1, $this->countStoredConfigs(self::GROUP, self::LABEL));
        self::assertSame($type, $this->repository->findOneBy(['group' => self::GROUP, 'label' => self::LABEL])?->getValueType());
        self::assertSame($default, $this->call('get' . $method, $other));
    }

    #[DataProvider('types')]
    public function testInitCreatesOnceAndLeavesAnExistingValue(string $type, string $method, bool|string|int|float $default, bool|string|int|float $other): void
    {
        self::assertSame($default, $this->call('init' . $method, $default));
        self::assertSame($default, $this->call('init' . $method, $other));

        self::assertSame(1, $this->countStoredConfigs(self::GROUP, self::LABEL));
    }

    #[DataProvider('types')]
    public function testSetWritesTheValueAndCreatesTheKey(string $type, string $method, bool|string|int|float $default, bool|string|int|float $other): void
    {
        $this->call('set' . $method, $other);
        $this->entityManager->clear();

        self::assertSame(1, $this->countStoredConfigs(self::GROUP, self::LABEL));
        self::assertSame($other, $this->call('get' . $method, $default));

        $this->call('set' . $method, $default);
        $this->entityManager->clear();

        self::assertSame($default, $this->call('get' . $method, $other));
        self::assertSame(1, $this->countStoredConfigs(self::GROUP, self::LABEL));
    }

    #[DataProvider('types')]
    public function testTheValueOfATenantIsKeptApartFromTheGlobalOne(string $type, string $method, bool|string|int|float $default, bool|string|int|float $other): void
    {
        $this->call('set' . $method, $default);
        $this->call('set' . $method, $other, self::TENANT_ID);
        $this->entityManager->clear();

        self::assertSame($default, $this->call('get' . $method, $other));
        self::assertSame($other, $this->call('get' . $method, $default, self::TENANT_ID));
        self::assertSame(2, $this->countStoredConfigs(self::GROUP, self::LABEL));
    }

    private function call(string $method, bool|string|int|float $value, ?int $tenantId = null): mixed
    {
        return $this->repository->{$method}(self::GROUP, self::LABEL, $value, $tenantId);
    }
}
