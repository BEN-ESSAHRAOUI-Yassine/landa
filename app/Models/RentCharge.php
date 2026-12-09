<?php

namespace App\Models;

use App\Enums\RentChargeStatus;
use App\Enums\RentPaymentStatus;
use Carbon\CarbonInterface;
use Database\Factories\RentChargeFactory;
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
 * @property int $rental_contract_id
 * @property Carbon $billing_month
 * @property Carbon $due_date
 * @property int $expected_amount_centimes
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read RentalContract $contract
 * @property-read RentalContract $rentalContract
 * @property-read Collection<int, RentPayment> $payments
 * @property-read Collection<int, RentPayment> $validPayments
 */
#[Fillable([
    'rental_contract_id',
    'billing_month',
    'due_date',
    'expected_amount_centimes',
    'notes',
])]
class RentCharge extends Model
{
    /** @use HasFactory<RentChargeFactory> */
    use HasFactory;

    /**
     * Correlated subquery returning the total of valid payments.
     */
    private const PAID_AMOUNT_SQL = '(select coalesce(sum(rent_payments.amount_centimes), 0) from rent_payments where rent_payments.rent_charge_id = rent_charges.id and rent_payments.status = ?)';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'billing_month' => 'date',
            'due_date' => 'date',
            'expected_amount_centimes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<RentalContract, $this>
     */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(RentalContract::class, 'rental_contract_id');
    }

    /**
     * Alias used by relationship helpers and eager loading.
     *
     * @return BelongsTo<RentalContract, $this>
     */
    public function rentalContract(): BelongsTo
    {
        return $this->contract();
    }

    /**
     * @return HasMany<RentPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(RentPayment::class);
    }

    /**
     * @return HasMany<RentPayment, $this>
     */
    public function validPayments(): HasMany
    {
        return $this->payments()->where('status', RentPaymentStatus::Valid);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @param  Builder<RentCharge>  $query
     */
    public function scopeForMonth(Builder $query, CarbonInterface $month): void
    {
        $query->whereDate('billing_month', $month->copy()->startOfMonth()->toDateString());
    }

    /**
     * @param  Builder<RentCharge>  $query
     */
    public function scopePaid(Builder $query): void
    {
        $query->whereRaw(
            self::PAID_AMOUNT_SQL.' >= rent_charges.expected_amount_centimes',
            [RentPaymentStatus::Valid->value],
        );
    }

    /**
     * @param  Builder<RentCharge>  $query
     */
    public function scopePartiallyPaid(Builder $query): void
    {
        $query->whereRaw(
            self::PAID_AMOUNT_SQL.' > 0 and '.self::PAID_AMOUNT_SQL
                .' < rent_charges.expected_amount_centimes and rent_charges.due_date >= ?',
            [RentPaymentStatus::Valid->value, RentPaymentStatus::Valid->value, today()->toDateString()],
        );
    }

    /**
     * @param  Builder<RentCharge>  $query
     */
    public function scopeUnpaid(Builder $query): void
    {
        $query->whereRaw(
            self::PAID_AMOUNT_SQL.' = 0 and rent_charges.due_date >= ?',
            [RentPaymentStatus::Valid->value, today()->toDateString()],
        );
    }

    /**
     * @param  Builder<RentCharge>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->whereRaw(
            self::PAID_AMOUNT_SQL.' < rent_charges.expected_amount_centimes and rent_charges.due_date < ?',
            [RentPaymentStatus::Valid->value, today()->toDateString()],
        );
    }

    /**
     * @param  Builder<RentCharge>  $query
     */
    public function scopeWithStatus(Builder $query, string $status): void
    {
        match ($status) {
            RentChargeStatus::Paid->value => $query->paid(),
            RentChargeStatus::PartiallyPaid->value => $query->partiallyPaid(),
            RentChargeStatus::Unpaid->value => $query->unpaid(),
            RentChargeStatus::Overdue->value => $query->overdue(),
            default => null,
        };
    }

    public function paidAmountCentimes(): int
    {
        return (int) $this->validPayments()->sum('amount_centimes');
    }

    public function balanceCentimes(): int
    {
        return max(0, $this->expected_amount_centimes - $this->paidAmountCentimes());
    }

    public function resolveStatus(?int $paidAmountCentimes = null): RentChargeStatus
    {
        $paid = $paidAmountCentimes ?? $this->paidAmountCentimes();

        if ($paid >= $this->expected_amount_centimes) {
            return RentChargeStatus::Paid;
        }

        if ($this->due_date->isBefore(today())) {
            return RentChargeStatus::Overdue;
        }

        if ($paid > 0) {
            return RentChargeStatus::PartiallyPaid;
        }

        return RentChargeStatus::Unpaid;
    }

    public function isFullyPaid(): bool
    {
        return $this->balanceCentimes() <= 0;
    }
}
