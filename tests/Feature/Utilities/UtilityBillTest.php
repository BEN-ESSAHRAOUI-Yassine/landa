<?php

use App\Enums\PaymentMethod;
use App\Enums\UtilityBillStatus;
use App\Enums\UtilityPaymentStatus;
use App\Enums\UtilityType;
use App\Livewire\Utilities\Bills\Form;
use App\Livewire\Utilities\Bills\Index;
use App\Livewire\Utilities\Bills\Show;
use App\Models\AuditLog;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;
use App\Models\UtilityBill;
use App\Models\UtilityMeter;
use App\Models\UtilityPayment;
use App\Services\UtilityPaymentRecorder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function utilityBillWith(array $attributes = []): UtilityBill
{
    return UtilityBill::factory()->create(array_merge([
        'utility_type' => UtilityType::Electricity,
        'amount_centimes' => 45000,
        'due_date' => today()->addDays(10),
    ], $attributes));
}

test('an owner can create an electricity bill from the bill screen', function () {
    $property = Property::factory()->create();
    $meter = UtilityMeter::factory()->create([
        'property_id' => $property->id,
        'utility_type' => UtilityType::Electricity,
    ]);

    Livewire::test(Form::class)
        ->set('type', UtilityType::Electricity->value)
        ->set('propertyId', (string) $property->id)
        ->set('meterId', (string) $meter->id)
        ->set('invoice_number', 'FAC-2026-001')
        ->set('period_start', '2026-02-01')
        ->set('period_end', '2026-02-28')
        ->set('issue_date', '2026-02-28')
        ->set('due_date', '2026-03-10')
        ->set('consumption', '145,5')
        ->set('amount', '450,00')
        ->set('fees', '12,50')
        ->call('save')
        ->assertHasNoErrors();

    $bill = UtilityBill::firstOrFail();

    expect($bill->invoice_number)->toBe('FAC-2026-001')
        ->and($bill->amount_centimes)->toBe(45000)
        ->and($bill->fees_centimes)->toBe(1250)
        ->and($bill->consumption)->toBe(145.5)
        ->and($bill->utility_meter_id)->toBe($meter->id)
        ->and($bill->property_id)->toBe($property->id);
});

test('a bill can be attached to a unit without a meter', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();

    Livewire::test(Form::class)
        ->set('type', UtilityType::Water->value)
        ->set('unitId', (string) $unit->id)
        ->set('amount', '120,00')
        ->call('save')
        ->assertHasNoErrors();

    $bill = UtilityBill::firstOrFail();

    expect($bill->utility_type)->toBe(UtilityType::Water)
        ->and($bill->unit_id)->toBe($unit->id)
        ->and($bill->property_id)->toBe($property->id)
        ->and($bill->amount_centimes)->toBe(12000);
});

test('a bill requires a property or a unit', function () {
    Livewire::test(Form::class)
        ->set('amount', '100,00')
        ->call('save')
        ->assertHasErrors('propertyId');

    expect(UtilityBill::count())->toBe(0);
});

test('an unknown bill amount is stored as null and excluded from totals', function () {
    $bill = utilityBillWith(['amount_centimes' => null]);

    expect($bill->amount_centimes)->toBeNull()
        ->and($bill->balanceCentimes())->toBeNull()
        ->and($bill->resolveStatus())->toBe(UtilityBillStatus::UnknownAmount);

    Livewire::test(Index::class)
        ->assertViewHas('unknownCount', 1)
        ->assertViewHas('expectedTotal', 0);
});

test('a bill with an unknown amount cannot receive a payment', function () {
    $bill = utilityBillWith(['amount_centimes' => null]);

    expect(fn () => app(UtilityPaymentRecorder::class)->record($bill, [
        'payment_date' => today()->toDateString(),
        'amount_centimes' => 10000,
        'payment_method' => PaymentMethod::Cash,
    ]))->toThrow(ValidationException::class);

    expect(UtilityPayment::count())->toBe(0);
});

test('a full payment marks the bill as paid', function () {
    $bill = utilityBillWith();

    Livewire::test(Show::class, ['bill' => $bill])
        ->set('payment_date', today()->toDateString())
        ->set('amount', '450,00')
        ->set('payment_method', PaymentMethod::Cash->value)
        ->call('recordPayment')
        ->assertHasNoErrors();

    expect($bill->paidAmountCentimes())->toBe(45000)
        ->and($bill->balanceCentimes())->toBe(0)
        ->and($bill->resolveStatus())->toBe(UtilityBillStatus::Paid);
});

test('partial and multiple payments compute the remaining balance', function () {
    $bill = utilityBillWith();

    Livewire::test(Show::class, ['bill' => $bill])
        ->set('amount', '200,00')
        ->call('recordPayment')
        ->assertHasNoErrors();

    expect($bill->paidAmountCentimes())->toBe(20000)
        ->and($bill->balanceCentimes())->toBe(25000)
        ->and($bill->resolveStatus())->toBe(UtilityBillStatus::PartiallyPaid);

    Livewire::test(Show::class, ['bill' => $bill])
        ->set('amount', '250,00')
        ->call('recordPayment')
        ->assertHasNoErrors();

    expect($bill->paidAmountCentimes())->toBe(45000)
        ->and($bill->balanceCentimes())->toBe(0)
        ->and($bill->resolveStatus())->toBe(UtilityBillStatus::Paid)
        ->and($bill->payments()->count())->toBe(2);
});

test('an overpayment is refused and no payment is stored', function () {
    $bill = utilityBillWith();

    Livewire::test(Show::class, ['bill' => $bill])
        ->set('amount', '450,01')
        ->call('recordPayment')
        ->assertHasErrors('amount');

    expect(UtilityPayment::count())->toBe(0)
        ->and($bill->balanceCentimes())->toBe(45000);
});

test('zero and invalid amounts are refused', function () {
    $bill = utilityBillWith();

    foreach (['0', '-100', 'abc'] as $value) {
        Livewire::test(Show::class, ['bill' => $bill])
            ->set('amount', $value)
            ->call('recordPayment')
            ->assertHasErrors('amount');
    }

    expect(UtilityPayment::count())->toBe(0);
});

test('the bill status resolves unpaid, overdue and paid', function () {
    $unpaid = utilityBillWith(['due_date' => today()->addDays(5)]);
    $overdue = utilityBillWith(['due_date' => today()->subDay()]);
    $partiallyOverdue = utilityBillWith(['due_date' => today()->subDay()]);

    UtilityPayment::factory()->for($partiallyOverdue, 'bill')->create([
        'amount_centimes' => 10000,
        'status' => UtilityPaymentStatus::Valid,
    ]);

    $paid = utilityBillWith(['due_date' => today()->subDay()]);
    UtilityPayment::factory()->for($paid, 'bill')->create([
        'amount_centimes' => 45000,
        'status' => UtilityPaymentStatus::Valid,
    ]);

    expect($unpaid->resolveStatus())->toBe(UtilityBillStatus::Unpaid)
        ->and($overdue->resolveStatus())->toBe(UtilityBillStatus::Overdue)
        ->and($partiallyOverdue->resolveStatus())->toBe(UtilityBillStatus::Overdue)
        ->and($partiallyOverdue->balanceCentimes())->toBe(35000)
        ->and($paid->resolveStatus())->toBe(UtilityBillStatus::Paid);
});

test('a voided payment is kept and excluded from the balance', function () {
    $bill = utilityBillWith();

    $payment = UtilityPayment::factory()->for($bill, 'bill')->create([
        'amount_centimes' => 45000,
        'status' => UtilityPaymentStatus::Valid,
    ]);

    expect($bill->resolveStatus())->toBe(UtilityBillStatus::Paid);

    Livewire::test(Show::class, ['bill' => $bill])
        ->call('startVoiding', $payment->id)
        ->set('void_reason', 'Facture contestée')
        ->call('voidPayment')
        ->assertHasNoErrors();

    $payment->refresh();

    expect($payment->status)->toBe(UtilityPaymentStatus::Void)
        ->and($payment->void_reason)->toBe('Facture contestée')
        ->and(UtilityPayment::count())->toBe(1)
        ->and($bill->paidAmountCentimes())->toBe(0)
        ->and($bill->balanceCentimes())->toBe(45000)
        ->and($bill->resolveStatus())->toBe(UtilityBillStatus::Unpaid);
});

test('voiding a payment requires a reason', function () {
    $bill = utilityBillWith();
    $payment = UtilityPayment::factory()->for($bill, 'bill')->create();

    Livewire::test(Show::class, ['bill' => $bill])
        ->call('startVoiding', $payment->id)
        ->call('voidPayment')
        ->assertHasErrors('void_reason');

    expect($payment->fresh()->status)->toBe(UtilityPaymentStatus::Valid);
});

test('payments and voids are recorded in the audit trail', function () {
    $bill = utilityBillWith();
    $userId = (int) auth()->id();

    $recorder = app(UtilityPaymentRecorder::class);

    $payment = $recorder->record($bill, [
        'payment_date' => today()->toDateString(),
        'amount_centimes' => 10000,
        'payment_method' => PaymentMethod::BankTransfer,
    ]);

    $recorder->void($payment, 'Erreur de saisie');

    $logs = AuditLog::query()->orderBy('id')->get();

    expect($logs->pluck('action')->all())->toBe([
        'utility_payment.recorded',
        'utility_payment.voided',
    ])->and($logs->every(fn (AuditLog $log): bool => $log->user_id === $userId))->toBeTrue()
        ->and($logs[1]->metadata['reason'] ?? null)->toBe('Erreur de saisie');
});

test('the bill list can be filtered by type, status, search and month', function () {
    $paid = utilityBillWith(['invoice_number' => 'ELEC-PAID-001']);
    UtilityPayment::factory()->for($paid, 'bill')->create([
        'amount_centimes' => 45000,
        'status' => UtilityPaymentStatus::Valid,
    ]);

    $water = utilityBillWith([
        'utility_type' => UtilityType::Water,
        'invoice_number' => 'WATER-OVERDUE-002',
        'due_date' => today()->subDay(),
        'period_start' => '2026-03-01',
        'period_end' => '2026-03-31',
    ]);

    Livewire::test(Index::class)
        ->set('status', UtilityBillStatus::Paid->value)
        ->assertViewHas('bills', fn ($bills): bool => $bills->total() === 1);

    Livewire::test(Index::class)
        ->set('type', UtilityType::Water->value)
        ->assertViewHas('bills', fn ($bills): bool => $bills->total() === 1);

    Livewire::test(Index::class)
        ->set('search', 'WATER-OVERDUE')
        ->assertViewHas('bills', fn ($bills): bool => $bills->total() === 1
            && $bills->first()->id === $water->id);

    Livewire::test(Index::class)
        ->set('month', '2026-03')
        ->assertViewHas('bills', fn ($bills): bool => $bills->total() === 1);
});
