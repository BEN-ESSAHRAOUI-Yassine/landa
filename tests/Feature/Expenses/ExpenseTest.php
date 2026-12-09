<?php

use App\Enums\PaymentMethod;
use App\Livewire\ExpenseCategories\Index as CategoryIndex;
use App\Livewire\Expenses\Form;
use App\Livewire\Expenses\Index;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function expenseCategory(string $name = 'Plumbing'): ExpenseCategory
{
    return ExpenseCategory::factory()->create(['name' => $name]);
}

function expenseFor(array $attributes = []): Expense
{
    return Expense::factory()->create(array_merge([
        'description' => 'Fix the kitchen sink',
        'amount_centimes' => 85000,
        'expense_date' => today()->toDateString(),
        'is_paid' => false,
    ], $attributes));
}

test('an owner can create a known-amount expense and mark it paid', function () {
    $property = Property::factory()->create();
    $category = expenseCategory('Plumbing');

    Livewire::test(Form::class)
        ->set('propertyId', (string) $property->id)
        ->set('categoryId', (string) $category->id)
        ->set('description', 'Replace a broken pipe')
        ->set('amount', '1 250,50')
        ->set('expense_date', '2026-03-04')
        ->set('is_paid', true)
        ->set('payment_date', '2026-03-05')
        ->set('payment_method', PaymentMethod::Cash->value)
        ->call('save')
        ->assertHasNoErrors();

    $expense = Expense::firstOrFail();

    expect($expense->description)->toBe('Replace a broken pipe')
        ->and($expense->amount_centimes)->toBe(125050)
        ->and($expense->property_id)->toBe($property->id)
        ->and($expense->expense_category_id)->toBe($category->id)
        ->and($expense->is_paid)->toBeTrue()
        ->and($expense->payment_date->toDateString())->toBe('2026-03-05')
        ->and($expense->payment_method)->toBe(PaymentMethod::Cash);

    expect(AuditLog::query()->where('action', 'expense.created')->exists())->toBeTrue();
});

test('an unknown-amount expense can be paid without being forced to zero', function () {
    $property = Property::factory()->create();

    Livewire::test(Form::class)
        ->set('propertyId', (string) $property->id)
        ->set('description', 'Paint the building entrance')
        ->set('amount', '')
        ->set('expense_date', '2026-03-10')
        ->set('is_paid', true)
        ->set('payment_date', '2026-03-11')
        ->set('payment_method', PaymentMethod::BankTransfer->value)
        ->set('payment_reference', 'VIR-2026-03')
        ->call('save')
        ->assertHasNoErrors();

    $expense = Expense::firstOrFail();

    expect($expense->amount_centimes)->toBeNull()
        ->and($expense->is_paid)->toBeTrue()
        ->and($expense->payment_date->toDateString())->toBe('2026-03-11')
        ->and($expense->payment_reference)->toBe('VIR-2026-03');
});

test('an unknown-amount expense can stay unpaid', function () {
    Livewire::test(Form::class)
        ->set('description', 'Insurance premium')
        ->set('amount', '')
        ->set('expense_date', '2026-03-12')
        ->set('is_paid', false)
        ->call('save')
        ->assertHasNoErrors();

    $expense = Expense::firstOrFail();

    expect($expense->amount_centimes)->toBeNull()
        ->and($expense->is_paid)->toBeFalse()
        ->and($expense->property_id)->toBeNull()
        ->and($expense->unit_id)->toBeNull();
});

test('entering the amount later does not change the payment status', function () {
    $expense = expenseFor([
        'amount_centimes' => null,
        'is_paid' => true,
        'payment_date' => '2026-03-01',
    ]);

    Livewire::test(Form::class, ['expense' => $expense])
        ->set('amount', '430,00')
        ->call('save')
        ->assertHasNoErrors();

    $expense->refresh();

    expect($expense->amount_centimes)->toBe(43000)
        ->and($expense->is_paid)->toBeTrue();
});

test('an expense can be marked paid explicitly later', function () {
    $expense = expenseFor(['is_paid' => false]);

    Livewire::test(Form::class, ['expense' => $expense])
        ->set('is_paid', true)
        ->set('payment_date', '2026-03-20')
        ->call('save')
        ->assertHasNoErrors();

    expect($expense->refresh()->is_paid)->toBeTrue();
});

test('an expense attached to a unit derives the property', function () {
    $property = Property::factory()->create();
    $unit = Unit::factory()->for($property)->create();

    Livewire::test(Form::class)
        ->set('unitId', (string) $unit->id)
        ->set('description', 'Roof repair')
        ->set('expense_date', '2026-03-15')
        ->call('save')
        ->assertHasNoErrors();

    $expense = Expense::firstOrFail();

    expect($expense->property_id)->toBe($property->id)
        ->and($expense->unit_id)->toBe($unit->id);
});

test('the expense list totals exclude unknown amounts but count them', function () {
    expenseFor(['amount_centimes' => 10000, 'is_paid' => true]);
    expenseFor(['amount_centimes' => 5000, 'is_paid' => false]);
    expenseFor(['amount_centimes' => null, 'is_paid' => true]);
    expenseFor(['amount_centimes' => null, 'is_paid' => false]);

    Livewire::test(Index::class)
        ->assertViewHas('paidTotal', 10000)
        ->assertViewHas('unpaidTotal', 5000)
        ->assertViewHas('unknownCount', 2)
        ->assertViewHas('paidCount', 2)
        ->assertViewHas('unpaidCount', 2);
});

test('the expense list filters by payment and amount state', function () {
    expenseFor(['description' => 'Known paid', 'amount_centimes' => 1000, 'is_paid' => true]);
    expenseFor(['description' => 'Known unpaid', 'amount_centimes' => 2000, 'is_paid' => false]);
    expenseFor(['description' => 'Unknown paid', 'amount_centimes' => null, 'is_paid' => true]);

    Livewire::test(Index::class)
        ->set('payment', 'unpaid')
        ->assertSee('Known unpaid')
        ->assertDontSee('Known paid');

    Livewire::test(Index::class)
        ->set('amount', 'unknown')
        ->assertSee('Unknown paid')
        ->assertDontSee('Known unpaid');
});

test('expenses can be archived and restored', function () {
    $expense = expenseFor();

    Livewire::test(Index::class)
        ->call('archive', $expense->id);

    expect($expense->refresh()->isArchived())->toBeTrue();

    Livewire::test(Index::class)
        ->set('state', 'archived')
        ->call('restore', $expense->id);

    expect($expense->refresh()->isArchived())->toBeFalse();
});

test('a category can be created inline from the expense form', function () {
    Livewire::test(Form::class)
        ->set('newCategoryName', '  Garden work  ')
        ->call('createCategory')
        ->assertHasNoErrors();

    $category = ExpenseCategory::firstOrFail();

    expect($category->name)->toBe('Garden work')
        ->and($category->name_key)->toBe('garden work');
});

test('category names are unique regardless of case and spacing', function () {
    expenseCategory('Plumbing');

    Livewire::test(CategoryIndex::class)
        ->set('name', '  PLUMBING ')
        ->call('save')
        ->assertHasErrors(['name']);

    expect(ExpenseCategory::count())->toBe(1);
});

test('categories can be renamed and archived without losing expenses', function () {
    $category = expenseCategory('Plumbing');
    $expense = expenseFor(['expense_category_id' => $category->id]);

    Livewire::test(CategoryIndex::class)
        ->call('edit', $category->id)
        ->set('name', 'Plumbing and heating')
        ->call('save')
        ->assertHasNoErrors();

    expect($category->refresh()->name)->toBe('Plumbing and heating')
        ->and($expense->refresh()->expense_category_id)->toBe($category->id);

    Livewire::test(CategoryIndex::class)
        ->call('archive', $category->id);

    expect($category->refresh()->isArchived())->toBeTrue()
        ->and($expense->refresh()->expense_category_id)->toBe($category->id);

    Livewire::test(CategoryIndex::class)
        ->set('status', 'archived')
        ->call('restore', $category->id);

    expect($category->refresh()->isArchived())->toBeFalse();
});

test('an archived expense cannot be edited', function () {
    $expense = expenseFor(['archived_at' => now()]);

    Livewire::test(Form::class, ['expense' => $expense])
        ->assertForbidden();
});
