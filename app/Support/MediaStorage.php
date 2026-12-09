<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * The only place that writes or removes uploaded media.
 *
 * Files are stored under a random name whose extension is derived from the
 * detected content type, never from the client-supplied filename.
 */
class MediaStorage
{
    public const DISK = 'public';

    public function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store(trim($directory, '/'), self::DISK);

        if ($path === false) {
            throw new RuntimeException('The uploaded file could not be stored.');
        }

        return $path;
    }

    public function delete(?string ...$paths): void
    {
        $paths = array_values(array_filter($paths));

        if ($paths !== []) {
            $this->disk()->delete($paths);
        }
    }

    /**
     * Remove replaced files only once the surrounding transaction has
     * committed, so a rollback never leaves a row pointing at a missing file.
     */
    public function deleteAfterCommit(?string ...$paths): void
    {
        DB::afterCommit(fn () => $this->delete(...$paths));
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk(self::DISK)->url($path) : null;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }
}
