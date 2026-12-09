<?php

use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Enums\RentChargeStatus;
use App\Enums\RentPaymentStatus;
use App\Livewire\Rent\Index;
use App\Livewire\Rent\Show;
use App\Models\AuditLog;
use App\Models\RentalContract;
use App\Models\RentCharge;
use App\Models\RentPayment;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\RentChargeGenerator;
use App\Services\RentPaymentRecorder;
use App\Support\Money;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function rentChargeWith(array $attributes = []): RentCharge
{
    return RentCharge::factory()->create(array_merge([
        'billing_month' => now()->startOfMonth(),
        'due_date' => today()->addDays(5),
        'expected_amount_centimes' => 450000,
    ], $attributes));
}

test('a full payment marks the charge as paid', function () {
    $charge = rentChargeWith();

    Livewire::test(Show::class, ['charge' => $charge])
        ->set('payment_date', today()->toDateString())
        ->set('amount', Money::fromCentimes(450000)->format(false))
        ->set('payment_method', PaymentMethod::Cash->value)
        ->call('recordPayment')
        ->assertHasNoErrors();

    $payment = RentPayment::firstOrFail();

    expect($payment->amount_centimes)->toBe(450000)
        ->and($payment->status)->toBe(RentPaymentStatus::Valid)
        ->and($payment->payment_method)->toBe(PaymentMethod::Cash)
        ->and($charge->paidAmountCentimes())->toBe(450000)
        ->and($charge->balanceCentimes())->toBe(0)
        ->and($charge->resolveStatus())->toBe(RentChargeStatus::Paid);
});

test('partial then multiple payments compute the remaining balance', function () {
    $charge = rentChargeWith();

    Livewire::test(Show::class, ['charge' => $charge])
        ->set('amount', '2 000,00')
        ->call('recordPayment')
        ->assertHasNoErrors();

    expect($charge->paidAmountCentimes())->toBe(200000)
        ->and($charge->balanceCentimes())->toBe(250000)
        ->and($charge->resolveStatus())->toBe(RentChargeStatus::PartiallyPaid);

    Livewire::test(Show::class, ['charge' => $charge])
        ->set('amount', '2 500,00')
        ->call('recordPayment')
        ->assertHasNoErrors();

    expect($charge->paidAmountCentimes())->toBe(450000)
        ->and($charge->balanceCentimes())->toBe(0)
        ->and($charge->resolveStatus())->toBe(RentChargeStatus::Paid)
        ->and($charge->payments()->count())->toBe(2);
});

test('the status resolves unpaid, overdue and paid from the due date and payments', function () {
    $unpaid = rentChargeWith(['due_date' => today()->addDays(5)]);
    $overdue = rentChargeWith(['due_date' => today()->subDay()]);
    $partiallyOverdue = rentChargeWith(['due_date' => today()->subDay()]);

    RentPayment::factory()->for($partiallyOverdue, 'rentCharge')->create([
        'amount_centimes' => 100000,
        'status' => RentPaymentStatus::Valid,
    ]);

    $paid = rentChargeWith(['due_date' => today()->subDay()]);
    RentPayment::factory()->for($paid, 'rentCharge')->create([
        'amount_centimes' => 450000,
        'status' => RentPaymentStatus::Valid,
    ]);

    expect($unpaid->resolveStatus())->toBe(RentChargeStatus::Unpaid)
        ->and($overdue->resolveStatus())->toBe(RentChargeStatus::Overdue)
        ->and($partiallyOverdue->resolveStatus())->toBe(RentChargeStatus::Overdue)
        ->and($partiallyOverdue->balanceCentimes())->toBe(350000)
        ->and($paid->resolveStatus())->toBe(RentChargeStatus::Paid);
});

test('an overpayment is refused and no payment is stored', function () {
    $charge = rentChargeWith();

    Livewire::test(Show::class, ['charge' => $charge])
        ->set('amount', '4 500,01')
        ->call('recordPayment')
        ->assertHasErrors('amount');

    expect(RentPayment::count())->toBe(0)
        ->and($charge->balanceCentimes())->toBe(450000);
});

test('zero, negative and invalid amounts are refused', function () {
    $charge = rentChargeWith();

    foreach (['0', '-100', 'abc'] as $value) {
        Livewire::test(Show::class, ['charge' => $charge])
            ->set('amount', $value)
            ->call('recordPayment')
            ->assertHasErrors('amount');
    }

    expect(RentPayment::count())->toBe(0);
});

test('a fully paid charge refuses an additional payment', function () {
    $charge = rentChargeWith();

    RentPayment::factory()->for($charge, 'rentCharge')->create([
        'amount_centimes' => 450000,
        'status' => RentPaymentStatus::Valid,
    ]);

    Livewire::test(Show::class, ['charge' => $charge])
        ->set('amount', '100,00')
        ->call('recordPayment')
        ->assertHasErrors('amount');

    expect(RentPayment::count())->toBe(1);
});

test('a voided payment is kept for history and excluded from the balance', function () {
    $charge = rentChargeWith();

    $payment = RentPayment::factory()->for($charge, 'rentCharge')->create([
        'amount_centimes' => 450000,
        'status' => RentPaymentStatus::Valid,
    ]);

    expect($charge->resolveStatus())->toBe(RentChargeStatus::Paid);

    Livewire::test(Show::class, ['charge' => $charge])
        ->call('startVoiding', $payment->id)
        ->set('void_reason', 'Chèque impayé')
        ->call('voidPayment')
        ->assertHasNoErrors();

    $payment->refresh();

    expect($payment->status)->toBe(RentPaymentStatus::Void)
        ->and($payment->void_reason)->toBe('Chèque impayé')
        ->and($payment->voided_at)->not->toBeNull()
        ->and(RentPayment::count())->toBe(1)
        ->and($charge->paidAmountCentimes())->toBe(0)
        ->and($charge->balanceCentimes())->toBe(450000)
        ->and($charge->resolveStatus())->toBe(RentChargeStatus::Unpaid);
});

test('voiding requires a reason', function () {
    $charge = rentChargeWith();
    $payment = RentPayment::factory()->for($charge, 'rentCharge')->create();

    Livewire::test(Show::class, ['charge' => $charge])
        ->call('startVoiding', $payment->id)
        ->call('voidPayment')
        ->assertHasErrors('void_reason');

    expect($payment->fresh()->status)->toBe(RentPaymentStatus::Valid);
});

test('generation, payments and voids are recorded in the audit trail', function () {
    $contract = RentalContract::factory()
        ->for(Unit::factory())
        ->for(Tenant::factory())
        ->create([
            'status' => ContractStatus::Active,
            'start_date' => '2026-01-01',
            'end_date' => null,
            'monthly_rent_centimes' => 450000,
        ]);

    $userId = (int) auth()->id();

    app(RentChargeGenerator::class)->generate(Carbon::parse('2026-03-01'));

    $charge = RentCharge::query()->where('rental_contract_id', $contract->id)->firstOrFail();

    $recorder = app(RentPaymentRecorder::class);

    $payment = $recorder->record($charge, [
        'payment_date' => today()->toDateString(),
        'amount_centimes' => 100000,
        'payment_method' => PaymentMethod::Cash,
    ]);

    $recorder->void($payment, 'Erreur de saisie');

    $logs = AuditLog::query()->orderBy('id')->get();

    expect($logs->pluck('action')->all())->toBe([
        'rent_charge.generated',
        'rent_payment.recorded',
        'rent_payment.voided',
    ])->and($logs->every(fn (AuditLog $log): bool => $log->user_id === $userId))->toBeTrue()
        ->and($logs[0]->metadata['expected_amount_centimes'] ?? null)->toBe($contract->monthly_rent_centimes)
        ->and($logs[2]->metadata['reason'] ?? null)->toBe('Erreur de saisie');
});

test('the rent list can be filtered by status, search, month and contract', function () {
    $paid = rentChargeWith();
    RentPayment::factory()->for($paid, 'rentCharge')->create([
        'amount_centimes' => 450000,
        'status' => RentPaymentStatus::Valid,
    ]);

    $unpaid = rentChargeWith();

    Livewire::test(Index::class)
        ->set('status', RentChargeStatus::Paid->value)
        ->assertViewHas('charges', fn (LengthAwarePaginator $charges): bool => $charges->total() === 1);

    Livewire::test(Index::class)
        ->set('search', $unpaid->contract->tenant->full_name)
        ->assertViewHas('charges', fn (LengthAwarePaginator $charges): bool => $charges->total() === 1);

    Livewire::test(Index::class)
        ->set('month', now()->format('Y-m'))
        ->assertViewHas('charges', fn (LengthAwarePaginator $charges): bool => $charges->total() === 2);

    Livewire::test(Index::class)
        ->set('contract', (string) $paid->rental_contract_id)
        ->assertViewHas('charges', fn (LengthAwarePaginator $charges): bool => $charges->total() === 1);
});

test('the charge page shows its payment history and audit trail', function () {
    $charge = rentChargeWith();

    RentPayment::factory()->for($charge, 'rentCharge')->create([
        'amount_centimes' => 100000,
        'payment_method' => PaymentMethod::BankTransfer,
        'reference' => 'VIR-2026-001',
    ]);

    AuditLog::query()->create([
        'user_id' => User::factory()->create()->id,
        'action' => 'rent_payment.recorded',
        'auditable_type' => RentPayment::class,
        'auditable_id' => $charge->payments()->firstOrFail()->id,
        'metadata' => ['amount_centimes' => 100000],
    ]);

    Livewire::test(Show::class, ['charge' => $charge])
        ->assertSee('VIR-2026-001')
        ->assertSee(__('rent.audit_trail'))
        ->assertSee(__('rent.audit.actions.rent_payment.recorded'));
});
