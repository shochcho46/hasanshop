<?php

namespace Modules\Setting\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Modules\Setting\Services\SettingService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves uploaded setting files (logo, favicon, hero image) straight from the public disk,
 * so they work on hosts where the public/storage symlink is missing (Hostinger Git deploy).
 * Every upload gets a new random file name, so a long browser cache is safe: a new logo
 * is a new URL and shows everywhere immediately.
 */
class SettingFileController extends Controller
{
    public function __invoke(string $path): BinaryFileResponse
    {
        $path = ltrim($path, '/');

        abort_unless(
            str_starts_with($path, SettingService::FILE_DIRECTORY.'/') && ! str_contains($path, '..'),
            404
        );

        $disk = Storage::disk(SettingService::FILE_DISK);
        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
