<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\UtilityPaymentStatus;
use Database\Factories\UtilityPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $utility_bill_id
 * @property Carbon $payment_date
 * @property int $amount_centimes
 * @property PaymentMethod $payment_method
 * @property string|null $reference
 * @property string|null $notes
 * @property UtilityPaymentStatus $status
 * @property Carbon|null $voided_at
 * @property string|null $void_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read UtilityBill $bill
 * @property-read UtilityBill $utilityBill
 */
#[Fillable([
    'utility_bill_id',
    'payment_date',
    'amount_centimes',
    'payment_method',
    'reference',
    'notes',
    'status',
    'voided_at',
    'void_reason',
])]
class UtilityPayment extends Model
{
    /** @use HasFactory<UtilityPaymentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount_centimes' => 'integer',
            'payment_method' => PaymentMethod::class,
            'status' => UtilityPaymentStatus::class,
            'voided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<UtilityBill, $this>
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(UtilityBill::class, 'utility_bill_id');
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Alias used by relationship helpers and eager loading.
     *
     * @return BelongsTo<UtilityBill, $this>
     */
    public function utilityBill(): BelongsTo
    {
        return $this->bill();
    }

    public function isVoid(): bool
    {
        return $this->status === UtilityPaymentStatus::Void;
    }

    public function void(Carbon $voidedAt, string $reason): void
    {
        $this->forceFill([
            'status' => UtilityPaymentStatus::Void,
            'voided_at' => $voidedAt,
            'void_reason' => $reason,
        ])->save();
    }
}
