<?php

namespace App\Livewire\Utilities\Bills;

use App\Enums\PaymentMethod;
use App\Enums\UtilityPaymentStatus;
use App\Models\AuditLog;
use App\Models\UtilityBill;
use App\Models\UtilityPayment;
use App\Services\UtilityPaymentRecorder;
use App\Support\Money;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Show extends Component
{
    public UtilityBill $bill;

    public string $payment_date = '';

    public string $amount = '';

    public string $payment_method = 'cash';

    public string $reference = '';

    public string $notes = '';

    public ?int $voidingPaymentId = null;

    public string $void_reason = '';

    public function mount(UtilityBill $bill): void
    {
        $this->bill = $bill;
        $this->payment_date = today()->toDateString();
        $this->payment_method = PaymentMethod::Cash->value;
        $this->fillAmountWithBalance();
        $this->loadRelations();
    }

    public function recordPayment(UtilityPaymentRecorder $recorder): void
    {
        $this->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'string', 'max:30'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $money = Money::tryFromMajorUnits($this->amount);

        if ($money === null || $money->centimes <= 0) {
            $this->addError('amount', __('utilities.invalid_amount'));

            return;
        }

        try {
            $recorder->record($this->bill, [
                'payment_date' => $this->payment_date,
                'amount_centimes' => $money->centimes,
                'payment_method' => PaymentMethod::from($this->payment_method),
                'reference' => $this->reference !== '' ? $this->reference : null,
                'notes' => $this->notes !== '' ? $this->notes : null,
            ]);
        } catch (ValidationException $exception) {
            $this->addServiceErrors($exception);

            return;
        }

        $this->reset('reference', 'notes');
        $this->payment_date = today()->toDateString();
        $this->refreshBill();
        $this->fillAmountWithBalance();

        Flux::toast(__('utilities.payment_recorded'));
    }

    public function startVoiding(int $paymentId): void
    {
        $this->voidingPaymentId = $paymentId;
        $this->void_reason = '';
        $this->resetErrorBag('void_reason');
    }

    public function cancelVoiding(): void
    {
        $this->reset('voidingPaymentId', 'void_reason');
        $this->resetErrorBag('void_reason');
    }

    public function voidPayment(UtilityPaymentRecorder $recorder): void
    {
        if ($this->voidingPaymentId === null) {
            return;
        }

        $this->validate([
            'void_reason' => ['required', 'string', 'max:500'],
        ]);

        $payment = $this->bill->payments()->findOrFail($this->voidingPaymentId);

        try {
            $recorder->void($payment, $this->void_reason);
        } catch (ValidationException $exception) {
            $this->addServiceErrors($exception);

            return;
        }

        $this->reset('voidingPaymentId', 'void_reason');
        $this->refreshBill();
        $this->fillAmountWithBalance();

        Flux::toast(__('utilities.payment_voided'));
    }

    public function render(): View
    {
        $payments = $this->bill->payments()
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        $paid = (int) $payments
            ->where('status', UtilityPaymentStatus::Valid)
            ->sum('amount_centimes');

        return view('livewire.utilities.bills.show', [
            'payments' => $payments,
            'paidCentimes' => $paid,
            'balanceCentimes' => $this->bill->balanceCentimes(),
            'status' => $this->bill->resolveStatus($paid),
            'methods' => PaymentMethod::options(),
            'auditLogs' => $this->auditLogs($payments->modelKeys()),
        ]);
    }

    /**
     * @param  array<int, int|string>  $paymentIds
     * @return Collection<int, AuditLog>
     */
    private function auditLogs(array $paymentIds): Collection
    {
        return AuditLog::query()
            ->where(function (Builder $query) use ($paymentIds): void {
                $query->where(function (Builder $query): void {
                    $query->where('auditable_type', UtilityBill::class)
                        ->where('auditable_id', $this->bill->id);
                })->orWhere(function (Builder $query) use ($paymentIds): void {
                    $query->where('auditable_type', UtilityPayment::class)
                        ->whereIn('auditable_id', $paymentIds);
                });
            })
            ->with('user')
            ->latest()
            ->limit(50)
            ->get();
    }

    private function refreshBill(): void
    {
        $this->bill->refresh();
        $this->loadRelations();
    }

    private function loadRelations(): void
    {
        $this->bill->load(['property', 'unit.property', 'meter', 'documents']);
    }

    private function fillAmountWithBalance(): void
    {
        $balance = $this->bill->balanceCentimes();

        $this->amount = $balance !== null && $balance > 0
            ? Money::fromCentimes($balance)->format(false)
            : '';
    }

    private function addServiceErrors(ValidationException $exception): void
    {
        foreach ($exception->errors() as $field => $messages) {
            foreach ($messages as $message) {
                $this->addError($field, $message);
            }
        }
    }
}
