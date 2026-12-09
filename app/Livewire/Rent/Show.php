<?php

namespace App\Livewire\Rent;

use App\Enums\PaymentMethod;
use App\Enums\RentPaymentStatus;
use App\Models\AuditLog;
use App\Models\RentCharge;
use App\Models\RentPayment;
use App\Services\RentPaymentRecorder;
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
    public RentCharge $charge;

    public string $payment_date = '';

    public string $amount = '';

    public string $payment_method = 'cash';

    public string $reference = '';

    public string $notes = '';

    public ?int $voidingPaymentId = null;

    public string $void_reason = '';

    public function mount(RentCharge $charge): void
    {
        $this->charge = $charge;
        $this->payment_date = today()->toDateString();
        $this->payment_method = PaymentMethod::Cash->value;
        $this->fillAmountWithBalance();
        $this->loadRelations();
    }

    public function recordPayment(RentPaymentRecorder $recorder): void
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
            $this->addError('amount', __('rent.invalid_amount'));

            return;
        }

        try {
            $recorder->record($this->charge, [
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
        $this->refreshCharge();
        $this->fillAmountWithBalance();

        Flux::toast(__('rent.payment_recorded'));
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

    public function voidPayment(RentPaymentRecorder $recorder): void
    {
        if ($this->voidingPaymentId === null) {
            return;
        }

        $this->validate([
            'void_reason' => ['required', 'string', 'max:500'],
        ]);

        $payment = $this->charge->payments()->findOrFail($this->voidingPaymentId);

        try {
            $recorder->void($payment, $this->void_reason);
        } catch (ValidationException $exception) {
            $this->addServiceErrors($exception);

            return;
        }

        $this->reset('voidingPaymentId', 'void_reason');
        $this->refreshCharge();
        $this->fillAmountWithBalance();

        Flux::toast(__('rent.payment_voided'));
    }

    public function render(): View
    {
        $payments = $this->charge->payments()
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        $paidCentimes = (int) $payments
            ->filter(fn (RentPayment $payment): bool => $payment->status === RentPaymentStatus::Valid)
            ->sum('amount_centimes');

        $balanceCentimes = max(0, $this->charge->expected_amount_centimes - $paidCentimes);

        return view('livewire.rent.show', [
            'payments' => $payments,
            'paidCentimes' => $paidCentimes,
            'balanceCentimes' => $balanceCentimes,
            'status' => $this->charge->resolveStatus($paidCentimes),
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
                    $query->where('auditable_type', RentCharge::class)
                        ->where('auditable_id', $this->charge->id);
                })->orWhere(function (Builder $query) use ($paymentIds): void {
                    $query->where('auditable_type', RentPayment::class)
                        ->whereIn('auditable_id', $paymentIds);
                });
            })
            ->with('user')
            ->latest()
            ->limit(50)
            ->get();
    }

    private function refreshCharge(): void
    {
        $this->charge->refresh();
        $this->loadRelations();
    }

    private function loadRelations(): void
    {
        $this->charge->load([
            'contract.unit.property',
            'contract.tenant',
            'documents',
        ]);
    }

    private function fillAmountWithBalance(): void
    {
        $this->amount = Money::fromCentimes($this->charge->balanceCentimes())->format(false);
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
