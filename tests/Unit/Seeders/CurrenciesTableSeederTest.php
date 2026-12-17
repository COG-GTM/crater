<?php

use Crater\Models\Currency;
use Database\Seeders\CurrenciesTableSeeder;

test('currencies seeder inserts unique, well formed currencies', function () {
    (new CurrenciesTableSeeder())->run();

    $currencies = Currency::all();

    expect($currencies)->toHaveCount(72);
    expect($currencies->pluck('code')->unique())->toHaveCount(72);

    foreach ($currencies as $currency) {
        expect($currency->code)->toMatch('/^[A-Z]{3}$/');
        expect($currency->name)->not->toBeEmpty();
        expect($currency->symbol)->not->toBeEmpty();
        expect((int) $currency->precision)->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(3);
        expect($currency->decimal_separator)->not->toBe($currency->thousand_separator);
    }
});

test('currencies seeder stores formatting rules for common currencies', function () {
    (new CurrenciesTableSeeder())->run();

    expect(Currency::where('code', 'USD')->first())
        ->name->toBe('US Dollar')
        ->symbol->toBe('$')
        ->thousand_separator->toBe(',')
        ->decimal_separator->toBe('.');

    expect(Currency::where('code', 'EUR')->first())
        ->symbol->toBe('€')
        ->thousand_separator->toBe('.')
        ->decimal_separator->toBe(',');

    expect((int) Currency::where('code', 'JPY')->first()->precision)->toBe(0);
    expect(Currency::where('code', 'INR')->first()->symbol)->toBe('₹');
});
