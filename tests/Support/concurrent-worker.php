<?php

/*
 | One worker of Tests\Concerns\RunsConcurrently.
 |
 | Usage: php concurrent-worker.php <task-file> <worker-number> <start-at> <result-file>
 |
 | Boots the application, waits for the shared start instant, runs the task
 | and writes its outcome. It only ever runs against a "*_testing" database.
 */

use App\Exceptions\BusinessException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

[, $taskFile, $worker, $startAt, $resultFile] = $argv;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $database = (string) DB::connection()->getDatabaseName();

    if (! $app->environment('testing') || ! str_ends_with($database, '_testing')) {
        throw new RuntimeException("Refusing to run a concurrency worker against database [{$database}].");
    }

    // Uploads go to the test's faked disk, never to the real public storage.
    config(['filesystems.disks.public.root' => getenv('CONCURRENT_WORKER_DISK_ROOT')]);

    $task = unserialize((string) file_get_contents($taskFile))->getClosure();

    DB::connection()->getPdo();

    if ((float) $startAt > microtime(true)) {
        time_sleep_until((float) $startAt);
    }

    $result = ['ok' => true, 'value' => $task((int) $worker)];
} catch (BusinessException $exception) {
    $result = ['ok' => false, 'value' => $exception->errorCode];
} catch (Throwable $exception) {
    $result = ['ok' => false, 'value' => $exception::class.': '.$exception->getMessage()];
}

file_put_contents($resultFile, serialize($result));
