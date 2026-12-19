<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;
use Throwable;

/**
 * Moves media-library files (originals, conversions and responsive images) from one disk to another
 * and repoints the media rows. Example: php artisan media:move-disk public s3
 *
 * Safe to re-run. Every file is copied first, and the row is repointed only after all of its files
 * are on the target disk. Source files are deleted last, and only with --delete-source.
 */
class MoveMediaDisk extends Command
{
    protected $signature = 'media:move-disk
        {from : Source disk name, e.g. public}
        {to : Target disk name, e.g. s3}
        {--delete-source : Delete the source files after a successful move}
        {--dry-run : Only list what would be moved}';

    protected $description = 'Move media-library files from one filesystem disk to another and update the media rows';

    public function handle(): int
    {
        $from = (string) $this->argument('from');
        $to = (string) $this->argument('to');

        if ($from === $to) {
            $this->error('Source and target disks are the same.');

            return self::FAILURE;
        }

        foreach ([$from, $to] as $disk) {
            if (! is_array(config("filesystems.disks.{$disk}"))) {
                $this->error("Disk [{$disk}] is not configured in config/filesystems.php.");

                return self::FAILURE;
            }
        }

        $source = Storage::disk($from);
        $target = Storage::disk($to);
        $dryRun = (bool) $this->option('dry-run');

        $query = Media::query()->where(fn ($q) => $q->where('disk', $from)->orWhere('conversions_disk', $from));
        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info("No media on disk [{$from}].");

            return self::SUCCESS;
        }

        $this->info(($dryRun ? '[dry run] ' : '')."Moving {$total} media item(s) from [{$from}] to [{$to}]...");
        $moved = 0;
        $failed = 0;

        $query->orderBy('id')->chunkById(100, function ($items) use ($from, $to, $source, $target, $dryRun, &$moved, &$failed) {
            foreach ($items as $media) {
                try {
                    $files = $this->filesFor($media, $source);

                    if ($dryRun) {
                        $this->line("  #{$media->id} {$media->file_name}: ".count($files).' file(s)');
                        $moved++;

                        continue;
                    }

                    foreach ($files as $path) {
                        if (! $target->exists($path)) {
                            $stream = $source->readStream($path);
                            $ok = $target->writeStream($path, $stream, ['visibility' => 'public']);

                            if (is_resource($stream)) {
                                fclose($stream);
                            }

                            if ($ok === false || ! $target->exists($path)) {
                                throw new \RuntimeException("Could not write {$path} to [{$to}].");
                            }
                        }
                    }

                    $media->forceFill([
                        'disk' => $media->disk === $from ? $to : $media->disk,
                        'conversions_disk' => $media->conversions_disk === $from ? $to : $media->conversions_disk,
                    ])->saveQuietly();

                    if ($this->option('delete-source')) {
                        $source->delete($files);
                    }

                    $moved++;
                    $this->line("  #{$media->id} {$media->file_name}: ".count($files).' file(s) moved');
                } catch (Throwable $e) {
                    $failed++;
                    $this->error("  #{$media->id} {$media->file_name}: {$e->getMessage()}");
                }
            }
        });

        $this->info("Done: {$moved} moved, {$failed} failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Every file of one media item on the source disk: the original, conversions and responsive images.
     *
     * @return array<int, string>
     */
    private function filesFor(Media $media, Filesystem $source): array
    {
        $generator = PathGeneratorFactory::create($media);
        $directories = array_unique([
            $generator->getPath($media),
            $generator->getPathForConversions($media),
            $generator->getPathForResponsiveImages($media),
        ]);

        $files = [];
        foreach ($directories as $directory) {
            foreach ($source->files(rtrim($directory, '/')) as $file) {
                $files[] = $file;
            }
        }

        return array_values(array_unique($files));
    }
}
