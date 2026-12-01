<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Rector\HttpMethodClassesToEnumRector;

use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class HttpMethodClassesToEnumRectorTest extends AbstractRectorTestCase
{
    #[DataProvider('provideFixtures')]
    public function test(string $fixtureFilePath): void
    {
        $this->doTestFile($fixtureFilePath);
    }

    public static function provideFixtures(): \Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__ . '/Fixture');
    }

    #[\Override]
    public function provideConfigFilePath(): string
    {
        return __DIR__ . '/config/configured_rule.php';
    }
}
