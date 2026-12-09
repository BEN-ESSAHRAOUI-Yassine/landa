<?php

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\ContractStatus;
use App\Enums\PaymentFrequency;
use Carbon\CarbonInterface;
use Database\Factories\RentalContractFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $unit_id
 * @property int $tenant_id
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 * @property int $monthly_rent
 * @property int|null $deposit
 * @property int|null $agreed_payment
 * @property array<int, array<string, mixed>>|null $payment_arrangement
 * @property int $due_day
 * @property PaymentFrequency $payment_frequency
 * @property ContractStatus $status
 * @property bool $overlap_confirmed
 * @property string|null $notes
 * @property Carbon|null $terminated_at
 * @property string|null $termination_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Unit $unit
 * @property-read Tenant $tenant
 * @property-read Property|null $property
 */
#[Fillable([
    'unit_id',
    'tenant_id',
    'start_date',
    'end_date',
    'monthly_rent',
    'deposit',
    'agreed_payment',
    'payment_arrangement',
    'due_day',
    'payment_frequency',
    'status',
    'overlap_confirmed',
    'notes',
    'terminated_at',
    'termination_reason',
])]
class RentalContract extends Model
{
    /** @use HasFactory<RentalContractFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(fn (RentalContract $contract) => $contract->unit->syncStatusFromContracts());

        static::deleted(fn (RentalContract $contract) => $contract->unit->syncStatusFromContracts());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'monthly_rent' => MoneyCast::class,
            'deposit' => MoneyCast::class,
            'agreed_payment' => MoneyCast::class,
            'payment_arrangement' => 'array',
            'due_day' => 'integer',
            'payment_frequency' => PaymentFrequency::class,
            'status' => ContractStatus::class,
            'overlap_confirmed' => 'boolean',
            'terminated_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return HasMany<TenantPayment, $this>
     */
    public function tenantPayments(): HasMany
    {
        return $this->hasMany(TenantPayment::class);
    }

    /**
     * @return HasOneThrough<Property, Unit, $this>
     */
    public function property(): HasOneThrough
    {
        return $this->hasOneThrough(Property::class, Unit::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @param  Builder<RentalContract>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', ContractStatus::Active);
    }

    /**
     * Limit the query to contracts covering the given date.
     *
     * @param  Builder<RentalContract>  $query
     */
    public function scopeCovering(Builder $query, CarbonInterface $date): void
    {
        $query->active()
            ->whereDate('start_date', '<=', $date)
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $date);
            });
    }

    /**
     * Limit the query to active contracts overlapping the given period.
     *
     * @param  Builder<RentalContract>  $query
     */
    public function scopeOverlapping(
        Builder $query,
        CarbonInterface $start,
        ?CarbonInterface $end = null,
        ?int $ignoreId = null,
    ): void {
        $query->active()
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->whereDate('start_date', '<=', $end ?? '9999-12-31')
            ->where(function (Builder $query) use ($start): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $start);
            });
    }

    public function isActive(): bool
    {
        return $this->status === ContractStatus::Active;
    }

    public function isTerminated(): bool
    {
        return $this->status === ContractStatus::Terminated;
    }

    /**
     * Determine whether another active contract overlaps this contract.
     */
    public function overlapsAnotherActiveContract(): bool
    {
        return self::query()
            ->overlapping($this->start_date, $this->end_date, $this->id)
            ->where('unit_id', $this->unit_id)
            ->exists();
    }

    public function terminate(CarbonInterface $date, ?string $reason = null): void
    {
        $this->forceFill([
            'status' => ContractStatus::Terminated,
            'terminated_at' => $date,
            'end_date' => $this->end_date !== null && $this->end_date->lessThan($date)
                ? $this->end_date
                : $date,
            'termination_reason' => $reason,
        ])->save();
    }
}
