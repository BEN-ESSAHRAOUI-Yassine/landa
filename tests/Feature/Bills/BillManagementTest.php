<?php

use App\Enums\BillAllocationMethod;
use App\Enums\PaymentComponentKind;
use App\Livewire\Bills\Form;
use App\Livewire\Bills\Show;
use App\Models\Bill;
use App\Models\BillAllocation;
use App\Models\BillCategory;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\TenantPayment;
use App\Models\User;
use App\Models\UtilityMeter;
use App\Services\Bills\BillAllocator;
use App\Services\Bills\BillRecorder;
use App\Services\Reports\ReportPeriod;
use App\Services\Reports\ReportService;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('a billing period is required and accepts the simple month-year format', function () {
    $property = Property::factory()->create();

    Livewire::test(Form::class)
        ->set('title', 'Facture eau')
        ->set('propertyId', (string) $property->id)
        ->set('billing_period', '9-2026')
        ->call('save')
        ->assertHasNoErrors();

    expect(Bill::firstOrFail()->billing_period)->toBe('2026-09')
        ->and(Bill::firstOrFail()->billingPeriodLabel())->toBe('09-2026');
});

test('an invalid billing period is rejected', function () {
    Livewire::test(Form::class)
        ->set('title', 'Facture eau')
        ->set('billing_period', 'septembre')
        ->call('save')
        ->assertHasErrors('billing_period');

    expect(Bill::count())->toBe(0);
});

test('a bill paid before ownership cannot be paid to the supplier', function () {
    $property = Property::factory()->create();

    Livewire::test(Form::class)
        ->set('title', 'Ancienne facture')
        ->set('propertyId', (string) $property->id)
        ->set('billing_period', '09-2026')
        ->set('paid_before_ownership', true)
        ->set('paid_to_supplier', true)
        ->set('supplier_payment_date', '2026-09-10')
        ->call('save')
        ->assertHasNoErrors();

    $bill = Bill::firstOrFail();

    expect($bill->paid_before_ownership)->toBeTrue()
        ->and($bill->paid_to_supplier)->toBeFalse()
        ->and($bill->supplier_payment_date)->toBeNull()
        ->and($bill->countsInCalculations())->toBeFalse();
});

test('a bill excluded from reports stays visible but leaves calculations', function () {
    $bill = Bill::factory()->excludedFromReports()->create(['amount' => 50000]);

    expect($bill->countsInCalculations())->toBeFalse()
        ->and($bill->canBeAllocated())->toBeFalse();

    $period = ReportPeriod::fromInputs('current_month');
    $kpis = app(ReportService::class)->kpis($period);

    expect($kpis['bill_expenses'])->toBe(0);
});

test('a bill paid to the supplier still counts in reports and can be allocated', function () {
    $bill = Bill::factory()->paidToSupplier()->create(['amount' => 50000]);
    $tenant = Tenant::factory()->create();
    $otherTenant = Tenant::factory()->create();

    expect($bill->countsInCalculations())->toBeTrue();

    app(BillAllocator::class)->allocate($bill, [
        ['tenant_id' => $tenant->id, 'amount' => 20000, 'method' => BillAllocationMethod::Custom],
    ]);

    $bill->refresh()->update(['paid_to_supplier' => true, 'supplier_payment_date' => now()]);

    app(BillAllocator::class)->allocate($bill->refresh(), [
        ['tenant_id' => $otherTenant->id, 'amount' => 10000, 'method' => BillAllocationMethod::Custom],
    ]);

    $period = ReportPeriod::fromInputs('current_month');
    $kpis = app(ReportService::class)->kpis($period);

    expect(BillAllocation::count())->toBe(2)
        ->and($kpis['bill_expenses'])->toBe(50000)
        ->and($kpis['supplier_paid_expenses'])->toBe(50000)
        ->and($kpis['supplier_unpaid_expenses'])->toBe(0);
});

test('an excluded bill cannot receive a new tenant allocation', function () {
    $bill = Bill::factory()->paidBeforeOwnership()->create(['amount' => 50000]);
    $tenant = Tenant::factory()->create();

    expect(fn () => app(BillAllocator::class)->allocate($bill, [
        ['tenant_id' => $tenant->id, 'amount' => 10000, 'method' => BillAllocationMethod::Custom],
    ]))->toThrow(ValidationException::class);

    expect(BillAllocation::count())->toBe(0);

    Livewire::test(Show::class, ['bill' => $bill])
        ->assertViewHas('allocateBlocked', true)
        ->set('allocationRows', [['tenant_id' => (string) $tenant->id, 'amount' => '100', 'method' => 'custom']])
        ->call('allocate')
        ->assertHasErrors('allocations');
});

test('a water bill warns when the tenant already contributed water for the same period', function () {
    $category = BillCategory::factory()->water()->create();
    $bill = Bill::factory()->create([
        'bill_category_id' => $category->id,
        'billing_period' => '2026-03',
        'amount' => 30000,
    ]);

    $tenant = Tenant::factory()->create();
    $payment = TenantPayment::factory()->create([
        'tenant_id' => $tenant->id,
        'payment_date' => '2026-03-05',
    ]);
    $payment->components()->create([
        'label' => 'Eau incluse',
        'kind' => PaymentComponentKind::Water,
        'amount' => 5000,
        'included_in_total' => true,
        'sort_order' => 0,
    ]);

    Livewire::test(Show::class, ['bill' => $bill])
        ->set('allocationRows', [['tenant_id' => (string) $tenant->id, 'amount' => '100', 'method' => 'custom']])
        ->assertViewHas('utilityWarnings', fn (array $warnings): bool => count($warnings) === 1
            && str_contains($warnings[0], '50,00'));
});

test('the bill form prefills the meter and filters meters by the category utility type', function () {
    $property = Property::factory()->create();
    $electricity = UtilityMeter::factory()->electricity()->create(['property_id' => $property->id]);
    $waterMeter = UtilityMeter::factory()->water()->create(['property_id' => $property->id]);
    $waterCategory = BillCategory::factory()->water()->create();

    Livewire::withQueryParams(['meter' => $electricity->id])
        ->test(Form::class)
        ->assertSet('utility_meter_id', (string) $electricity->id)
        ->set('categoryId', (string) $waterCategory->id)
        ->assertViewHas('meters', fn ($meters): bool => $meters->pluck('id')->all() === [$waterMeter->id]);
});

test('a meter that does not match the category utility type is rejected', function () {
    $property = Property::factory()->create();
    $electricity = UtilityMeter::factory()->electricity()->create(['property_id' => $property->id]);
    $waterCategory = BillCategory::factory()->water()->create();

    Livewire::test(Form::class)
        ->set('title', 'Facture eau')
        ->set('propertyId', (string) $property->id)
        ->set('billing_period', '09-2026')
        ->set('categoryId', (string) $waterCategory->id)
        ->set('utility_meter_id', (string) $electricity->id)
        ->call('save')
        ->assertHasErrors('utility_meter_id');

    expect(Bill::count())->toBe(0);
});

test('the recorder keeps a billing period even when it is omitted', function () {
    $bill = app(BillRecorder::class)->create([
        'title' => 'Facture sans période',
        'amount' => 10000,
        'issue_date' => '2026-05-12',
    ]);

    expect($bill->billing_period)->toBe('2026-05');
});
