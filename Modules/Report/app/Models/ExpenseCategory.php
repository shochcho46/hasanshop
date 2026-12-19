<?php

namespace Modules\Report\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Report\Database\Factories\ExpenseCategoryFactory;
use Modules\Report\Database\Seeders\ExpenseCategorySeeder;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $is_delivery_expense
 * @property bool $is_active
 * @property-read string $display_name
 */
class ExpenseCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'is_delivery_expense', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_delivery_expense' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): ExpenseCategoryFactory
    {
        return ExpenseCategoryFactory::new();
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('is_active'), true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    /**
     * The name to show in the admin. A seeded default category the owner has not renamed is shown
     * in the admin's language (report::expenses.default_categories.<slug>); anything else is
     * stored data and shown as typed. The `name` column itself never changes.
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(fn (): string => self::labelFor($this->slug, (string) $this->name));
    }

    /** See displayName(); usable on raw query rows (slug + name). */
    public static function labelFor(?string $slug, string $name): string
    {
        $default = $slug !== null ? (ExpenseCategorySeeder::DEFAULTS[$slug] ?? null) : null;

        if ($default !== null && $name === $default[0]) {
            return __('report::expenses.default_categories.'.$slug);
        }

        return $name;
    }

    public static function bySlug(string $slug): ?self
    {
        return static::query()->where('slug', $slug)->first();
    }
}
