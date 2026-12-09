<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $property_id
 * @property int|null $unit_id
 * @property int|null $expense_category_id
 * @property string $description
 * @property int|null $amount_centimes
 * @property Carbon $expense_date
 * @property bool $is_paid
 * @property Carbon|null $payment_date
 * @property PaymentMethod|null $payment_method
 * @property string|null $payment_reference
 * @property string|null $notes
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Property|null $property
 * @property-read Unit|null $unit
 * @property-read ExpenseCategory|null $category
 */
#[Fillable([
    'property_id',
    'unit_id',
    'expense_category_id',
    'description',
    'amount_centimes',
    'expense_date',
    'is_paid',
    'payment_date',
    'payment_method',
    'payment_reference',
    'notes',
])]
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_centimes' => 'integer',
            'expense_date' => 'date',
            'is_paid' => 'boolean',
            'payment_date' => 'date',
            'payment_method' => PaymentMethod::class,
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<ExpenseCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @param  Builder<Expense>  $query
     */
    public function scopeForProperty(Builder $query, int $propertyId): void
    {
        $query->where(function (Builder $query) use ($propertyId): void {
            $query->where('property_id', $propertyId)
                ->orWhereHas('unit', fn (Builder $query) => $query
                    ->where('property_id', $propertyId));
        });
    }

    /**
     * @param  Builder<Expense>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<Expense>  $query
     */
    public function scopeArchived(Builder $query): void
    {
        $query->whereNotNull('archived_at');
    }

    /**
     * @param  Builder<Expense>  $query
     */
    public function scopePaid(Builder $query): void
    {
        $query->where('is_paid', true);
    }

    /**
     * @param  Builder<Expense>  $query
     */
    public function scopeUnpaid(Builder $query): void
    {
        $query->where('is_paid', false);
    }

    /**
     * @param  Builder<Expense>  $query
     */
    public function scopeKnownAmount(Builder $query): void
    {
        $query->whereNotNull('amount_centimes');
    }

    /**
     * @param  Builder<Expense>  $query
     */
    public function scopeUnknownAmount(Builder $query): void
    {
        $query->whereNull('amount_centimes');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isAmountKnown(): bool
    {
        return $this->amount_centimes !== null;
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
}
