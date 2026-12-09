<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\UtilityPaymentStatus;
use App\Models\AuditLog;
use App\Models\UtilityBill;
use App\Models\UtilityPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records and voids utility bill payments.
 *
 * Payments are allocated to one bill, overpayment is refused, and a bill whose
 * amount is unknown cannot receive a payment until its amount is known.
 */
final class UtilityPaymentRecorder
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
    public function record(UtilityBill $bill, array $attributes): UtilityPayment
    {
        $amount = $attributes['amount_centimes'];

        if ($bill->amount_centimes === null) {
            throw ValidationException::withMessages([
                'amount' => __('utilities.cannot_pay_unknown'),
            ]);
        }

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => __('utilities.invalid_amount'),
            ]);
        }

        $balance = $bill->balanceCentimes() ?? 0;

        if ($balance <= 0) {
            throw ValidationException::withMessages([
                'amount' => __('utilities.bill_already_paid'),
            ]);
        }

        if ($amount > $balance) {
            throw ValidationException::withMessages([
                'amount' => __('utilities.cannot_overpay'),
            ]);
        }

        return DB::transaction(function () use ($bill, $attributes, $amount): UtilityPayment {
            $payment = $bill->payments()->create([
                'payment_date' => $attributes['payment_date'],
                'amount_centimes' => $amount,
                'payment_method' => $attributes['payment_method'],
                'reference' => $attributes['reference'] ?? null,
                'notes' => $attributes['notes'] ?? null,
                'status' => UtilityPaymentStatus::Valid,
            ]);

            AuditLog::record('utility_payment.recorded', $payment, null, [
                'utility_bill_id' => $bill->id,
                'amount_centimes' => $amount,
            ]);

            return $payment;
        });
    }

    public function void(UtilityPayment $payment, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'void_reason' => __('utilities.void_reason_required'),
            ]);
        }

        if ($payment->isVoid()) {
            throw ValidationException::withMessages([
                'void_reason' => __('utilities.payment_already_void'),
            ]);
        }

        DB::transaction(function () use ($payment, $reason): void {
            $payment->void(Carbon::now(), $reason);

            AuditLog::record('utility_payment.voided', $payment, null, [
                'utility_bill_id' => $payment->utility_bill_id,
                'amount_centimes' => $payment->amount_centimes,
                'reason' => $reason,
            ]);
        });
    }
}
