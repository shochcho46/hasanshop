<?php

namespace Modules\Report\Models;

use App\Models\Admin;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Modules\Report\Database\Factories\ExpenseFactory;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A business expense. Written by ExpenseService only. The optional receipt lives in the media
 * collection "attachment" on the private "local" disk and is served through an admin-only route.
 *
 * @property int $id
 * @property int $expense_category_id
 * @property string $title
 * @property string $amount
 * @property Carbon $expense_date
 * @property ?string $description
 * @property ?int $created_by_admin_id
 */
class Expense extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes;

    public const ATTACHMENT_MIMES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    /** Max attachment size in kilobytes (5 MB). */
    public const ATTACHMENT_MAX_KB = 5120;

    public const ATTACHMENT_DISK = 'local';

    protected $fillable = ['expense_category_id', 'title', 'amount', 'expense_date', 'description', 'created_by_admin_id'];

    protected function casts(): array
    {
        return [
            'expense_category_id' => 'integer',
            'amount' => 'decimal:2',
            'expense_date' => 'date',
            'created_by_admin_id' => 'integer',
        ];
    }

    protected static function newFactory(): ExpenseFactory
    {
        return ExpenseFactory::new();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function scopeBetweenDates(Builder $query, ?string $from, ?string $to): Builder
    {
        $column = $query->qualifyColumn('expense_date');

        return $query
            ->when($from, fn (Builder $q) => $q->whereDate($column, '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate($column, '<=', $to));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachment')
            ->singleFile()
            ->useDisk(self::ATTACHMENT_DISK)
            ->acceptsMimeTypes(self::ATTACHMENT_MIMES);
    }

    public function attachment(): ?Media
    {
        return $this->getFirstMedia('attachment');
    }

    public function money(): Money
    {
        return Money::of((string) $this->amount);
    }
}
