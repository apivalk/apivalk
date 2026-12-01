<?php

declare(strict_types=1);

namespace apivalk\apivalk\Tests\PhpUnit\Cache;

/**
 * Runs cache operations in several real PHP processes at once, the way FPM workers share a cache directory.
 */
trait ConcurrentCacheProcessesTrait
{
    /**
     * @param class-string $cacheClass
     * @param string       $body       PHP code run in each process with $cache and $process (0-based) in scope
     */
    private function runInParallelProcesses(string $cacheClass, string $cacheDir, string $body, int $processes): void
    {
        $code = \sprintf(
            'require %s; $cache = new %s(%s); $process = (int)$argv[1]; %s',
            var_export(\dirname(__DIR__, 3) . '/vendor/autoload.php', true),
            '\\' . $cacheClass,
            var_export($cacheDir, true),
            $body
        );

        $running = [];
        for ($process = 0; $process < $processes; $process++) {
            $pipes = [];
            $handle = proc_open(
                [PHP_BINARY, '-r', $code, '--', (string)$process],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes
            );
            $this->assertIsResource($handle);
            $running[] = [$handle, $pipes];
        }

        foreach ($running as [$handle, $pipes]) {
            $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);

            $this->assertSame(0, proc_close($handle), $output);
            $this->assertSame('', $output);
        }
    }
}
