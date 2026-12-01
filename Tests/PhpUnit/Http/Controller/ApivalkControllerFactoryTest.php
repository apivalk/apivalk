<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Http\Controller;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Controller\ApivalkControllerFactory;
use apivalk\apivalk\Tests\PhpUnit\Http\Controller\Stub\InvokableController;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

final class ApivalkControllerFactoryTest extends TestCase
{
    public function testCreateWithContainer(): void
    {
        $controller = $this->createStub(InvokableController::class);
        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())->method('has')->with('MyController')->willReturn(true);
        $container->expects($this->once())->method('get')->with('MyController')->willReturn($controller);

        $factory = new ApivalkControllerFactory($container);
        $result = $factory->create('MyController');

        $this->assertSame($controller, $result);
    }

    public function testCreateRejectsAControllerWithoutInvoke(): void
    {
        $controller = $this->createStub(AbstractApivalkController::class);
        $container = $this->createMock(ContainerInterface::class);
        $container->expects($this->once())->method('has')->with('NoInvokeController')->willReturn(true);
        $container->expects($this->once())->method('get')->with('NoInvokeController')->willReturn($controller);

        $factory = new ApivalkControllerFactory($container);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('has no __invoke() method');

        $factory->create('NoInvokeController');
    }

    public function testCreateWithoutContainer(): void
    {
        $factory = new ApivalkControllerFactory();
        
        // Use an anonymous class that exists
        $controllerClass = (new class extends AbstractApivalkController {
            public static function getRoute(): Route { return new Route('/', HttpMethodEnum::Get); }
            public function __invoke(ApivalkRequestInterface $request): AbstractApivalkResponse { return $this->createStub(AbstractApivalkResponse::class); }
        })::class;

        $result = $factory->create($controllerClass);
        $this->assertInstanceOf($controllerClass, $result);
    }

    public function testCreateNonExistentClass(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Controller class "NonExistent" does not exist');
        
        $factory = new ApivalkControllerFactory();
        $factory->create('NonExistent');
    }

    public function testCreateInvalidClass(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('must extend AbstractApivalkController');
        
        $factory = new ApivalkControllerFactory();
        $factory->create(\stdClass::class);
    }
}
