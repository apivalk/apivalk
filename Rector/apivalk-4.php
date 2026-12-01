<?php

declare(strict_types=1);

/*
 * Migrates consumer code from Apivalk 3 to 4. Run it once against your own sources:
 *
 *   vendor/bin/rector process --config vendor/apivalk/apivalk/Rector/apivalk-4.php src
 *
 * It renames the constant groups that became enums, fixes the signatures PHP refuses to load
 * otherwise, moves the HTTP method classes to HttpMethodEnum and drops the renderer argument of
 * ApivalkConfiguration. What it cannot rewrite is listed in the upgrade guide.
 *
 * Two constant groups are left alone on purpose, because their values are compared with strings:
 * ValidatorResult::* with getErrorKey(), Operator::* with the wire-keyed conditions() of a filter.
 * Turning them into enum cases would make those comparisons silently false or throw on an array key.
 * Left as they are, PHP reports each use as an undefined class or constant.
 */

use apivalk\apivalk\Rector\Rule\HttpMethodClassesToEnumRector;
use apivalk\apivalk\Rector\Rule\RemoveConfigurationRendererArgumentRector;
use PHPStan\Type\ObjectType;
use Rector\Config\RectorConfig;
use Rector\Renaming\Rector\ClassConstFetch\RenameClassConstFetchRector;
use Rector\Renaming\Rector\Name\RenameClassRector;
use Rector\Renaming\ValueObject\RenameClassAndConstFetch;
use Rector\Renaming\ValueObject\RenameClassConstFetch;
use Rector\TypeDeclaration\Rector\ClassMethod\AddParamTypeDeclarationRector;
use Rector\TypeDeclaration\ValueObject\AddParamTypeDeclaration;

$resourceMode = 'apivalk\\apivalk\\Resource\\ResourceModeEnum';

/**
 * Old class => [new enum, [old constant => new case]].
 *
 * @var array<string, array{0: string, 1: array<string, string>}> $constantsToCases
 */
$constantsToCases = [
    'apivalk\\apivalk\\Resource\\AbstractResource' => [$resourceMode, [
        'MODE_LIST' => 'List', 'MODE_VIEW' => 'View', 'MODE_CREATE' => 'Create',
        'MODE_UPDATE' => 'Update', 'MODE_DELETE' => 'Delete',
    ]],
    'apivalk\\apivalk\\Documentation\\Property\\AbstractPropertyCollection' => [$resourceMode, [
        'MODE_LIST' => 'List', 'MODE_VIEW' => 'View', 'MODE_CREATE' => 'Create',
        'MODE_UPDATE' => 'Update', 'MODE_DELETE' => 'Delete',
    ]],
    'apivalk\\apivalk\\Router\\Route\\Pagination\\Pagination' => ['apivalk\\apivalk\\Router\\Route\\Pagination\\PaginationTypeEnum', [
        'TYPE_CURSOR' => 'Cursor', 'TYPE_OFFSET' => 'Offset', 'TYPE_PAGE' => 'Page',
    ]],
    'apivalk\\apivalk\\Documentation\\OpenAPI\\Object\\SecuritySchemeObject' => ['apivalk\\apivalk\\Documentation\\OpenAPI\\Object\\SecuritySchemeTypeEnum', [
        'TYPE_HTTP' => 'Http', 'TYPE_API_KEY' => 'ApiKey', 'TYPE_OAUTH2' => 'OAuth2',
        'TYPE_OPEN_ID_CONNECT' => 'OpenIdConnect', 'TYPE_MUTUAL_TLS' => 'MutualTls',
    ]],
    'apivalk\\apivalk\\Documentation\\Property\\IntegerProperty' => ['apivalk\\apivalk\\Documentation\\Property\\IntegerFormatEnum', [
        'FORMAT_INT32' => 'Int32', 'FORMAT_INT64' => 'Int64',
    ]],
    'apivalk\\apivalk\\Documentation\\Property\\FloatProperty' => ['apivalk\\apivalk\\Documentation\\Property\\FloatFormatEnum', [
        'FORMAT_FLOAT' => 'Float', 'FORMAT_DOUBLE' => 'Double',
    ]],
    'apivalk\\apivalk\\Documentation\\Property\\SimpleArrayProperty' => ['apivalk\\apivalk\\Documentation\\Property\\SimpleArrayItemTypeEnum', [
        'TYPE_INT' => 'Int', 'TYPE_STRING' => 'String', 'TYPE_NUMBER' => 'Number', 'TYPE_BOOL' => 'Bool',
    ]],
];

$constantRenames = [];
foreach ($constantsToCases as $oldClass => [$newClass, $cases]) {
    foreach ($cases as $oldConstant => $case) {
        $constantRenames[] = new RenameClassAndConstFetch($oldClass, $oldConstant, $newClass, $case);
        // Covers a fetch that a class rename already pointed at the enum.
        $constantRenames[] = new RenameClassConstFetch($newClass, $oldConstant, $case);
    }
}

return RectorConfig::configure()
    ->withImportNames(importShortClasses: false, removeUnusedImports: true)
    ->withRules([HttpMethodClassesToEnumRector::class, RemoveConfigurationRendererArgumentRector::class])
    ->withConfiguredRule(RenameClassConstFetchRector::class, $constantRenames)
    ->withConfiguredRule(RenameClassRector::class, [
        'apivalk\\apivalk\\Http\\Method\\MethodInterface' => 'apivalk\\apivalk\\Http\\Method\\HttpMethodEnum',
    ])
    ->withConfiguredRule(AddParamTypeDeclarationRector::class, [
        new AddParamTypeDeclaration('apivalk\\apivalk\\Resource\\AbstractResource', 'excludeFromMode', 0, new ObjectType($resourceMode)),
        new AddParamTypeDeclaration('apivalk\\apivalk\\Documentation\\Property\\AbstractPropertyCollection', '__construct', 0, new ObjectType($resourceMode)),
        new AddParamTypeDeclaration('apivalk\\apivalk\\Resource\\AbstractResource', 'toArray', 0, new ObjectType($resourceMode)),
    ]);
