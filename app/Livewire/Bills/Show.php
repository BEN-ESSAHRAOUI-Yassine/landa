<?php

namespace App\Livewire\Bills;

use App\Enums\BillAllocationMethod;
use App\Enums\PaymentComponentKind;
use App\Enums\PaymentMethod;
use App\Enums\UtilityType;
use App\Models\Bill;
use App\Models\BillAllocation;
use App\Models\Tenant;
use App\Models\TenantPaymentComponent;
use App\Services\Bills\BillAllocator;
use App\Services\Bills\BillRecorder;
use App\Services\Payments\TenantPaymentRecorder;
use App\Support\Money;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Show extends Component
{
    public Bill $bill;

    /** @var array<int, array<string, mixed>> */
    public array $allocationRows = [];

    public string $method = 'custom';

    public ?int $payingAllocationId = null;

    public string $payment_amount = '';

    public string $payment_date = '';

    public string $payment_method = 'cash';

    public string $payment_reference = '';

    public function mount(Bill $bill): void
    {
        $this->bill = $bill;
        $this->loadRelations();
        $this->payment_date = today()->toDateString();
        $this->addAllocationRow();
    }

    public function addAllocationRow(): void
    {
        $this->allocationRows[] = ['tenant_id' => '', 'amount' => '', 'method' => 'custom'];
    }

    public function removeAllocationRow(int $index): void
    {
        unset($this->allocationRows[$index]);
        $this->allocationRows = array_values($this->allocationRows);
    }

    public function allocate(BillAllocator $allocator): void
    {
        $allocations = [];

        foreach ($this->allocationRows as $row) {
            $amount = Money::tryFromMajorUnits((string) ($row['amount'] ?? ''));

            if (! ctype_digit((string) ($row['tenant_id'] ?? '')) || $amount === null || $amount->centimes <= 0) {
                continue;
            }

            $allocations[] = [
                'tenant_id' => (int) $row['tenant_id'],
                'amount' => $amount->centimes,
                'method' => $row['method'] ?? $this->method,
            ];
        }

        if ($allocations === []) {
            $this->addError('allocationRows', __('bills.no_allocations'));

            return;
        }

        try {
            $allocator->allocate($this->bill, $allocations);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $this->allocationRows = [];
        $this->addAllocationRow();
        $this->refreshBill();
        Flux::toast(__('bills.allocations_created'));
    }

    public function allocateEqual(BillAllocator $allocator): void
    {
        $tenantIds = [];

        foreach ($this->allocationRows as $row) {
            if (ctype_digit((string) ($row['tenant_id'] ?? ''))) {
                $tenantIds[] = (int) $row['tenant_id'];
            }
        }

        try {
            $allocator->allocateEqual($this->bill, $tenantIds);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $this->allocationRows = [];
        $this->addAllocationRow();
        $this->refreshBill();
        Flux::toast(__('bills.allocations_created'));
    }

    public function startPaying(int $allocationId): void
    {
        $this->payingAllocationId = $allocationId;
        $this->payment_amount = '';
        $this->payment_reference = '';
        $this->resetErrorBag();
    }

    public function cancelPaying(): void
    {
        $this->payingAllocationId = null;
    }

    public function recordAllocationPayment(TenantPaymentRecorder $recorder): void
    {
        if ($this->payingAllocationId === null) {
            return;
        }

        $allocation = BillAllocation::query()->findOrFail($this->payingAllocationId);

        if (! $allocation->bill->countsInCalculations()) {
            $this->addError('payment_amount', __('bills.allocation_blocked'));

            return;
        }

        $money = Money::tryFromMajorUnits($this->payment_amount);

        if ($money === null || $money->centimes <= 0) {
            $this->addError('payment_amount', __('payments.invalid_amount'));

            return;
        }

        try {
            $recorder->record($allocation->tenant, [
                'rental_contract_id' => null,
                'unit_id' => $allocation->unit_id,
                'amount' => $money->centimes,
                'payment_date' => $this->payment_date,
                'payment_method' => PaymentMethod::from($this->payment_method),
                'reference' => $this->payment_reference !== '' ? $this->payment_reference : null,
                'notes' => null,
            ], [[
                'label' => $this->bill->title,
                'kind' => PaymentComponentKind::Other,
                'amount' => $money->centimes,
                'included_in_total' => false,
                'bill_allocation_id' => $allocation->id,
            ]]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $this->payingAllocationId = null;
        $this->refreshBill();
        Flux::toast(__('payments.payment_created'));
    }

    public function deleteAllocation(int $allocationId, BillAllocator $allocator): void
    {
        $allocation = BillAllocation::query()->findOrFail($allocationId);

        try {
            $allocator->delete($allocation, true);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $this->refreshBill();
        Flux::toast(__('bills.allocation_deleted'));
    }

    public function archive(BillRecorder $recorder): void
    {
        $recorder->archive($this->bill);
        $this->refreshBill();
        Flux::toast(__('bills.bill_archived'));
    }

    public function restore(BillRecorder $recorder): void
    {
        $recorder->restore($this->bill);
        $this->refreshBill();
        Flux::toast(__('bills.bill_restored'));
    }

    public function render(): View
    {
        return view('livewire.bills.show', [
            'tenants' => Tenant::query()->orderBy('full_name')->get(),
            'methods' => BillAllocationMethod::options(),
            'paymentMethods' => PaymentMethod::options(),
            'allocateBlocked' => ! $this->bill->canBeAllocated(),
            'utilityWarnings' => $this->utilityContributionWarnings(),
        ]);
    }

    /**
     * Warn when a tenant already paid a utility inside their rent for this period.
     *
     * @return array<int, string>
     */
    private function utilityContributionWarnings(): array
    {
        $utilityType = $this->bill->category?->utility_type;

        if ($utilityType === null) {
            return [];
        }

        $kind = match ($utilityType) {
            UtilityType::Water => PaymentComponentKind::Water,
            UtilityType::Electricity => PaymentComponentKind::Electricity,
        };

        $period = $this->bill->billingPeriodStart();

        if ($period === null) {
            return [];
        }

        $warnings = [];

        foreach ($this->allocationRows as $index => $row) {
            $tenantId = (int) ($row['tenant_id'] ?? 0);

            if ($tenantId <= 0) {
                continue;
            }

            $contribution = (int) TenantPaymentComponent::query()
                ->where('kind', $kind)
                ->where('included_in_total', true)
                ->whereHas('tenantPayment', fn (Builder $query) => $query
                    ->valid()
                    ->where('tenant_id', $tenantId)
                    ->whereBetween('payment_date', [$period->toDateString(), $period->endOfMonth()->toDateString()]))
                ->get()
                ->sum('amount');

            if ($contribution <= 0) {
                continue;
            }

            $warnings[$index] = __('bills.utility_contribution_warning', [
                'amount' => Money::fromCentimes($contribution)->format(),
                'period' => $this->bill->billingPeriodLabel(),
                'type' => $utilityType->label(),
            ]);
        }

        return $warnings;
    }

    private function refreshBill(): void
    {
        $this->bill->refresh();
        $this->loadRelations();
    }

    private function loadRelations(): void
    {
        $this->bill->load(['category', 'property', 'unit.property', 'meter', 'allocations.tenant', 'allocations.components.tenantPayment']);
    }
}
