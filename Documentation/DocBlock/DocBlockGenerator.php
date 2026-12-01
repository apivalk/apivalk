<?php

declare(strict_types=1);

namespace apivalk\apivalk\Documentation\DocBlock;

use apivalk\apivalk\Documentation\Request\RequestDocumentationFactory;
use apivalk\apivalk\Http\Controller\AbstractApivalkController;
use apivalk\apivalk\Http\Controller\Resource\AbstractResourceController;
use apivalk\apivalk\Http\Request\AbstractApivalkRequest;
use apivalk\apivalk\Http\Request\ApivalkRequestInterface;
use apivalk\apivalk\Http\Request\RequestClassResolver;
use apivalk\apivalk\Http\Request\Resource\ResourceRequest;
use apivalk\apivalk\Resource\AbstractResource;
use apivalk\apivalk\Util\ClassLocator;

class DocBlockGenerator
{
    public function run(string $apiDirectory, string $namespace): void
    {
        if (!is_dir($apiDirectory)) {
            throw new \RuntimeException(\sprintf('Invalid API directory: %s', $apiDirectory));
        }

        $classLocator = new ClassLocator($apiDirectory, $namespace);
        $generator = new DocBlockRequestGenerator();
        $resourceGenerator = new DocBlockResourceGenerator();
        $resourceRequestGenerator = new DocBlockResourceRequestGenerator();
        $processedResources = [];
        $failures = [];

        foreach ($classLocator->find() as $class) {
            $className = $class['className'];

            if (!is_subclass_of($className, AbstractApivalkController::class)) {
                continue;
            }

            if (new \ReflectionClass($className)->isAbstract()) {
                continue;
            }

            try {
                /** @var class-string<AbstractApivalkController> $className */

                if (is_subclass_of($className, AbstractResourceController::class)) {
                    /** @var class-string<AbstractResourceController<AbstractResource>> $className */
                    $this->processResourceController($className, $processedResources, $resourceGenerator, $resourceRequestGenerator);
                    continue;
                }

                $this->processRegularController($className, $generator);
            } catch (\Throwable $e) {
                echo "⚠ Error in controller {$className}: {$e->getMessage()}\n";
                $failures[] = \sprintf('%s: %s', $className, $e->getMessage());
            }
        }

        // The other controllers were still processed; a CI step running this must still fail.
        if ($failures !== []) {
            throw new \RuntimeException(\sprintf(
                "Docblocks of %d controller(s) could not be generated:\n%s",
                \count($failures),
                implode("\n", $failures)
            ));
        }
    }

    /**
     * @param class-string<AbstractResourceController<AbstractResource>> $className
     * @param array<string, bool>                                        $processedResources
     */
    private function processResourceController(
        string $className,
        array &$processedResources,
        DocBlockResourceGenerator $resourceGenerator,
        DocBlockResourceRequestGenerator $resourceRequestGenerator
    ): void {
        $resourceClass = $className::getResourceClass();

        if (!isset($processedResources[$resourceClass])) {
            $processedResources[$resourceClass] = true;

            /** @var AbstractResource $resource */
            $resource = new $resourceClass();
            $docBlockResource = $resourceGenerator->generate($resource);

            $resourceReflection = new \ReflectionClass($resourceClass);
            $resourceFilePath = $resourceReflection->getFileName();

            if ($resourceFilePath) {
                $this->rewriteResourceFileWithDocblocks($resourceFilePath, $docBlockResource);
                echo "✔ Resource @property docblocks generated for {$resourceClass}\n";
            }
        }

        $controllerReflection = new \ReflectionClass($className);
        $controllerFilePath = $controllerReflection->getFileName();

        if (!$controllerFilePath) {
            return;
        }

        $route = $className::getRoute();
        $docBlockResourceRequest = $resourceRequestGenerator->generate($className, $route);

        $requestClass = RequestClassResolver::resolve($className);

        if (is_subclass_of($requestClass, $docBlockResourceRequest->getBaseRequestClass())) {
            // The controller already names its own request class, so that class is updated where it lives.
            $requestReflection = new \ReflectionClass($requestClass);
            $requestFilePath = $requestReflection->getFileName()
                ?: throw new \LogicException(\sprintf('No file found for request class "%s"', $requestClass));
            $requestNamespace = $requestReflection->getNamespaceName();
            $requestClassName = $requestReflection->getShortName();
        } else {
            $resource = $className::getEmptyResource();
            $mode = RequestDocumentationFactory::getModeFromController($className);
            $requestClassName = \ucfirst($resource->getName()) . \ucfirst($mode->value) . 'Request';
            $requestNamespace = $controllerReflection->getNamespaceName() . '\\Request';
            $requestFilePath = \dirname($controllerFilePath) . '/Request/' . $requestClassName . '.php';
        }

        $this->rewriteResourceRequestFileWithDocblocks(
            $requestFilePath,
            $requestNamespace,
            $requestClassName,
            $docBlockResourceRequest
        );

        echo "✔ Resource request shapes generated for {$requestClassName} (from {$className})\n";
    }

    /**
     * @param class-string<AbstractApivalkController> $className
     */
    private function processRegularController(string $className, DocBlockRequestGenerator $generator): void
    {
        $requestClass = RequestClassResolver::resolve($className);
        $route = $className::getRoute();

        if (!is_subclass_of($requestClass, ApivalkRequestInterface::class)) {
            return;
        }

        $reflection = new \ReflectionClass($requestClass);
        $filePath = $reflection->getFileName();

        if (!$filePath) {
            return;
        }

        /** @var AbstractApivalkRequest $request */
        $request = new $requestClass();

        if ($request instanceof ResourceRequest) {
            return;
        }

        $docBlockRequest = $generator->generate($request, $route);

        $this->rewriteRequestFileWithDocblocks($filePath, $docBlockRequest);

        echo "✔ DocBlocks & Shapes generated for {$requestClass} (from {$className})\n";
    }

    private function rewriteResourceFileWithDocblocks(
        string $filePath,
        DocBlockResource $docBlockResource
    ): void {
        $this->rewriteClassDocblock($filePath, $docBlockResource->getResourceDocBlock());
    }

    private function rewriteRequestFileWithDocblocks(
        string $filePath,
        DocBlockRequest $docBlockRequest
    ): void {
        $content = file_get_contents($filePath);
        if (!$content) {
            throw new \RuntimeException("Unable to read file: $filePath");
        }

        if (!preg_match('/^namespace\s+([^;]+);/m', $content, $namespaceMatch)) {
            throw new \RuntimeException("Unable to detect namespace in $filePath");
        }

        $shapeNamespace = $docBlockRequest->getShapeNamespace(trim($namespaceMatch[1]));

        $this->rewriteClassDocblock($filePath, $docBlockRequest->getRequestDocBlockOnly($shapeNamespace));

        $shapeDir = dirname($filePath) . '/Shape';
        if (!is_dir($shapeDir) && !mkdir($shapeDir) && !is_dir($shapeDir)) {
            throw new \RuntimeException(\sprintf('Directory "%s" was not created', $shapeDir));
        }

        $filenames = $docBlockRequest->getShapeFilenames(dirname($filePath));

        $shapes = [
            'path'      => [$docBlockRequest->getPathShape(), $shapeNamespace],
            'query'     => [$docBlockRequest->getQueryShape(), $shapeNamespace],
            'body'      => [$docBlockRequest->getBodyShape(), $shapeNamespace],
            'sorting'   => [$docBlockRequest->getSortingShape(), $shapeNamespace],
            'filtering' => [$docBlockRequest->getFilteringShape(), $shapeNamespace],
        ];

        $fileShape = $docBlockRequest->getFileShape();
        if ($fileShape instanceof DocBlockShape && $docBlockRequest->hasFileShape()) {
            $shapes['file'] = [$fileShape, $shapeNamespace];
        }

        foreach ($docBlockRequest->getFilterFieldShapes() as $fieldShape) {
            $shapes[$fieldShape->getClassName()] = [$fieldShape, $shapeNamespace];
        }

        foreach ($shapes as $key => [$shape, $ns]) {
            if (file_put_contents($filenames[$key], $shape->toString($ns)) === false) {
                throw new \RuntimeException(\sprintf('Failed to write %s shape file', $key));
            }
        }
    }

    private function rewriteResourceRequestFileWithDocblocks(
        string $filePath,
        string $requestNamespace,
        string $requestClassName,
        DocBlockResourceRequest $docBlockResourceRequest
    ): void {
        $requestDir = dirname($filePath);

        if (!is_dir($requestDir) && !mkdir($requestDir, 0755, true) && !is_dir($requestDir)) {
            throw new \RuntimeException(\sprintf('Directory "%s" was not created', $requestDir));
        }

        $shapeNamespace = $docBlockResourceRequest->getShapeNamespace($requestNamespace);
        $docBlock = $docBlockResourceRequest->getDocBlockOnly($shapeNamespace);

        if (!file_exists($filePath)) {
            $baseClass = $docBlockResourceRequest->getBaseRequestClass();
            $baseClassShortName = new \ReflectionClass($baseClass)->getShortName();

            $stub = <<<PHP
<?php

declare(strict_types=1);

namespace {$requestNamespace};

use {$baseClass};

{$docBlock}
class {$requestClassName} extends {$baseClassShortName}
{
}

PHP;

            if (file_put_contents($filePath, $stub) === false) {
                throw new \RuntimeException(\sprintf('Failed to write file: %s', $filePath));
            }
        } else {
            $this->rewriteClassDocblock($filePath, $docBlock);
        }

        $shapeDir = $requestDir . '/Shape';
        if (!is_dir($shapeDir) && !mkdir($shapeDir) && !is_dir($shapeDir)) {
            throw new \RuntimeException(\sprintf('Directory "%s" was not created', $shapeDir));
        }

        $filenames = $docBlockResourceRequest->getShapeFilenames($requestDir);

        if (file_put_contents($filenames['sorting'], $docBlockResourceRequest->getSortingShape()->toString($shapeNamespace)) === false) {
            throw new \RuntimeException('Failed to write sorting shape file');
        }

        if (file_put_contents($filenames['filtering'], $docBlockResourceRequest->getFilteringShape()->toString($shapeNamespace)) === false) {
            throw new \RuntimeException('Failed to write filtering shape file');
        }

        if (file_put_contents($filenames['path'], $docBlockResourceRequest->getPathShape()->toString($shapeNamespace)) === false) {
            throw new \RuntimeException('Failed to write path shape file');
        }

        foreach ($docBlockResourceRequest->getFilterFieldShapes() as $fieldShape) {
            $fieldFile = $filenames[$fieldShape->getClassName()];

            if (file_put_contents($fieldFile, $fieldShape->toString($shapeNamespace)) === false) {
                throw new \RuntimeException(\sprintf('Could not write shape file "%s"', $fieldFile));
            }
        }
    }

    /**
     * Replaces the docblock directly above the class declaration and nothing else: a file-level docblock or one
     * on a use statement stays, and attributes between the docblock and the class keep their place.
     */
    private function rewriteClassDocblock(string $filePath, string $newDocBlock): void
    {
        $content = file_get_contents($filePath);
        if (!$content) {
            throw new \RuntimeException("Unable to read file: $filePath");
        }

        $classPattern = '/^[ \t]*(?:(?:abstract|final|readonly)\s+)*class\s+([A-Za-z0-9_]+)/m';
        if (!preg_match($classPattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
            throw new \RuntimeException("Could not find class declaration in $filePath");
        }

        $classOffset = (int)$matches[0][1];
        $head = rtrim(substr($content, 0, $classOffset));

        $attributes = '';
        if (preg_match('/(?:\n[ \t]*#\[[^\n]*\])+$/', $head, $attributeMatch) === 1) {
            $attributes = $attributeMatch[0];
            $head = substr($head, 0, -\strlen($attributes));
        }

        $head = preg_replace('/\/\*\*(?:[^*]|\*(?!\/))*\*\/$/s', '', rtrim($head))
            ?? throw new \RuntimeException(\sprintf('Failed to strip the class docblock of %s', $filePath));

        $rewritten = rtrim($head) . "\n\n" . $newDocBlock . $attributes . "\n" . ltrim(substr($content, $classOffset));
        if (file_put_contents($filePath, $rewritten) === false) {
            throw new \RuntimeException(\sprintf('Failed to write file: %s', $filePath));
        }
    }
}
