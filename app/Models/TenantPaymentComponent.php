<?php

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\PaymentComponentKind;
use Database\Factories\TenantPaymentComponentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_payment_id
 * @property string $label
 * @property PaymentComponentKind $kind
 * @property int $amount
 * @property bool $included_in_total
 * @property int|null $bill_allocation_id
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TenantPayment $tenantPayment
 * @property-read BillAllocation|null $allocation
 */
#[Fillable([
    'tenant_payment_id',
    'label',
    'kind',
    'amount',
    'included_in_total',
    'bill_allocation_id',
    'sort_order',
])]
class TenantPaymentComponent extends Model
{
    /** @use HasFactory<TenantPaymentComponentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => PaymentComponentKind::class,
            'amount' => MoneyCast::class,
            'included_in_total' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<TenantPayment, $this>
     */
    public function tenantPayment(): BelongsTo
    {
        return $this->belongsTo(TenantPayment::class);
    }

    /**
     * @return BelongsTo<BillAllocation, $this>
     */
    public function allocation(): BelongsTo
    {
        return $this->belongsTo(BillAllocation::class, 'bill_allocation_id');
    }

    /**
     * @param  Builder<TenantPaymentComponent>  $query
     */
    public function scopeAdditional(Builder $query): void
    {
        $query->whereNotNull('bill_allocation_id');
    }
}
