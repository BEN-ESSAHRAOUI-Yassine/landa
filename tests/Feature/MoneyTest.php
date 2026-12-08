<?php

use App\Support\Money;

beforeEach(function () {
    app()->setLocale('fr');
    config(['property.currency.symbol' => 'DH']);
});

test('formats centimes using french formatting and the configured currency', function () {
    expect(Money::fromCentimes(0)->format())->toBe('0,00'."\u{202F}".'DH')
        ->and(Money::fromCentimes(1234567)->format())->toBe('12'."\u{202F}".'345,67'."\u{202F}".'DH')
        ->and(Money::fromCentimes(-500)->format())->toBe('-5,00'."\u{202F}".'DH')
        ->and(Money::fromCentimes(1234)->format(false))->toBe('12,34');
});

test('parses amounts in major units without floating point arithmetic', function () {
    expect(Money::fromMajorUnits('1 234,56')->centimes)->toBe(123456)
        ->and(Money::fromMajorUnits('12.5')->centimes)->toBe(1250)
        ->and(Money::fromMajorUnits(42)->centimes)->toBe(4200)
        ->and(Money::fromMajorUnits('0')->centimes)->toBe(0)
        ->and(Money::fromMajorUnits('-12,30')->centimes)->toBe(-1230);
});

test('returns the amount in machine readable major units', function () {
    expect(Money::fromCentimes(123456)->toMajorUnits())->toBe('1234.56')
        ->and(Money::fromCentimes(-5)->toMajorUnits())->toBe('-0.05');
});

test('returns null for invalid amounts', function () {
    expect(Money::tryFromMajorUnits('12,345'))->toBeNull()
        ->and(Money::tryFromMajorUnits('abc'))->toBeNull()
        ->and(Money::tryFromMajorUnits(''))->toBeNull();
});

test('throws when an invalid amount is parsed directly', function () {
    Money::fromMajorUnits('not-an-amount');
})->throws(InvalidArgumentException::class);

test('displays an explicit label instead of zero when the amount is unknown', function () {
    expect(Money::formatCentimes(null))->toBe('Montant inconnu')
        ->and(Money::formatCentimes(null, false))->toBe('Montant inconnu');
});

test('supports arithmetic on centimes', function () {
    $total = Money::fromMajorUnits('1000,00')
        ->add(Money::fromMajorUnits('250,50'))
        ->subtract(Money::fromMajorUnits('0,50'));

    expect($total->centimes)->toBe(125000)
        ->and($total->isZero())->toBeFalse()
        ->and(Money::fromCentimes(0)->isZero())->toBeTrue();
});
