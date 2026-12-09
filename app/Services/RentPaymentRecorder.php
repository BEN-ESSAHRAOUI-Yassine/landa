<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\RentPaymentStatus;
use App\Models\AuditLog;
use App\Models\RentCharge;
use App\Models\RentPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records and voids rent payments.
 *
 * A payment is always allocated to one charge. Overpayment is refused so
 * that a charge never carries a negative balance; advances across months are
 * intentionally out of scope until an explicit allocation model exists.
 */
final class RentPaymentRecorder
{
    /**
     * @param  array{
     *     payment_date: string,
     *     amount_centimes: int,
     *     payment_method: PaymentMethod,
     *     reference?: string|null,
     *     notes?: string|null
     * }  $attributes
     */
    public function record(RentCharge $charge, array $attributes): RentPayment
    {
        $amount = $attributes['amount_centimes'];
        $balance = $charge->balanceCentimes();

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => __('rent.invalid_amount'),
            ]);
        }

        if ($balance <= 0) {
            throw ValidationException::withMessages([
                'amount' => __('rent.charge_already_paid'),
            ]);
        }

        if ($amount > $balance) {
            throw ValidationException::withMessages([
                'amount' => __('rent.cannot_overpay'),
            ]);
        }

        return DB::transaction(function () use ($charge, $attributes, $amount): RentPayment {
            $payment = $charge->payments()->create([
                'payment_date' => $attributes['payment_date'],
                'amount_centimes' => $amount,
                'payment_method' => $attributes['payment_method'],
                'reference' => $attributes['reference'] ?? null,
                'notes' => $attributes['notes'] ?? null,
                'status' => RentPaymentStatus::Valid,
            ]);

            AuditLog::record('rent_payment.recorded', $payment, null, [
                'rent_charge_id' => $charge->id,
                'amount_centimes' => $amount,
            ]);

            return $payment;
        });
    }

    public function void(RentPayment $payment, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'void_reason' => __('rent.void_reason_required'),
            ]);
        }

        if ($payment->isVoid()) {
            throw ValidationException::withMessages([
                'void_reason' => __('rent.payment_already_void'),
            ]);
        }

        DB::transaction(function () use ($payment, $reason): void {
            $payment->void(now(), $reason);

            AuditLog::record('rent_payment.voided', $payment, null, [
                'rent_charge_id' => $payment->rent_charge_id,
                'amount_centimes' => $payment->amount_centimes,
                'reason' => $reason,
            ]);
        });
    }
}
