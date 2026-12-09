<?php

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\PaymentMethod;
use App\Enums\TenantPaymentStatus;
use Database\Factories\TenantPaymentFactory;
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
 * @property int $tenant_id
 * @property int|null $rental_contract_id
 * @property int|null $unit_id
 * @property int $amount
 * @property Carbon $payment_date
 * @property PaymentMethod $payment_method
 * @property string|null $reference
 * @property string|null $notes
 * @property TenantPaymentStatus $status
 * @property Carbon|null $voided_at
 * @property string|null $void_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tenant $tenant
 * @property-read RentalContract|null $contract
 * @property-read Unit|null $unit
 * @property-read Collection<int, TenantPaymentComponent> $components
 */
#[Fillable([
    'tenant_id',
    'rental_contract_id',
    'unit_id',
    'amount',
    'payment_date',
    'payment_method',
    'reference',
    'notes',
    'status',
    'voided_at',
    'void_reason',
])]
class TenantPayment extends Model
{
    /** @use HasFactory<TenantPaymentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => MoneyCast::class,
            'payment_date' => 'date',
            'payment_method' => PaymentMethod::class,
            'status' => TenantPaymentStatus::class,
            'voided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<RentalContract, $this>
     */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(RentalContract::class, 'rental_contract_id');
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

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @param  Builder<TenantPayment>  $query
     */
    public function scopeValid(Builder $query): void
    {
        $query->where('status', TenantPaymentStatus::Valid);
    }

    /**
     * @param  Builder<TenantPayment>  $query
     */
    public function scopeForTenant(Builder $query, int $tenantId): void
    {
        $query->where('tenant_id', $tenantId);
    }

    public function isVoid(): bool
    {
        return $this->status === TenantPaymentStatus::Void;
    }

    public function void(Carbon $voidedAt, string $reason): void
    {
        $this->forceFill([
            'status' => TenantPaymentStatus::Void,
            'voided_at' => $voidedAt,
            'void_reason' => $reason,
        ])->save();
    }
}
