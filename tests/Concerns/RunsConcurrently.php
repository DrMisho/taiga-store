<?php

namespace Tests\Concerns;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Laravel\SerializableClosure\SerializableClosure;
use Symfony\Component\Process\Process;

/**
 * Runs the same piece of code in several real operating-system processes at
 * the same instant, each with its own database connection, the way separate
 * PHP-FPM workers would. This is what lets the race-condition tests prove
 * that locks and unique indexes hold, instead of calling a service twice in
 * a row.
 *
 * Each worker is a fresh `php tests/Support/concurrent-worker.php` process
 * with a hard timeout. Nothing is forked from the PHPUnit process itself.
 */
trait RunsConcurrently
{
    /** Seconds a worker may take before it is stopped. */
    private const WORKER_TIMEOUT = 60;

    /** Head start that lets every worker boot before they all begin. */
    private const WORKER_BOOT_SECONDS = 1.5;

    /**
     * @param  Closure(int): mixed  $task  A static closure; it receives the worker number and returns something serializable.
     * @return list<array{ok: bool, value: mixed}> One entry per worker: the return value, or the error code / message.
     */
    protected function runConcurrently(int $workers, Closure $task): array
    {
        $directory = sys_get_temp_dir().'/taiga-race-'.bin2hex(random_bytes(6));
        File::makeDirectory($directory);
        File::put("{$directory}/task", serialize(new SerializableClosure($task)));

        $startAt = (string) (microtime(true) + self::WORKER_BOOT_SECONDS);

        // Workers must see exactly what this test sees: the isolated test
        // database and the faked upload disk, never the real ones.
        $environment = [
            'APP_ENV' => 'testing',
            'DB_DATABASE' => DB::connection()->getDatabaseName(),
            'CONCURRENT_WORKER_DISK_ROOT' => Storage::disk('public')->path(''),
            'MARKETPLACE_SUBSCRIPTIONS_ENABLED' => config('marketplace.subscriptions_enabled') ? 'true' : 'false',
        ];

        $processes = [];

        for ($worker = 0; $worker < $workers; $worker++) {
            $process = new Process(
                [PHP_BINARY, base_path('tests/Support/concurrent-worker.php'), "{$directory}/task", (string) $worker, $startAt, "{$directory}/{$worker}"],
                base_path(),
                $environment,
                timeout: self::WORKER_TIMEOUT,
            );
            $process->start();

            $processes[$worker] = $process;
        }

        $results = [];

        foreach ($processes as $worker => $process) {
            $process->wait();

            $results[] = is_file("{$directory}/{$worker}")
                ? unserialize((string) file_get_contents("{$directory}/{$worker}"))
                : ['ok' => false, 'value' => 'Worker produced no result: '.trim($process->getErrorOutput().' '.$process->getOutput())];
        }

        File::deleteDirectory($directory);

        return $results;
    }

    /**
     * @param  list<array{ok: bool, value: mixed}>  $results
     * @return list<mixed>
     */
    protected function successes(array $results): array
    {
        return array_values(array_column(array_filter($results, fn (array $result): bool => $result['ok']), 'value'));
    }

    /**
     * @param  list<array{ok: bool, value: mixed}>  $results
     * @return list<mixed>
     */
    protected function failures(array $results): array
    {
        return array_values(array_column(array_filter($results, fn (array $result): bool => ! $result['ok']), 'value'));
    }
}
