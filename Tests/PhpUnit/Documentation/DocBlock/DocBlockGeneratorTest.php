<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Documentation\DocBlock;

use apivalk\apivalk\Documentation\DocBlock\DocBlockGenerator;
use PHPUnit\Framework\TestCase;

final class DocBlockGeneratorTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/apivalk_docblock_test_' . uniqid('', true);
        mkdir($this->tempDir);
        mkdir($this->tempDir . '/Request');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    private function removeDirectory(string $path): void
    {
        if (is_dir($path)) {
            $files = array_diff(scandir($path), ['.', '..']);
            foreach ($files as $file) {
                $this->removeDirectory($path . '/' . $file);
            }
            rmdir($path);
        } else {
            unlink($path);
        }
    }

    public function testRun(): void
    {
        $uniqueRequestClassName = 'TestRequest_' . str_replace('.', '_', uniqid('', true));
        $requestFile = $this->tempDir . '/Request/' . $uniqueRequestClassName . '.php';
        $requestContent = <<<PHP
<?php

namespace TestNamespace\Request;

use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Documentation\ApivalkRequestDocumentation;

class {$uniqueRequestClassName} extends AbstractApivalkRequest
{
    public static function getDocumentation(): ApivalkRequestDocumentation
    {
        return new ApivalkRequestDocumentation();
    }
}
PHP;
        file_put_contents($requestFile, $requestContent);
        require_once $requestFile;

        $uniqueControllerClassName = 'TestController_' . str_replace('.', '_', uniqid('', true));
        $controllerFile = $this->tempDir . '/' . $uniqueControllerClassName . '.php';
        $controllerContent = <<<PHP
<?php

namespace TestNamespace;

use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Method\HttpMethodEnum;use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Response\AbstractApivalkResponse;
use apivalk\apivalk\Router\Route\Route;
use TestNamespace\Request\\{$uniqueRequestClassName};

class {$uniqueControllerClassName} extends AbstractApivalkController
{
    public static function getRoute(): Route { return new Route('', HttpMethodEnum::Get, ''); }
    public function __invoke({$uniqueRequestClassName} \$request): AbstractApivalkResponse { throw new \Exception(); }
}
PHP;
        file_put_contents($controllerFile, $controllerContent);
        require_once $controllerFile;

        $generator = new DocBlockGenerator();
        
        // We need to use output buffering because the generator echoes stuff
        ob_start();
        $generator->run($this->tempDir, 'TestNamespace');
        $output = ob_get_clean();

        $this->assertStringContainsString('✔ DocBlocks & Shapes generated', (string) $output);
        $this->assertStringContainsString($uniqueRequestClassName, (string) $output);
        $this->assertStringContainsString($uniqueControllerClassName, (string) $output);
        
        // Verify request file was updated
        $updatedContent = file_get_contents($requestFile);
        $this->assertStringContainsString('/**', (string) $updatedContent);
        $this->assertStringContainsString('@method', (string) $updatedContent);

        // Verify shape files were created
        $this->assertFileExists($this->tempDir . '/Request/Shape/' . $uniqueRequestClassName . 'PathShape.php');
        $this->assertFileExists($this->tempDir . '/Request/Shape/' . $uniqueRequestClassName . 'QueryShape.php');
        $this->assertFileExists($this->tempDir . '/Request/Shape/' . $uniqueRequestClassName . 'BodyShape.php');
        $this->assertFileExists($this->tempDir . '/Request/Shape/' . $uniqueRequestClassName . 'SortingShape.php');
    }

    public function testRunInvalidDirectory(): void
    {
        $this->expectException(\RuntimeException::class);
        $generator = new DocBlockGenerator();
        $generator->run('/invalid/path', 'Namespace');
    }

    public function testRunGeneratesResourcePropertyDocBlocks(): void
    {
        $resourceDir = $this->tempDir . '/Resource';
        mkdir($resourceDir);

        $resourceClassName = 'TestResource_' . str_replace('.', '_', uniqid('', true));
        $resourceFile = $resourceDir . '/' . $resourceClassName . '.php';
        $resourceContent = <<<PHP
<?php

namespace TestNamespace\\Resource;

use apivalk\\apivalk\\Documentation\\Property\\FloatProperty;
use apivalk\\apivalk\\Documentation\\Property\\StringProperty;
use apivalk\\apivalk\\Resource\\AbstractResource;

class {$resourceClassName} extends AbstractResource
{
    public function getName(): string { return 'thing'; }
    public function excludeFromMode(\\apivalk\\apivalk\\Resource\\ResourceModeEnum \$mode): array { return []; }

    protected function init(): void
    {
        \$this->addProperty(new StringProperty('thing_uuid', 'Identifier of the thing'));
        \$this->addProperty(new StringProperty('name', 'Name of the thing'));
        \$this->addProperty((new FloatProperty('weight'))->setIsRequired(false));
    }
}
PHP;
        file_put_contents($resourceFile, $resourceContent);
        require_once $resourceFile;

        $controllerClassName = 'TestResourceController_' . str_replace('.', '_', uniqid('', true));
        $controllerFile = $this->tempDir . '/' . $controllerClassName . '.php';
        $controllerContent = <<<PHP
<?php

namespace TestNamespace;

use apivalk\\apivalk\\Http\\Controller\\Resource\\AbstractListResourceController;
use apivalk\\apivalk\\Http\\Request\\ApivalkRequestInterface;
use apivalk\\apivalk\\Http\\Response\\AbstractApivalkResponse;
use apivalk\\apivalk\\Http\\Response\\Resource\\ResourceListResponse;
use apivalk\\apivalk\\Http\\Response\\Pagination\\PagePaginationResponse;
use apivalk\\apivalk\\Router\\Route\\Route;
use TestNamespace\\Resource\\{$resourceClassName};

class {$controllerClassName} extends AbstractListResourceController
{
    protected static function buildRoute(): Route
    {
        return Route::get('/api/v1/things');
    }

    public static function getResourceClass(): string
    {
        return {$resourceClassName}::class;
    }

    public function __invoke(ApivalkRequestInterface \$request): AbstractApivalkResponse
    {
        return new ResourceListResponse([], new PagePaginationResponse(1, 25, false, 0));
    }
}
PHP;
        file_put_contents($controllerFile, $controllerContent);
        require_once $controllerFile;

        $generator = new DocBlockGenerator();

        ob_start();
        $generator->run($this->tempDir, 'TestNamespace');
        $output = ob_get_clean();

        $this->assertStringContainsString('Resource @property docblocks generated', (string) $output);
        $this->assertStringContainsString($resourceClassName, (string) $output);

        $updatedResource = file_get_contents($resourceFile);
        $this->assertStringContainsString('@property string $thing_uuid', (string) $updatedResource);
        $this->assertStringContainsString('@property string $name', (string) $updatedResource);
        $this->assertStringContainsString('@property float|null $weight', (string) $updatedResource);
    }

    public function testRunGeneratesSimpleArrayPropertyDocBlocks(): void
    {
        $resourceDir = $this->tempDir . '/Resource';
        mkdir($resourceDir);

        $resourceClassName = 'TestArrayResource_' . str_replace('.', '_', uniqid('', true));
        $resourceFile = $resourceDir . '/' . $resourceClassName . '.php';
        $resourceContent = <<<PHP
<?php

namespace TestNamespace\\Resource;

use apivalk\\apivalk\\Documentation\\Property\\SimpleArrayItemTypeEnum;
use apivalk\\apivalk\\Documentation\\Property\\SimpleArrayProperty;
use apivalk\\apivalk\\Documentation\\Property\\StringProperty;
use apivalk\\apivalk\\Resource\\AbstractResource;

class {$resourceClassName} extends AbstractResource
{
    public function getName(): string { return 'thing'; }
    public function excludeFromMode(\\apivalk\\apivalk\\Resource\\ResourceModeEnum \$mode): array { return []; }

    protected function init(): void
    {
        \$this->addProperty(new StringProperty('thing_uuid', 'Identifier of the thing'));
        \$this->addProperty(new SimpleArrayProperty('tags', 'Free-form tags', SimpleArrayItemTypeEnum::String));
        \$this->addProperty(
            (new SimpleArrayProperty('attachment_ids', 'Attached document IDs', SimpleArrayItemTypeEnum::Int))
                ->setIsRequired(false)
        );
        \$this->addProperty(new SimpleArrayProperty('scores', 'Scores', SimpleArrayItemTypeEnum::Number));
        \$this->addProperty(new SimpleArrayProperty('flags', 'Flags', SimpleArrayItemTypeEnum::Bool));
    }
}
PHP;
        file_put_contents($resourceFile, $resourceContent);
        require_once $resourceFile;

        $controllerClassName = 'TestArrayResourceController_' . str_replace('.', '_', uniqid('', true));
        $controllerFile = $this->tempDir . '/' . $controllerClassName . '.php';
        $controllerContent = <<<PHP
<?php

namespace TestNamespace;

use apivalk\\apivalk\\Http\\Controller\\Resource\\AbstractListResourceController;
use apivalk\\apivalk\\Http\\Request\\ApivalkRequestInterface;
use apivalk\\apivalk\\Http\\Response\\AbstractApivalkResponse;
use apivalk\\apivalk\\Http\\Response\\Resource\\ResourceListResponse;
use apivalk\\apivalk\\Http\\Response\\Pagination\\PagePaginationResponse;
use apivalk\\apivalk\\Router\\Route\\Route;
use TestNamespace\\Resource\\{$resourceClassName};

class {$controllerClassName} extends AbstractListResourceController
{
    protected static function buildRoute(): Route
    {
        return Route::get('/api/v1/things');
    }

    public static function getResourceClass(): string
    {
        return {$resourceClassName}::class;
    }

    public function __invoke(ApivalkRequestInterface \$request): AbstractApivalkResponse
    {
        return new ResourceListResponse([], new PagePaginationResponse(1, 25, false, 0));
    }
}
PHP;
        file_put_contents($controllerFile, $controllerContent);
        require_once $controllerFile;

        $generator = new DocBlockGenerator();

        ob_start();
        $generator->run($this->tempDir, 'TestNamespace');
        ob_get_clean();

        $updatedResource = file_get_contents($resourceFile);
        $this->assertStringContainsString('@property string[] $tags Free-form tags', (string) $updatedResource);
        $this->assertStringContainsString('@property int[]|null $attachment_ids Attached document IDs', (string) $updatedResource);
        $this->assertStringContainsString('@property float[] $scores Scores', (string) $updatedResource);
        $this->assertStringContainsString('@property bool[] $flags Flags', (string) $updatedResource);
    }

    public function testRunOnlyProcessesEachResourceClassOnce(): void
    {
        $resourceDir = $this->tempDir . '/Resource';
        mkdir($resourceDir);

        $resourceClassName = 'SharedResource_' . str_replace('.', '_', uniqid('', true));
        $resourceFile = $resourceDir . '/' . $resourceClassName . '.php';
        $resourceContent = <<<PHP
<?php

namespace TestNamespace\\Resource;

use apivalk\\apivalk\\Documentation\\Property\\StringProperty;
use apivalk\\apivalk\\Resource\\AbstractResource;

class {$resourceClassName} extends AbstractResource
{
    public function getName(): string { return 'shared'; }
    public function excludeFromMode(\\apivalk\\apivalk\\Resource\\ResourceModeEnum \$mode): array { return []; }

    protected function init(): void
    {
        \$this->addProperty(new StringProperty('shared_uuid'));
        \$this->addProperty(new StringProperty('name'));
    }
}
PHP;
        file_put_contents($resourceFile, $resourceContent);
        require_once $resourceFile;

        $listClassName = 'SharedListController_' . str_replace('.', '_', uniqid('', true));
        $viewClassName = 'SharedViewController_' . str_replace('.', '_', uniqid('', true));

        $listFile = $this->tempDir . '/' . $listClassName . '.php';
        $viewFile = $this->tempDir . '/' . $viewClassName . '.php';

        $listContent = <<<PHP
<?php

namespace TestNamespace;

use apivalk\\apivalk\\Http\\Controller\\Resource\\AbstractListResourceController;
use apivalk\\apivalk\\Http\\Request\\ApivalkRequestInterface;
use apivalk\\apivalk\\Http\\Response\\AbstractApivalkResponse;
use apivalk\\apivalk\\Http\\Response\\Resource\\ResourceListResponse;
use apivalk\\apivalk\\Http\\Response\\Pagination\\PagePaginationResponse;
use apivalk\\apivalk\\Router\\Route\\Route;
use TestNamespace\\Resource\\{$resourceClassName};

class {$listClassName} extends AbstractListResourceController
{
    protected static function buildRoute(): Route { return Route::get('/api/v1/shareds'); }
    public static function getResourceClass(): string { return {$resourceClassName}::class; }
    public function __invoke(ApivalkRequestInterface \$request): AbstractApivalkResponse
    {
        return new ResourceListResponse([], new PagePaginationResponse(1, 25, false, 0));
    }
}
PHP;

        $viewContent = <<<PHP
<?php

namespace TestNamespace;

use apivalk\\apivalk\\Http\\Controller\\Resource\\AbstractViewResourceController;
use apivalk\\apivalk\\Http\\Request\\ApivalkRequestInterface;
use apivalk\\apivalk\\Http\\Response\\AbstractApivalkResponse;
use apivalk\\apivalk\\Http\\Response\\Resource\\ResourceViewResponse;
use apivalk\\apivalk\\Router\\Route\\Route;
use apivalk\\apivalk\\Documentation\\Property\\StringProperty;
use TestNamespace\\Resource\\{$resourceClassName};

class {$viewClassName} extends AbstractViewResourceController
{
    protected static function buildRoute(): Route {
        return Route::get('/api/v1/shareds/{shared_uuid}')
            ->pathProperty(new StringProperty('shared_uuid', 'Shared UUID'));
    }
    public static function getResourceClass(): string { return {$resourceClassName}::class; }
    public function __invoke(ApivalkRequestInterface \$request): AbstractApivalkResponse
    {
        return new ResourceViewResponse(new {$resourceClassName}());
    }
}
PHP;

        file_put_contents($listFile, $listContent);
        file_put_contents($viewFile, $viewContent);
        require_once $listFile;
        require_once $viewFile;

        $generator = new DocBlockGenerator();

        ob_start();
        $generator->run($this->tempDir, 'TestNamespace');
        $output = ob_get_clean();

        // Match line-by-line so "generated for X (from Y)" is counted once per resource class
        $resourceLines = preg_grep('/Resource @property docblocks generated for /', explode("\n", $output));

        $this->assertCount(
            1,
            $resourceLines,
            'Resource shared by multiple controllers must only be processed once.'
        );
    }

    public function testResourceRequestStubIsWrittenNextToTheControllers(): void
    {
        $suffix = str_replace('.', '_', uniqid('', true));
        mkdir($this->tempDir . '/Animal');
        $this->writeListResourceController('Animal', $suffix, 'ApivalkRequestInterface');

        ob_start();
        new DocBlockGenerator()->run($this->tempDir, 'TestNamespace');
        ob_end_clean();

        $stub = $this->tempDir . '/Animal/Request/Animal' . $suffix . 'ListRequest.php';
        $this->assertFileExists($stub);
        $this->assertStringContainsString('namespace TestNamespace\\Animal\\Request;', (string)file_get_contents($stub));
        $this->assertStringEndsWith("}\n", (string)file_get_contents($stub));
        $this->assertStringContainsString("use apivalk\\apivalk\\Http\\Request\\Resource\\ResourceRequest;\n", (string)file_get_contents($stub));
        $this->assertStringContainsString(' extends ResourceRequest', (string)file_get_contents($stub));
        $this->assertFileExists($this->tempDir . '/Animal/Request/Shape/Animal' . $suffix . 'ListSortingShape.php');
        $this->assertSame(['.', '..'], scandir($this->tempDir . '/Request'), 'Nothing may land above the controller folder.');
    }

    public function testRequestClassTheControllerAlreadyUsesIsUpdatedWhereItIs(): void
    {
        $suffix = str_replace('.', '_', uniqid('', true));
        mkdir($this->tempDir . '/Animal');
        mkdir($this->tempDir . '/Legacy');
        $requestFile = $this->tempDir . '/Legacy/OwnListRequest' . $suffix . '.php';
        file_put_contents($requestFile, <<<PHP
<?php

namespace TestNamespace\\Legacy;

class OwnListRequest{$suffix} extends \\apivalk\\apivalk\\Http\\Request\\Resource\\ResourceRequest
{
}
PHP);
        require_once $requestFile;
        $this->writeListResourceController('Animal', $suffix, '\\TestNamespace\\Legacy\\OwnListRequest' . $suffix);

        ob_start();
        new DocBlockGenerator()->run($this->tempDir, 'TestNamespace');
        ob_end_clean();

        $this->assertStringContainsString('sorting()', (string)file_get_contents($requestFile));
        $this->assertDirectoryDoesNotExist($this->tempDir . '/Animal/Request');
    }

    public function testOnlyTheClassDocblockOfAFinalRequestIsReplaced(): void
    {
        $suffix = str_replace('.', '_', uniqid('', true));
        $requestClass = 'ReadonlyRequest_' . $suffix;
        $requestFile = $this->tempDir . '/Request/' . $requestClass . '.php';
        file_put_contents($requestFile, <<<PHP
<?php

/**
 * File header that must survive.
 */

declare(strict_types=1);

namespace TestNamespace\\Request;

use apivalk\\apivalk\\Documentation\\ApivalkRequestDocumentation;
use apivalk\\apivalk\\Http\\Request\\AbstractApivalkRequest;

/**
 * Old class docblock.
 */
#[\\AllowDynamicProperties]
final class {$requestClass} extends AbstractApivalkRequest
{
    public static function getDocumentation(): ApivalkRequestDocumentation
    {
        return new ApivalkRequestDocumentation();
    }
}
PHP);
        $this->writeControllerFor($requestClass, $suffix);

        ob_start();
        new DocBlockGenerator()->run($this->tempDir, 'TestNamespace');
        ob_end_clean();

        $rewritten = (string)file_get_contents($requestFile);
        $this->assertStringContainsString('File header that must survive.', $rewritten);
        $this->assertStringNotContainsString('Old class docblock.', $rewritten);
        // the new docblock sits directly above the attribute, which stays directly above the class
        $this->assertStringContainsString(" */\n#[\\AllowDynamicProperties]\nfinal class {$requestClass}", $rewritten);
        $this->assertStringContainsString('@method', $rewritten);
    }

    public function testAControllerThatCannotBeProcessedFailsTheRunAfterTheOthers(): void
    {
        $suffix = str_replace('.', '_', uniqid('', true));
        $controllerClass = 'BrokenController_' . $suffix;
        $controllerFile = $this->tempDir . '/' . $controllerClass . '.php';
        file_put_contents($controllerFile, <<<PHP
<?php

namespace TestNamespace;

use apivalk\\apivalk\\Http\\Controller\\AbstractApivalkController;
use apivalk\\apivalk\\Http\\Method\\HttpMethodEnum;
use apivalk\\apivalk\\Http\\Response\\AbstractApivalkResponse;
use apivalk\\apivalk\\Router\\Route\\Route;

class {$controllerClass} extends AbstractApivalkController
{
    public static function getRoute(): Route { return new Route('', HttpMethodEnum::Get, ''); }
    public function __invoke(\\stdClass \$request): AbstractApivalkResponse { throw new \\Exception(); }
}
PHP);
        require_once $controllerFile;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/could not be generated:\\n.*' . $controllerClass . '/');

        ob_start();
        try {
            new DocBlockGenerator()->run($this->tempDir, 'TestNamespace');
        } finally {
            ob_end_clean();
        }
    }

    public function testAnAbstractControllerIsSkipped(): void
    {
        $controllerClass = 'AbstractBaseController_' . str_replace('.', '_', uniqid('', true));
        $controllerFile = $this->tempDir . '/' . $controllerClass . '.php';
        file_put_contents($controllerFile, <<<PHP
<?php

namespace TestNamespace;

use apivalk\\apivalk\\Http\\Controller\\AbstractApivalkController;

abstract class {$controllerClass} extends AbstractApivalkController
{
}
PHP);
        require_once $controllerFile;

        ob_start();
        new DocBlockGenerator()->run($this->tempDir, 'TestNamespace');
        $output = (string)ob_get_clean();

        $this->assertStringNotContainsString($controllerClass, $output);
    }

    private function writeControllerFor(string $requestClass, string $suffix): void
    {
        require_once $this->tempDir . '/Request/' . $requestClass . '.php';

        $controllerClass = 'Controller_' . $suffix;
        $controllerFile = $this->tempDir . '/' . $controllerClass . '.php';
        file_put_contents($controllerFile, <<<PHP
<?php

namespace TestNamespace;

use apivalk\\apivalk\\Http\\Controller\\AbstractApivalkController;
use apivalk\\apivalk\\Http\\Method\\HttpMethodEnum;
use apivalk\\apivalk\\Http\\Response\\AbstractApivalkResponse;
use apivalk\\apivalk\\Router\\Route\\Route;
use TestNamespace\\Request\\{$requestClass};

class {$controllerClass} extends AbstractApivalkController
{
    public static function getRoute(): Route { return new Route('', HttpMethodEnum::Get, ''); }
    public function __invoke({$requestClass} \$request): AbstractApivalkResponse { throw new \\Exception(); }
}
PHP);
        require_once $controllerFile;
    }

    private function writeListResourceController(string $folder, string $suffix, string $requestType): void
    {
        $namespace = 'TestNamespace\\' . $folder;
        $resourceClass = $folder . 'Resource' . $suffix;
        $controllerClass = 'List' . $folder . 'Controller' . $suffix;
        $name = strtolower($folder) . $suffix;

        $resourceFile = $this->tempDir . '/' . $folder . '/' . $resourceClass . '.php';
        file_put_contents($resourceFile, <<<PHP
<?php

namespace {$namespace};

use apivalk\\apivalk\\Documentation\\Property\\StringProperty;
use apivalk\\apivalk\\Resource\\AbstractResource;
use apivalk\\apivalk\\Router\\Route\\Sort\\Sort;

class {$resourceClass} extends AbstractResource
{
    public function getName(): string { return '{$name}'; }
    public function excludeFromMode(\\apivalk\\apivalk\\Resource\\ResourceModeEnum \$mode): array { return []; }
    public function availableSortings(): array { return [Sort::asc('name')]; }

    protected function init(): void
    {
        \$this->addProperty(new StringProperty('{$name}_uuid', 'Identifier'));
        \$this->addProperty(new StringProperty('name', 'Name'));
    }
}
PHP);
        require_once $resourceFile;

        $controllerFile = $this->tempDir . '/' . $folder . '/' . $controllerClass . '.php';
        file_put_contents($controllerFile, <<<PHP
<?php

namespace {$namespace};

use apivalk\\apivalk\\Http\\Controller\\Resource\\AbstractListResourceController;
use apivalk\\apivalk\\Http\\Request\\ApivalkRequestInterface;
use apivalk\\apivalk\\Http\\Response\\AbstractApivalkResponse;
use apivalk\\apivalk\\Http\\Response\\Pagination\\PagePaginationResponse;
use apivalk\\apivalk\\Http\\Response\\Resource\\ResourceListResponse;
use apivalk\\apivalk\\Router\\Route\\Route;

class {$controllerClass} extends AbstractListResourceController
{
    protected static function buildRoute(): Route
    {
        return Route::get('/api/v1/{$name}');
    }

    public static function getResourceClass(): string
    {
        return {$resourceClass}::class;
    }

    public function __invoke({$requestType} \$request): AbstractApivalkResponse
    {
        return new ResourceListResponse([], new PagePaginationResponse(1, 25, false, 0));
    }
}
PHP);
        require_once $controllerFile;
    }
}
