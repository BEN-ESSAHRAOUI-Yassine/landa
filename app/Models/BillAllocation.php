<?php

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\BillAllocationMethod;
use App\Enums\BillAllocationStatus;
use App\Enums\TenantPaymentStatus;
use Database\Factories\BillAllocationFactory;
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
 * @property int $bill_id
 * @property int $tenant_id
 * @property int|null $unit_id
 * @property BillAllocationMethod $method
 * @property string|null $percentage
 * @property int $amount
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Bill $bill
 * @property-read Tenant $tenant
 * @property-read Unit|null $unit
 * @property-read Collection<int, TenantPaymentComponent> $components
 */
#[Fillable([
    'bill_id',
    'tenant_id',
    'unit_id',
    'method',
    'percentage',
    'amount',
    'notes',
])]
class BillAllocation extends Model
{
    /** @use HasFactory<BillAllocationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'method' => BillAllocationMethod::class,
            'amount' => MoneyCast::class,
            'percentage' => 'decimal:3',
        ];
    }

    /**
     * @return BelongsTo<Bill, $this>
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return HasMany<TenantPaymentComponent, $this>
     */
    public function components(): HasMany
    {
        return $this->hasMany(TenantPaymentComponent::class);
    }

    public function paidAmount(): int
    {
        return (int) $this->components()
            ->whereHas('tenantPayment', fn (Builder $query) => $query
                ->where('status', TenantPaymentStatus::Valid))
            ->get()
            ->sum('amount');
    }

    public function balance(): int
    {
        return max(0, $this->amount - $this->paidAmount());
    }

    public function resolveStatus(?int $paidAmount = null): BillAllocationStatus
    {
        $paid = $paidAmount ?? $this->paidAmount();

        if ($paid >= $this->amount) {
            return BillAllocationStatus::Paid;
        }

        $dueDate = $this->bill->due_date;

        if ($dueDate !== null && $dueDate->isBefore(today()) && $paid > 0) {
            return BillAllocationStatus::Overdue;
        }

        if ($dueDate !== null && $dueDate->isBefore(today())) {
            return BillAllocationStatus::Overdue;
        }

        return $paid > 0 ? BillAllocationStatus::PartiallyPaid : BillAllocationStatus::Unpaid;
    }
}
