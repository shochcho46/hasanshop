<?php

namespace Modules\Setting\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Setting\Database\Factories\SettingFactory;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A single stored setting. Read and write through SettingService only;
 * `value` holds the raw serialized value, or a legacy path for older file settings.
 *
 * @property int $id
 * @property string $group
 * @property string $key
 * @property string|null $value
 * @property string $type
 * @property bool $is_encrypted
 */
class Setting extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $table = 'settings';

    protected $fillable = ['group', 'key', 'value', 'type', 'is_encrypted'];

    protected $hidden = ['value'];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    public function fileCollectionName(): string
    {
        return "setting_{$this->group}_{$this->key}";
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection($this->fileCollectionName())
            ->acceptsMimeTypes([
                'image/jpeg',
                'image/png',
                'image/webp',
                'image/svg+xml',
                'image/vnd.microsoft.icon',
                'image/x-icon',
            ]);
    }

    protected static function newFactory(): SettingFactory
    {
        return SettingFactory::new();
    }
}
