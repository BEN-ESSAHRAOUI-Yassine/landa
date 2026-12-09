<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\RentPaymentStatus;
use Carbon\CarbonInterface;
use Database\Factories\RentPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $rent_charge_id
 * @property Carbon $payment_date
 * @property int $amount_centimes
 * @property PaymentMethod $payment_method
 * @property string|null $reference
 * @property string|null $notes
 * @property RentPaymentStatus $status
 * @property Carbon|null $voided_at
 * @property string|null $void_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read RentCharge $charge
 * @property-read RentCharge $rentCharge
 */
#[Fillable([
    'rent_charge_id',
    'payment_date',
    'amount_centimes',
    'payment_method',
    'reference',
    'notes',
    'status',
    'voided_at',
    'void_reason',
])]
class RentPayment extends Model
{
    /** @use HasFactory<RentPaymentFactory> */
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
            'status' => RentPaymentStatus::class,
            'voided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<RentCharge, $this>
     */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(RentCharge::class, 'rent_charge_id');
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
     * @return BelongsTo<RentCharge, $this>
     */
    public function rentCharge(): BelongsTo
    {
        return $this->charge();
    }

    /**
     * @param  Builder<RentPayment>  $query
     */
    public function scopeValid(Builder $query): void
    {
        $query->where('status', RentPaymentStatus::Valid);
    }

    /**
     * @param  Builder<RentPayment>  $query
     */
    public function scopeVoided(Builder $query): void
    {
        $query->where('status', RentPaymentStatus::Void);
    }

    public function isVoid(): bool
    {
        return $this->status === RentPaymentStatus::Void;
    }

    public function void(CarbonInterface $date, string $reason): void
    {
        $this->forceFill([
            'status' => RentPaymentStatus::Void,
            'voided_at' => $date,
            'void_reason' => $reason,
        ])->save();
    }
}
