<?php

declare(strict_types=1);

namespace Lle\ConfigBundle\Tests\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Lle\ConfigBundle\Controller\Crudit\ConfigController;
use Lle\ConfigBundle\Crudit\Config\ConfigCrudConfig;
use Lle\ConfigBundle\Service\CacheManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The pages of creation and edition inherited from Crudit have nothing to show: they answer 404.
 * The cache refresh is a POST (CSRF token checked by the controller).
 */
class ConfigControllerTest extends TestCase
{
    public function testTheCreationPageAnswersNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->createController()->new(new Request());
    }

    public function testTheEditPageAnswersNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->createController()->edit(new Request(), 1);
    }

    #[DataProvider('closedRoutes')]
    public function testTheClosedRoutesAreStillDeclared(string $method, string $path): void
    {
        $attributes = (new \ReflectionMethod(ConfigController::class, $method))->getAttributes(Route::class);

        self::assertCount(1, $attributes);
        self::assertSame($path, $attributes[0]->newInstance()->getPath());
    }

    public function testTheCacheIsRefreshedByPostOnly(): void
    {
        $attributes = (new \ReflectionMethod(ConfigController::class, 'refreshCache'))->getAttributes(Route::class);

        self::assertCount(1, $attributes);
        self::assertSame('/refresh-cache', $attributes[0]->newInstance()->getPath());
        self::assertSame(['POST'], $attributes[0]->newInstance()->getMethods());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function closedRoutes(): iterable
    {
        yield 'new' => ['new', '/new'];
        yield 'edit' => ['edit', '/edit/{id}'];
    }

    private function createController(): ConfigController
    {
        return new ConfigController(
            $this->createStub(ConfigCrudConfig::class),
            new CacheManager(new ArrayAdapter()),
            $this->createStub(EntityManagerInterface::class),
        );
    }
}
