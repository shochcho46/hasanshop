<?php

namespace Tests\Feature\Foundation;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Product\Models\Product;
use Tests\TestCase;

class MoveMediaDiskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('s3');
    }

    public function test_it_moves_originals_and_conversions_and_repoints_the_rows(): void
    {
        $product = Product::factory()->create();
        $media = $product->addMedia(UploadedFile::fake()->image('main.jpg', 900, 700))->toMediaCollection('main');
        $media->refresh();

        $sourceFiles = Storage::disk('public')->allFiles((string) $media->id);
        $this->assertNotEmpty($sourceFiles);

        $this->artisan('media:move-disk', ['from' => 'public', 'to' => 's3'])->assertSuccessful();

        $media->refresh();
        $this->assertSame('s3', $media->disk);
        $this->assertSame('s3', $media->conversions_disk);

        foreach ($sourceFiles as $file) {
            Storage::disk('s3')->assertExists($file);
            Storage::disk('public')->assertExists($file); // kept without --delete-source
        }

        // Re-running is a no-op.
        $this->artisan('media:move-disk', ['from' => 'public', 'to' => 's3'])
            ->expectsOutputToContain('No media on disk [public]')
            ->assertSuccessful();
    }

    public function test_dry_run_changes_nothing_and_delete_source_removes_local_files(): void
    {
        $product = Product::factory()->create();
        $media = $product->addMedia(UploadedFile::fake()->image('main.jpg', 400, 400))->toMediaCollection('main');
        $files = Storage::disk('public')->allFiles((string) $media->id);

        $this->artisan('media:move-disk', ['from' => 'public', 'to' => 's3', '--dry-run' => true])->assertSuccessful();
        $this->assertSame('public', $media->fresh()->disk);
        $this->assertSame([], Storage::disk('s3')->allFiles());

        $this->artisan('media:move-disk', ['from' => 'public', 'to' => 's3', '--delete-source' => true])->assertSuccessful();
        $this->assertSame('s3', $media->fresh()->disk);
        foreach ($files as $file) {
            Storage::disk('s3')->assertExists($file);
            Storage::disk('public')->assertMissing($file);
        }
    }

    public function test_unknown_disk_fails(): void
    {
        $this->artisan('media:move-disk', ['from' => 'public', 'to' => 'nope'])->assertFailed();
    }
}
