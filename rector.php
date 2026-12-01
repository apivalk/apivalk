<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\ClassMethod\OptionalParametersAfterRequiredRector;
use Rector\CodingStyle\Rector\ClassLike\NewlineBetweenClassLikeStmtsRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedConstructorParamRector;
use Rector\TypeDeclaration\Rector\Property\TypedPropertyFromAssignsRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\WithCallbackIdenticalToStandaloneAssertsRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/Apivalk.php',
        __DIR__ . '/ApivalkConfiguration.php',
        __DIR__ . '/ApivalkExceptionHandler.php',
        __DIR__ . '/Cache',
        __DIR__ . '/Documentation',
        __DIR__ . '/Http',
        __DIR__ . '/Middleware',
        __DIR__ . '/Rector',
        __DIR__ . '/Resource',
        __DIR__ . '/Router',
        __DIR__ . '/Security',
        __DIR__ . '/Tests',
        __DIR__ . '/Util',
    ])
    ->withImportNames(true, false, false, false)
    ->withPhpSets()
    ->withComposerBased(phpunit: true)
    ->withAttributesSets(phpunit: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        privatization: true,
        phpunitCodeQuality: true,
        phpunitMockToStub: true,
    )
    ->withSkip([
        // turns callback constraints into void closures with asserts, which PHPUnit 12.5's
        // Callback::matches() rejects at runtime because it must return bool
        WithCallbackIdenticalToStandaloneAssertsRector::class,

        // reordering constructor arguments would break every caller of a published API
        OptionalParametersAfterRequiredRector::class,

        // constructors are public API; an unused parameter is still part of the contract
        // subclasses and named-argument callers rely on
        RemoveUnusedConstructorParamRector::class,

        // a blank line between every constant and property doubles grouped blocks such as the
        // HTTP status constants without making them easier to read
        NewlineBetweenClassLikeStmtsRector::class,

        // this fixture writes one response as a fully qualified name on purpose, to prove
        // ControllerResponseScanner resolves that form; importing it would drop the coverage
        __DIR__ . '/Tests/PhpUnit/Documentation/Response/Stub/ImportStyleController.php',
    ])
    // TypedPropertyFromStrictConstructorRector and RemoveUselessVarTagRector come with the prepared sets
    ->withRules([
        TypedPropertyFromAssignsRector::class,
    ]);
