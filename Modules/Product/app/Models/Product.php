<?php

namespace Modules\Product\Models;

use App\Support\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Category\Models\Category;
use Modules\Product\Database\Factories\ProductFactory;
use Modules\Product\Enums\StockAvailability;
use Modules\Product\Services\InventoryService;
use Modules\Product\Services\PricingService;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Monetary columns are cast to decimal strings ("1200.00"). Use App\Support\Money for arithmetic.
 *
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property string $slug
 * @property ?string $sku
 * @property string $regular_price
 * @property string $selling_price
 * @property string $cost_price
 * @property bool $track_stock
 * @property int $stock_quantity
 * @property ?int $low_stock_threshold
 * @property bool $is_active
 * @property bool $is_featured
 * @property int $sold_count
 * @property-read string $discount_amount
 * @property-read int $discount_percentage
 * @property-read bool $has_discount
 */
class Product extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes, Translatable;

    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * stock_quantity, sold_count and views are deliberately not mass assignable:
     * stock only changes through InventoryService, counters through ProductService.
     */
    /** Bangla i18n: optional *_bn columns, read with ->tr('name'). */
    protected array $translatable = ['name', 'short_description', 'description'];

    protected $fillable = [
        'category_id', 'name', 'sku', 'short_description', 'description',
        'name_bn', 'short_description_bn', 'description_bn',
        'regular_price', 'selling_price', 'cost_price',
        'track_stock', 'low_stock_threshold', 'is_active', 'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'regular_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'track_stock' => 'boolean',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sold_count' => 'integer',
            'views' => 'integer',
        ];
    }

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class)->latest('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('is_active'), true);
    }

    /**
     * Active products whose category is active and not deleted (what customers may see).
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->active()->whereHas('category', fn (Builder $q) => $q->where('is_active', true)->whereNull('deleted_at'));
    }

    /**
     * Filter by stock state: in_stock | low_stock | out_of_stock | untracked.
     * Respects the global inventory switch and the global low-stock threshold.
     */
    public function scopeStockState(Builder $query, string $state): Builder
    {
        $globalEnabled = (bool) setting('inventory.enabled', true);
        $threshold = max(0, (int) setting('inventory.low_stock_threshold', 5));

        if (! $globalEnabled) {
            return $state === 'untracked' ? $query : $query->whereRaw('1 = 0');
        }

        return match ($state) {
            'untracked' => $query->where('track_stock', false),
            'out_of_stock' => $query->where('track_stock', true)->where('stock_quantity', '<=', 0),
            'low_stock' => $query->where('track_stock', true)
                ->where('stock_quantity', '>', 0)
                ->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [$threshold]),
            'in_stock' => $query->where(fn (Builder $q) => $q->where('track_stock', false)
                ->orWhereRaw('stock_quantity > COALESCE(low_stock_threshold, ?)', [$threshold])),
            default => $query,
        };
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('main')->singleFile()->acceptsMimeTypes(self::IMAGE_MIMES);
        $this->addMediaCollection('gallery')->acceptsMimeTypes(self::IMAGE_MIMES);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (['thumb' => 400, 'card' => 800, 'large' => 1600] as $name => $width) {
            $conversion = $this->addMediaConversion($name)->width($width)->format('webp');

            // Queued in production, synchronous in tests.
            app()->runningUnitTests() ? $conversion->nonQueued() : $conversion->queued();
        }
    }

    /**
     * Main image URL for a conversion (thumb|card|large). Falls back to the original file while the
     * conversion has not been generated yet, and to a generated placeholder SVG when there is no image.
     */
    public function imageUrl(string $conversion = 'card'): string
    {
        $media = $this->getFirstMedia('main');

        if (! $media) {
            return $this->placeholderUrl();
        }

        return $media->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : $media->getUrl();
    }

    /**
     * @return array<int, array{id: int, thumb: string, large: string}>
     */
    public function galleryImages(): array
    {
        return $this->getMedia('gallery')->map(fn (Media $m) => [
            'id' => $m->id,
            'thumb' => $m->hasGeneratedConversion('thumb') ? $m->getUrl('thumb') : $m->getUrl(),
            'large' => $m->hasGeneratedConversion('large') ? $m->getUrl('large') : $m->getUrl(),
        ])->values()->all();
    }

    public function placeholderUrl(): string
    {
        return route('product.placeholder', ['label' => mb_substr((string) $this->name, 0, 2)]);
    }

    protected function discountAmount(): Attribute
    {
        return Attribute::get(fn () => app(PricingService::class)->discountAmount($this)->toDecimal());
    }

    protected function discountPercentage(): Attribute
    {
        return Attribute::get(fn () => app(PricingService::class)->discountPercentage($this));
    }

    protected function hasDiscount(): Attribute
    {
        return Attribute::get(fn () => app(PricingService::class)->hasDiscount($this));
    }

    public function availability(): StockAvailability
    {
        return app(InventoryService::class)->availability($this);
    }
}
