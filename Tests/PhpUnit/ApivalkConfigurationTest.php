<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit;

use apivalk\apivalk\Http\i18n\Locale;
use apivalk\apivalk\Http\i18n\LocalizationConfiguration;
use apivalk\apivalk\Http\Response\InternalServerErrorApivalkResponse;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use apivalk\apivalk\ApivalkConfiguration;
use apivalk\apivalk\Router\AbstractRouter;
use apivalk\apivalk\Middleware\MiddlewareStack;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class ApivalkConfigurationTest extends TestCase
{
    public function testGetters(): void
    {
        $router = $this->createStub(AbstractRouter::class);
        $exceptionHandler = static fn(\Throwable $throwable): InternalServerErrorApivalkResponse
            => new InternalServerErrorApivalkResponse();
        $container = $this->createStub(ContainerInterface::class);
        $logger = $this->createStub(LoggerInterface::class);
        $localizationConfiguration = new LocalizationConfiguration(Locale::en());

        $config = new ApivalkConfiguration($router, $exceptionHandler, $container, $logger);

        $this->assertSame($router, $config->getRouter());
        $this->assertSame($exceptionHandler, $config->getExceptionHandler());
        $this->assertSame($container, $config->getContainer());
        $this->assertSame($logger, $config->getLogger());
        $this->assertInstanceOf(MiddlewareStack::class, $config->getMiddlewareStack());
        $this->assertEquals($localizationConfiguration->getDefaultLocale(), $config->getLocalizationConfiguration()->getDefaultLocale());
    }

    public function testDefaults(): void
    {
        $config = new ApivalkConfiguration($this->createStub(AbstractRouter::class));

        $this->assertInstanceOf(
            InternalServerErrorApivalkResponse::class,
            ($config->getExceptionHandler())(new \RuntimeException('x'))
        );
        $this->assertNull($config->getContainer());
        $this->assertInstanceOf(NullLogger::class, $config->getLogger());
        $this->assertInstanceOf(Psr17Factory::class, $config->getResponseFactory());
        $this->assertInstanceOf(Psr17Factory::class, $config->getStreamFactory());
        $this->assertNull($config->getDateTimeTimezone());
    }

    public function testDateTimeTimezoneIsConfigurable(): void
    {
        $timezone = new \DateTimeZone('Europe/Berlin');
        $config = new ApivalkConfiguration($this->createStub(AbstractRouter::class));

        $config->setDateTimeTimezone($timezone);

        $this->assertSame($timezone, $config->getDateTimeTimezone());
    }

    public function testPsr17FactoriesAreReplaceable(): void
    {
        $responseFactory = $this->createStub(ResponseFactoryInterface::class);
        $streamFactory = $this->createStub(StreamFactoryInterface::class);
        $config = new ApivalkConfiguration($this->createStub(AbstractRouter::class));

        $config->setResponseFactory($responseFactory);
        $config->setStreamFactory($streamFactory);

        $this->assertSame($responseFactory, $config->getResponseFactory());
        $this->assertSame($streamFactory, $config->getStreamFactory());
    }

    public function testAnInvalidTrustedProxyFailsWhenItIsConfigured(): void
    {
        $config = new ApivalkConfiguration($this->createStub(AbstractRouter::class));

        // not on the first request behind the load balancer
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('proxy.internal');

        $config->setTrustedProxies(['10.0.0.0/8', 'proxy.internal']);
    }

    public function testValidTrustedProxiesAreKept(): void
    {
        $config = new ApivalkConfiguration($this->createStub(AbstractRouter::class));

        $config->setTrustedProxies(['10.0.0.0/8', '2001:db8::/32']);

        $this->assertSame(['10.0.0.0/8', '2001:db8::/32'], $config->getTrustedProxies());
    }
}
