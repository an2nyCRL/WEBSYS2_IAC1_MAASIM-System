<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Single place that decides where media files live. Defaults to the private
 * local disk; set MEDIA_DISK=supabase to share files across every machine.
 */
class MediaStorage
{
    public static function diskName(): string
    {
        return (string) config('filesystems.media_disk', 'local');
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    /**
     * True when the file is on the media disk. The bundled demo sample files are copied
     * in on demand, so a freshly cloned machine (or a shared database seeded elsewhere)
     * still shows its photos without a manual step.
     */
    public static function exists(string $path): bool
    {
        if (self::disk()->exists($path)) {
            return true;
        }

        return self::restoreDemoFile($path);
    }

    public static function restoreDemoFile(string $path): bool
    {
        if (! str_starts_with($path, 'assets/demo/') || str_contains($path, '..')) {
            return false;
        }

        $source = database_path('seed-assets/'.basename($path));

        if (! is_file($source)) {
            return false;
        }

        try {
            return (bool) self::disk()->put($path, file_get_contents($source));
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }
    }
}
