<?php

namespace App\Livewire\Payments;

use App\Models\AuditLog;
use App\Models\TenantPayment;
use App\Services\Payments\TenantPaymentRecorder;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Show extends Component
{
    public TenantPayment $payment;

    public string $void_reason = '';

    public bool $voiding = false;

    public function mount(TenantPayment $payment): void
    {
        $this->payment = $payment;
        $this->loadRelations();
    }

    public function startVoiding(): void
    {
        $this->voiding = true;
        $this->void_reason = '';
    }

    public function cancelVoiding(): void
    {
        $this->voiding = false;
        $this->void_reason = '';
    }

    public function void(TenantPaymentRecorder $recorder): void
    {
        $this->validate(['void_reason' => ['required', 'string', 'max:500']]);

        try {
            $recorder->void($this->payment, $this->void_reason);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $this->payment->refresh();
        $this->voiding = false;
        Flux::toast(__('payments.payment_voided'));
    }

    public function render(): View
    {
        return view('livewire.payments.show', [
            'auditLogs' => $this->auditLogs(),
        ]);
    }

    /**
     * @return Collection<int, AuditLog>
     */
    private function auditLogs(): Collection
    {
        return AuditLog::query()
            ->where('auditable_type', TenantPayment::class)
            ->where('auditable_id', $this->payment->id)
            ->with('user')
            ->latest()
            ->limit(50)
            ->get();
    }

    private function loadRelations(): void
    {
        $this->payment->load(['tenant', 'contract.unit.property', 'unit.property', 'components.allocation.bill']);
    }
}
