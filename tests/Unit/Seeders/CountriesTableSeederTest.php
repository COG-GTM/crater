<?php

use Crater\Models\Country;
use Database\Seeders\CountriesTableSeeder;
use Illuminate\Support\Facades\DB;

test('countries seeder inserts every country with unique iso codes', function () {
    (new CountriesTableSeeder())->run();

    $countries = Country::all();

    expect($countries)->toHaveCount(246);
    expect($countries->pluck('code')->unique())->toHaveCount(246);
    expect($countries->pluck('id')->sort()->values()->all())->toBe(range(1, 246));

    foreach ($countries as $country) {
        expect($country->code)->toMatch('/^[A-Z]{2}$/');
        expect($country->name)->not->toBeEmpty();
        expect((int) $country->phonecode)->toBeGreaterThanOrEqual(0);
    }
});

test('countries seeder maps well known countries to their dialing codes', function () {
    (new CountriesTableSeeder())->run();

    expect(Country::find(231))->code->toBe('US')->name->toBe('United States');
    expect((int) Country::find(231)->phonecode)->toBe(1);
    expect(Country::where('code', 'GB')->first())->name->toBe('United Kingdom');
    expect((int) Country::where('code', 'IN')->first()->phonecode)->toBe(91);
});

test('countries seeder replaces existing rows instead of duplicating them', function () {
    (new CountriesTableSeeder())->run();
    (new CountriesTableSeeder())->run();

    expect(DB::table('countries')->count())->toBe(246);
});
