<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Rector\Apivalk4Config;

use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

/** The migration config apivalk ships for consumers, run as a whole. */
final class Apivalk4ConfigTest extends AbstractRectorTestCase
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
        return \dirname(__DIR__, 4) . '/Rector/apivalk-4.php';
    }
}
