<?php

namespace App\Models;

use App\Enums\UtilityType;
use Database\Factories\BillCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $name_key
 * @property string|null $description
 * @property UtilityType|null $utility_type
 * @property string|null $icon
 * @property string|null $color
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $bills_count
 */
#[Fillable(['name', 'description', 'utility_type', 'icon', 'color'])]
class BillCategory extends Model
{
    /** @use HasFactory<BillCategoryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
            'utility_type' => UtilityType::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (BillCategory $category): void {
            $category->name_key = self::normalizeName($category->name);
        });
    }

    /**
     * @return HasMany<Bill, $this>
     */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    /**
     * @param  Builder<BillCategory>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<BillCategory>  $query
     */
    public function scopeArchived(Builder $query): void
    {
        $query->whereNotNull('archived_at');
    }

    public function utilityTypeLabel(): string
    {
        return $this->utility_type?->label() ?? __('bills.no_utility_type');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function archive(): void
    {
        if (! $this->isArchived()) {
            $this->forceFill(['archived_at' => now()])->save();
        }
    }

    public function restore(): void
    {
        $this->forceFill(['archived_at' => null])->save();
    }

    public static function normalizeName(string $name): string
    {
        return Str::lower(Str::squish($name));
    }
}
