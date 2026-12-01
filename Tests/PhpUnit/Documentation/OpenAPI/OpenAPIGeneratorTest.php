<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\OpenAPI;

use apivalk\apivalk\Http\Method\HttpMethodEnum;
use apivalk\apivalk\Apivalk;
use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;
use apivalk\apivalk\Documentation\ApivalkResponseDocumentation;
use apivalk\apivalk\Documentation\OpenAPI\Object\ComponentsObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\InfoObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\SecuritySchemeObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\ServerObject;
use apivalk\apivalk\Documentation\OpenAPI\Object\TagObject;
use apivalk\apivalk\Documentation\OpenAPI\OpenAPIGenerator;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Router\AbstractRouter;
use apivalk\apivalk\Router\Route\Route;
use apivalk\apivalk\Security\SecuritySchemeCollection;
use PHPUnit\Framework\TestCase;

final class OpenAPIGeneratorTest extends TestCase
{
    public function testGenerateJson(): void
    {
        $route = new Route('/test', HttpMethodEnum::Get);
        
        $controllerClass = $this->defineTestController();

        $router = $this->createStub(AbstractRouter::class);
        $router->method('getRoutes')->willReturn([
            ['route' => $route, 'controllerClass' => $controllerClass]
        ]);

        $apivalk = $this->createStub(Apivalk::class);
        $apivalk->method('getRouter')->willReturn($router);

        $info = new InfoObject('Title', '1.0.0');
        $server = new ServerObject('http://localhost');
        $components = new ComponentsObject();

        $generator = new OpenAPIGenerator($apivalk, $info, [$server], $components);
        
        $json = $generator->generate();
        $this->assertIsString($json);
        
        $data = json_decode($json, true);
        $this->assertEquals('3.2.0', $data['openapi']);
        $this->assertEquals('Title', $data['info']['title']);
        $this->assertEquals('http://localhost', $data['servers'][0]['url']);
        $this->assertArrayHasKey('/test', $data['paths']);
    }

    public function testExcludedRoutesAreOmittedFromPaths(): void
    {
        $controllerClass = $this->defineTestController();

        $router = $this->createStub(AbstractRouter::class);
        $router->method('getRoutes')->willReturn([
            ['route' => new Route('/test', HttpMethodEnum::Get), 'controllerClass' => $controllerClass],
            [
                'route' => Route::get('/internal')->excludeFromDocumentation(),
                'controllerClass' => $controllerClass
            ],
        ]);

        $apivalk = $this->createStub(Apivalk::class);
        $apivalk->method('getRouter')->willReturn($router);

        $json = new OpenAPIGenerator($apivalk, new InfoObject('Title', '1.0.0'))->generate();
        $data = json_decode($json, true);

        $this->assertArrayHasKey('/test', $data['paths']);
        $this->assertArrayNotHasKey('/internal', $data['paths']);
    }

    public function testExcludedRoutesAreDocumentedWhenForceIncluded(): void
    {
        $controllerClass = $this->defineTestController();

        $generator = $this->createGeneratorForRoutes([
            ['route' => new Route('/test', HttpMethodEnum::Get), 'controllerClass' => $controllerClass],
            [
                'route' => Route::get('/internal')->excludeFromDocumentation(),
                'controllerClass' => $controllerClass
            ],
        ]);

        $data = json_decode($generator->forceIncludeExcludedRoutes()->generate(), true);

        $this->assertArrayHasKey('/test', $data['paths']);
        $this->assertArrayHasKey('/internal', $data['paths']);
    }

    public function testOnlyRoutesWithTheGivenTagsAreDocumented(): void
    {
        $controllerClass = $this->defineTestController();

        $generator = $this->createGeneratorForRoutes([
            [
                'route' => Route::get('/animals')->tags([new TagObject('Animals')]),
                'controllerClass' => $controllerClass
            ],
            [
                'route' => Route::get('/contracts')->tags([new TagObject('Contracts')]),
                'controllerClass' => $controllerClass
            ],
            ['route' => Route::get('/untagged'), 'controllerClass' => $controllerClass],
        ]);

        $data = json_decode($generator->onlyWithTags(['Animals'])->generate(), true);

        $this->assertSame(['/animals'], array_keys($data['paths']));
    }

    public function testTagFilterDoesNotDocumentExcludedRoutes(): void
    {
        $controllerClass = $this->defineTestController();

        $generator = $this->createGeneratorForRoutes([
            [
                'route' => Route::get('/animals')->tags([new TagObject('Animals')]),
                'controllerClass' => $controllerClass
            ],
            [
                'route' => Route::get('/internal/animals')
                    ->tags([new TagObject('Animals')])
                    ->excludeFromDocumentation(),
                'controllerClass' => $controllerClass
            ],
        ]);

        $data = json_decode($generator->onlyWithTags(['Animals'])->generate(), true);

        $this->assertSame(['/animals'], array_keys($data['paths']));
    }

    public function testForceIncludeAndTagFilterCombine(): void
    {
        $controllerClass = $this->defineTestController();

        $generator = $this->createGeneratorForRoutes([
            [
                'route' => Route::get('/animals')->tags([new TagObject('Animals')]),
                'controllerClass' => $controllerClass
            ],
            [
                'route' => Route::get('/internal/animals')
                    ->tags([new TagObject('Animals')])
                    ->excludeFromDocumentation(),
                'controllerClass' => $controllerClass
            ],
            [
                'route' => Route::get('/contracts')->tags([new TagObject('Contracts')]),
                'controllerClass' => $controllerClass
            ],
        ]);

        $data = json_decode(
            $generator->forceIncludeExcludedRoutes()->onlyWithTags(['Animals'])->generate(),
            true
        );

        $this->assertSame(['/animals', '/internal/animals'], array_keys($data['paths']));
    }

    public function testEachGenerateCallStartsFromTheCurrentOptions(): void
    {
        $controllerClass = $this->defineTestController();

        $generator = $this->createGeneratorForRoutes([
            ['route' => new Route('/test', HttpMethodEnum::Get), 'controllerClass' => $controllerClass],
            [
                'route' => Route::get('/internal')->excludeFromDocumentation(),
                'controllerClass' => $controllerClass
            ],
        ]);

        $internal = json_decode($generator->forceIncludeExcludedRoutes(true)->generate(), true);
        $public = json_decode($generator->forceIncludeExcludedRoutes(false)->generate(), true);

        $this->assertSame(['/test', '/internal'], array_keys($internal['paths']));
        $this->assertSame(['/test'], array_keys($public['paths']));
    }

    public function testTagCarriedOnlyByAnExcludedRouteIsRejected(): void
    {
        $controllerClass = $this->defineTestController();

        $generator = $this->createGeneratorForRoutes([
            [
                'route' => Route::get('/animals')->tags([new TagObject('Animals')]),
                'controllerClass' => $controllerClass
            ],
            [
                'route' => Route::get('/internal')
                    ->tags([new TagObject('Internal')])
                    ->excludeFromDocumentation(),
                'controllerClass' => $controllerClass
            ],
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Unknown OpenAPI tag(s) "Internal"');

        $generator->onlyWithTags(['Internal'])->generate();
    }

    public function testUnknownTagNameIsRejectedInsteadOfProducingAnEmptyDocument(): void
    {
        $controllerClass = $this->defineTestController();

        $generator = $this->createGeneratorForRoutes([
            [
                'route' => Route::get('/animals')->tags([new TagObject('Animals')]),
                'controllerClass' => $controllerClass
            ],
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Unknown OpenAPI tag(s) "animals"');

        $generator->onlyWithTags(['animals'])->generate();
    }

    public function testEmptyTagNameIsRejected(): void
    {
        $generator = new OpenAPIGenerator($this->createStub(Apivalk::class));

        $this->expectException(\InvalidArgumentException::class);

        $generator->onlyWithTags(['']);
    }

    public function testOnlyRoutesWithTheGivenMetadataPairAreDocumented(): void
    {
        $data = json_decode(
            $this->createMetadataGenerator()->onlyWithMetadata(['audience' => 'partner'])->generate(),
            true
        );

        $this->assertSame(['/partners', '/partners/beta', '/partners/legacy'], array_keys($data['paths']));
    }

    public function testEveryGivenMetadataPairHasToMatch(): void
    {
        $data = json_decode(
            $this->createMetadataGenerator()->onlyWithMetadata(['audience' => 'partner', 'beta' => true])->generate(),
            true
        );

        $this->assertSame(['/partners/beta'], array_keys($data['paths']));
    }

    public function testARouteMissingOneOfTheGivenMetadataKeysIsDropped(): void
    {
        $data = json_decode(
            $this->createMetadataGenerator()->onlyWithMetadata(['version' => 2])->generate(),
            true
        );

        $this->assertSame(['/partners'], array_keys($data['paths']));
    }

    public function testMetadataValuesAreComparedStrictly(): void
    {
        $generator = $this->createMetadataGenerator();

        $integer = json_decode($generator->onlyWithMetadata(['version' => 1])->generate(), true);
        $string = json_decode($generator->onlyWithMetadata(['version' => '1'])->generate(), true);

        $this->assertSame(['/internal'], array_keys($integer['paths']));
        $this->assertSame(['/partners/legacy'], array_keys($string['paths']));
    }

    public function testMetadataAndTagFiltersBothHaveToPass(): void
    {
        $data = json_decode(
            $this->createMetadataGenerator()
                ->onlyWithMetadata(['audience' => 'partner'])
                ->onlyWithTags(['Beta'])
                ->generate(),
            true
        );

        $this->assertSame(['/partners/beta'], array_keys($data['paths']));
    }

    public function testEmptyMetadataFilterDocumentsEveryRoute(): void
    {
        $data = json_decode($this->createMetadataGenerator()->onlyWithMetadata([])->generate(), true);

        $this->assertSame(
            ['/partners', '/partners/beta', '/partners/legacy', '/internal', '/plain'],
            array_keys($data['paths'])
        );
    }

    public function testMetadataIsNotWrittenIntoTheDocument(): void
    {
        $json = $this->createMetadataGenerator()->generate();

        $this->assertStringNotContainsString('audience', $json);
        $this->assertStringNotContainsString('metadata', $json);
    }

    public function testUnknownMetadataKeyIsRejectedInsteadOfProducingAnEmptyDocument(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Unknown route metadata key(s) "audiance"');

        $this->createMetadataGenerator()->onlyWithMetadata(['audiance' => 'partner'])->generate();
    }

    public function testMetadataKeyCarriedOnlyByAnExcludedRouteIsRejected(): void
    {
        $controllerClass = $this->defineTestController();

        $generator = $this->createGeneratorForRoutes([
            ['route' => Route::get('/plain'), 'controllerClass' => $controllerClass],
            [
                'route' => Route::get('/hidden')->metadata('audience', 'internal')->excludeFromDocumentation(),
                'controllerClass' => $controllerClass
            ],
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Unknown route metadata key(s) "audience"');

        $generator->onlyWithMetadata(['audience' => 'internal'])->generate();
    }

    private function createMetadataGenerator(): OpenAPIGenerator
    {
        $controllerClass = $this->defineTestController();

        return $this->createGeneratorForRoutes([
            [
                'route' => Route::get('/partners')->metadata('audience', 'partner')->metadata('version', 2),
                'controllerClass' => $controllerClass
            ],
            [
                'route' => Route::get('/partners/beta')
                    ->tags([new TagObject('Beta')])
                    ->metadata('audience', 'partner')
                    ->metadata('beta', true),
                'controllerClass' => $controllerClass
            ],
            [
                'route' => Route::get('/partners/legacy')->metadata('audience', 'partner')->metadata('version', '1'),
                'controllerClass' => $controllerClass
            ],
            [
                'route' => Route::get('/internal')
                    ->tags([new TagObject('Beta')])
                    ->metadata('audience', 'internal')
                    ->metadata('version', 1),
                'controllerClass' => $controllerClass
            ],
            ['route' => Route::get('/plain'), 'controllerClass' => $controllerClass],
        ]);
    }

    public function testDefaultOutputIsCompactWithUnescapedSlashesAndUnicode(): void
    {
        $json = $this->createGeneratorWithUmlautDescription()->generate();

        $this->assertStringNotContainsString("\n", $json);
        $this->assertStringContainsString('"/animals":{', $json);
        $this->assertStringContainsString('Tiergröße', $json);
        $this->assertStringNotContainsString('\/', $json);
        $this->assertStringNotContainsString('\\u00f6', $json);
    }

    public function testPrettyPrintIndentsTheOutput(): void
    {
        $json = $this->createGeneratorWithUmlautDescription()->prettyPrint()->generate();

        $this->assertStringStartsWith("{\n    \"openapi\": \"3.2.0\",\n", $json);
        $this->assertStringContainsString('"/animals": {', $json);
        $this->assertStringContainsString('Tiergröße', $json);
    }

    public function testPrettyPrintFalseSwitchesBackToCompactWithTheSameJsonValue(): void
    {
        $generator = $this->createGeneratorWithUmlautDescription();

        $pretty = $generator->prettyPrint()->generate();
        $compact = $generator->prettyPrint(false)->generate();

        $this->assertStringNotContainsString("\n", $compact);
        $this->assertSame(
            json_decode($pretty, true, 512, JSON_THROW_ON_ERROR),
            json_decode($compact, true, 512, JSON_THROW_ON_ERROR)
        );
    }

    public function testGenerateUnsupportedFormat(): void
    {
        $apivalk = $this->createStub(Apivalk::class);
        $generator = new OpenAPIGenerator($apivalk);

        $this->expectException(\InvalidArgumentException::class);
        $generator->generate('yaml');
    }

    /**
     * @param array<int, array{route: Route, controllerClass: string}> $routes
     */
    private function createGeneratorForRoutes(array $routes): OpenAPIGenerator
    {
        $router = $this->createStub(AbstractRouter::class);
        $router->method('getRoutes')->willReturn($routes);

        $apivalk = $this->createStub(Apivalk::class);
        $apivalk->method('getRouter')->willReturn($router);

        return new OpenAPIGenerator($apivalk, new InfoObject('Title', '1.0.0'));
    }

    private function createGeneratorWithUmlautDescription(): OpenAPIGenerator
    {
        return $this->createGeneratorForRoutes([
            [
                'route' => Route::get('/animals')->description('Tiere mit Tiergröße'),
                'controllerClass' => $this->defineTestController()
            ],
        ]);
    }

    public function testSecuritySchemesComeFromTheApivalkConfiguration(): void
    {
        $controllerClass = $this->defineTestController();

        $router = $this->createStub(AbstractRouter::class);
        $router->method('getRoutes')->willReturn([
            ['route' => new Route('/test', HttpMethodEnum::Get), 'controllerClass' => $controllerClass]
        ]);

        $schemes = new SecuritySchemeCollection();
        $schemes->add(SecuritySchemeObject::http('bearer', 'bearer', null, 'JWT', ['dev-client']));

        $apivalk = $this->createStub(Apivalk::class);
        $apivalk->method('getRouter')->willReturn($router);
        $apivalk->method('getSecuritySchemes')->willReturn($schemes);

        $data = json_decode(new OpenAPIGenerator($apivalk, new InfoObject('Title', '1.0.0'))->generate(), true);

        $this->assertSame(
            ['type' => 'http', 'x-audience' => ['dev-client'], 'scheme' => 'bearer', 'bearerFormat' => 'JWT'],
            $data['components']['securitySchemes']['bearer']
        );
    }

    public function testWithoutRegisteredSchemesNoSecuritySchemesKeyIsEmitted(): void
    {
        $controllerClass = $this->defineTestController();

        $router = $this->createStub(AbstractRouter::class);
        $router->method('getRoutes')->willReturn([
            ['route' => new Route('/test', HttpMethodEnum::Get), 'controllerClass' => $controllerClass]
        ]);

        $apivalk = $this->createStub(Apivalk::class);
        $apivalk->method('getRouter')->willReturn($router);
        $apivalk->method('getSecuritySchemes')->willReturn(new SecuritySchemeCollection());

        $data = json_decode(new OpenAPIGenerator($apivalk, new InfoObject('Title', '1.0.0'))->generate(), true);

        $this->assertArrayNotHasKey('components', $data);
    }

    private function defineTestController(): string
    {
        return OpenApiTestController::class;
    }
}

class OpenApiTestRequest extends AbstractApivalkRequest
{
    public static function getDocumentation(): ApivalkRequestDocumentation
    {
        return new ApivalkRequestDocumentation();
    }
}

class OpenApiTestResponse extends AbstractApivalkResponse
{
    public static function getDocumentation(): ApivalkResponseDocumentation
    {
        return new ApivalkResponseDocumentation();
    }

    public static function getStatusCode(): int
    {
        return 200;
    }

    public function toArray(): array
    {
        return [];
    }
}

class OpenApiTestController extends AbstractApivalkController
{
    public static function getRoute(): Route
    {
        return new Route('/test', HttpMethodEnum::Get);
    }

    public function __invoke(OpenApiTestRequest $request): AbstractApivalkResponse
    {
        return new OpenApiTestResponse();
    }
}
