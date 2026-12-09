<?php

namespace App\Livewire\Payments;

use App\Enums\PaymentComponentKind;
use App\Enums\PaymentMethod;
use App\Models\BillAllocation;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\TenantPayment;
use App\Models\Unit;
use App\Services\Payments\TenantPaymentRecorder;
use App\Support\Money;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Form extends Component
{
    public ?int $paymentId = null;

    public string $tenantId = '';

    public string $contractId = '';

    public string $unitId = '';

    public string $amount = '';

    public string $payment_date = '';

    public string $payment_method = 'cash';

    public string $reference = '';

    public string $notes = '';

    /** @var array<int, array<string, mixed>> */
    public array $components = [];

    public function mount(?TenantPayment $payment = null): void
    {
        if ($payment !== null) {
            $this->paymentId = $payment->id;
            $this->tenantId = (string) $payment->tenant_id;
            $this->contractId = (string) ($payment->rental_contract_id ?? '');
            $this->unitId = (string) ($payment->unit_id ?? '');
            $this->amount = Money::fromCentimes($payment->amount)->format(false);
            $this->payment_date = $payment->payment_date->toDateString();
            $this->payment_method = $payment->payment_method->value;
            $this->reference = $payment->reference ?? '';
            $this->notes = $payment->notes ?? '';

            $this->components = $payment->components->map(fn ($component): array => [
                'label' => $component->label,
                'kind' => $component->kind->value,
                'amount' => Money::fromCentimes($component->amount)->format(false),
                'included_in_total' => $component->included_in_total,
                'bill_allocation_id' => (string) ($component->bill_allocation_id ?? ''),
            ])->all();

            return;
        }

        $this->payment_date = today()->toDateString();
        $this->payment_method = PaymentMethod::Cash->value;

        $tenantId = request()->query('tenant');

        if (is_numeric($tenantId)) {
            $this->tenantId = (string) (int) $tenantId;
        }

        $this->components = [];
    }

    public function updatedTenantId(): void
    {
        $this->contractId = '';
        $this->unitId = '';
    }

    public function updatedContractId(): void
    {
        if (! ctype_digit($this->contractId)) {
            return;
        }

        $contract = RentalContract::query()->find((int) $this->contractId);

        if ($contract !== null) {
            $this->tenantId = (string) $contract->tenant_id;
            $this->unitId = (string) $contract->unit_id;
        }
    }

    public function addComponent(): void
    {
        $this->components[] = [
            'label' => '',
            'kind' => PaymentComponentKind::Rent->value,
            'amount' => '',
            'included_in_total' => true,
            'bill_allocation_id' => '',
        ];
    }

    public function removeComponent(int $index): void
    {
        unset($this->components[$index]);
        $this->components = array_values($this->components);
    }

    public function save(TenantPaymentRecorder $recorder): void
    {
        $this->validate([
            'tenantId' => ['required', 'integer', 'exists:tenants,id'],
            'contractId' => ['nullable', 'integer', 'exists:rental_contracts,id'],
            'unitId' => ['nullable', 'integer', 'exists:units,id'],
            'amount' => ['required', 'string', 'max:30'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $money = Money::tryFromMajorUnits($this->amount);

        if ($money === null || $money->centimes <= 0) {
            $this->addError('amount', __('payments.invalid_amount'));

            return;
        }

        $tenant = Tenant::query()->findOrFail((int) $this->tenantId);

        $components = [];

        foreach ($this->components as $component) {
            $componentMoney = Money::tryFromMajorUnits((string) ($component['amount'] ?? ''));

            if ($componentMoney === null || $componentMoney->centimes <= 0) {
                continue;
            }

            $components[] = [
                'label' => $component['label'] !== '' ? $component['label'] : null,
                'kind' => $component['kind'],
                'amount' => $componentMoney->centimes,
                'included_in_total' => (bool) ($component['included_in_total'] ?? true),
                'bill_allocation_id' => $component['bill_allocation_id'] !== '' ? (int) $component['bill_allocation_id'] : null,
            ];
        }

        try {
            if ($this->paymentId !== null) {
                $payment = TenantPayment::query()->findOrFail($this->paymentId);
                $recorder->updateBreakdown($payment, $components);

                $payment->update([
                    'rental_contract_id' => ctype_digit($this->contractId) ? (int) $this->contractId : null,
                    'unit_id' => ctype_digit($this->unitId) ? (int) $this->unitId : null,
                    'reference' => $this->reference !== '' ? $this->reference : null,
                    'notes' => $this->notes !== '' ? $this->notes : null,
                ]);

                Flux::toast(__('payments.payment_updated'));
                $this->redirect(route('payments.show', $payment), navigate: true);

                return;
            }

            $payment = $recorder->record($tenant, [
                'rental_contract_id' => ctype_digit($this->contractId) ? (int) $this->contractId : null,
                'unit_id' => ctype_digit($this->unitId) ? (int) $this->unitId : null,
                'amount' => $money->centimes,
                'payment_date' => $this->payment_date,
                'payment_method' => PaymentMethod::from($this->payment_method),
                'reference' => $this->reference !== '' ? $this->reference : null,
                'notes' => $this->notes !== '' ? $this->notes : null,
            ], $components);

            Flux::toast(__('payments.payment_created'));
            $this->redirect(route('payments.show', $payment), navigate: true);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }
        }
    }

    public function render(): View
    {
        $contracts = ctype_digit($this->tenantId)
            ? RentalContract::query()
                ->with(['unit.property'])
                ->where('tenant_id', (int) $this->tenantId)
                ->orderByDesc('start_date')
                ->get()
            : collect();

        $allocations = ctype_digit($this->tenantId)
            ? BillAllocation::query()
                ->with('bill')
                ->where('tenant_id', (int) $this->tenantId)
                ->get()
                ->filter(fn (BillAllocation $allocation): bool => $allocation->balance() > 0)
            : collect();

        return view('livewire.payments.form', [
            'tenants' => Tenant::query()->orderBy('full_name')->get(),
            'units' => Unit::query()->with('property')->orderBy('name')->get(),
            'contracts' => $contracts,
            'allocations' => $allocations,
            'methods' => PaymentMethod::options(),
            'kinds' => PaymentComponentKind::options(),
        ]);
    }
}
