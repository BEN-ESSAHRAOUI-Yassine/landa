<?php

namespace App\Models;

use App\Enums\UtilityBillStatus;
use App\Enums\UtilityPaymentStatus;
use App\Enums\UtilityType;
use Carbon\CarbonInterface;
use Database\Factories\UtilityBillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $property_id
 * @property int|null $unit_id
 * @property int|null $utility_meter_id
 * @property UtilityType $utility_type
 * @property string|null $invoice_number
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property Carbon|null $issue_date
 * @property Carbon|null $due_date
 * @property float|null $consumption
 * @property int|null $amount_centimes
 * @property int|null $fees_centimes
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Property|null $property
 * @property-read Unit|null $unit
 * @property-read UtilityMeter|null $meter
 * @property-read Collection<int, UtilityPayment> $payments
 * @property-read Collection<int, UtilityPayment> $validPayments
 */
#[Fillable([
    'property_id',
    'unit_id',
    'utility_meter_id',
    'utility_type',
    'invoice_number',
    'period_start',
    'period_end',
    'issue_date',
    'due_date',
    'consumption',
    'amount_centimes',
    'fees_centimes',
    'notes',
])]
class UtilityBill extends Model
{
    /** @use HasFactory<UtilityBillFactory> */
    use HasFactory;

    /**
     * Correlated subquery returning the total of valid payments.
     */
    private const PAID_AMOUNT_SQL = '(select coalesce(sum(utility_payments.amount_centimes), 0) from utility_payments where utility_payments.utility_bill_id = utility_bills.id and utility_payments.status = ?)';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'utility_type' => UtilityType::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'issue_date' => 'date',
            'due_date' => 'date',
            'consumption' => 'float',
            'amount_centimes' => 'integer',
            'fees_centimes' => 'integer',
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
     * @return BelongsTo<UtilityMeter, $this>
     */
    public function meter(): BelongsTo
    {
        return $this->belongsTo(UtilityMeter::class, 'utility_meter_id');
    }

    /**
     * @return HasMany<UtilityPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(UtilityPayment::class);
    }

    /**
     * @return HasMany<UtilityPayment, $this>
     */
    public function validPayments(): HasMany
    {
        return $this->payments()->where('status', UtilityPaymentStatus::Valid);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @param  Builder<UtilityBill>  $query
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
     * @param  Builder<UtilityBill>  $query
     */
    public function scopeIssuedBetween(Builder $query, CarbonInterface $start, CarbonInterface $end): void
    {
        $query->where(function (Builder $query) use ($start, $end): void {
            $query->whereBetween('issue_date', [$start->toDateString(), $end->toDateString()])
                ->orWhere(function (Builder $query) use ($start, $end): void {
                    $query->whereNull('issue_date')
                        ->whereBetween('due_date', [$start->toDateString(), $end->toDateString()]);
                });
        });
    }

    /**
     * @param  Builder<UtilityBill>  $query
     */
    public function scopeForType(Builder $query, UtilityType $type): void
    {
        $query->where('utility_type', $type);
    }

    /**
     * @param  Builder<UtilityBill>  $query
     */
    public function scopePaid(Builder $query): void
    {
        $query->whereNotNull('amount_centimes')->whereRaw(
            self::PAID_AMOUNT_SQL.' >= utility_bills.amount_centimes',
            [UtilityPaymentStatus::Valid->value],
        );
    }

    /**
     * @param  Builder<UtilityBill>  $query
     */
    public function scopePartiallyPaid(Builder $query): void
    {
        $query->whereNotNull('amount_centimes')->whereRaw(
            self::PAID_AMOUNT_SQL.' > 0 and '.self::PAID_AMOUNT_SQL
                .' < utility_bills.amount_centimes and utility_bills.due_date >= ?',
            [UtilityPaymentStatus::Valid->value, UtilityPaymentStatus::Valid->value, today()->toDateString()],
        );
    }

    /**
     * @param  Builder<UtilityBill>  $query
     */
    public function scopeUnpaid(Builder $query): void
    {
        $query->whereNotNull('amount_centimes')->whereRaw(
            self::PAID_AMOUNT_SQL.' = 0 and (utility_bills.due_date is null or utility_bills.due_date >= ?)',
            [UtilityPaymentStatus::Valid->value, today()->toDateString()],
        );
    }

    /**
     * @param  Builder<UtilityBill>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->whereNotNull('amount_centimes')->whereRaw(
            self::PAID_AMOUNT_SQL.' < utility_bills.amount_centimes and utility_bills.due_date is not null and utility_bills.due_date < ?',
            [UtilityPaymentStatus::Valid->value, today()->toDateString()],
        );
    }

    /**
     * @param  Builder<UtilityBill>  $query
     */
    public function scopeUnknownAmount(Builder $query): void
    {
        $query->whereNull('amount_centimes');
    }

    /**
     * @param  Builder<UtilityBill>  $query
     */
    public function scopeWithStatus(Builder $query, string $status): void
    {
        match ($status) {
            UtilityBillStatus::Paid->value => $query->paid(),
            UtilityBillStatus::PartiallyPaid->value => $query->partiallyPaid(),
            UtilityBillStatus::Unpaid->value => $query->unpaid(),
            UtilityBillStatus::Overdue->value => $query->overdue(),
            UtilityBillStatus::UnknownAmount->value => $query->unknownAmount(),
            default => null,
        };
    }

    /**
     * @param  Builder<UtilityBill>  $query
     */
    public function scopeForMonth(Builder $query, CarbonInterface $month): void
    {
        $query->where(function (Builder $query) use ($month): void {
            $start = $month->copy()->startOfMonth()->toDateString();
            $end = $month->copy()->endOfMonth()->toDateString();

            $query->whereBetween('period_start', [$start, $end])
                ->orWhereBetween('due_date', [$start, $end]);
        });
    }

    public function paidAmountCentimes(): int
    {
        return (int) $this->validPayments()->sum('amount_centimes');
    }

    public function balanceCentimes(): ?int
    {
        if ($this->amount_centimes === null) {
            return null;
        }

        return max(0, $this->amount_centimes - $this->paidAmountCentimes());
    }

    public function resolveStatus(?int $paidAmountCentimes = null): UtilityBillStatus
    {
        if ($this->amount_centimes === null) {
            return UtilityBillStatus::UnknownAmount;
        }

        $paid = $paidAmountCentimes ?? $this->paidAmountCentimes();

        if ($paid >= $this->amount_centimes) {
            return UtilityBillStatus::Paid;
        }

        if ($this->due_date !== null && $this->due_date->isBefore(today())) {
            return UtilityBillStatus::Overdue;
        }

        if ($paid > 0) {
            return UtilityBillStatus::PartiallyPaid;
        }

        return UtilityBillStatus::Unpaid;
    }

    public function isFullyPaid(): bool
    {
        return $this->balanceCentimes() === 0;
    }
}
