<?php

use Crater\Space\TimeZones;

test('time zone list entries all have a value and a key label', function () {
    $zones = TimeZones::get_list();

    expect($zones)->not->toBeEmpty();

    foreach ($zones as $zone) {
        expect($zone)->toHaveKeys(['value', 'key']);
        expect($zone['key'])->toMatch('/^\(UTC([+-]\d{2}:\d{2})?\) .+$/');
    }
});

test('time zone values are unique and valid php identifiers', function () {
    $values = array_column(TimeZones::get_list(), 'value');
    $valid = DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC);

    expect(array_unique($values))->toHaveCount(count($values));

    foreach ($values as $value) {
        expect(in_array($value, $valid, true))->toBeTrue("{$value} is not a valid time zone");
        expect(new DateTimeZone($value))->toBeInstanceOf(DateTimeZone::class);
    }
});

test('time zone list is ordered by utc offset from midway to kiritimati', function () {
    $zones = TimeZones::get_list();

    $offsets = array_map(function ($zone) {
        preg_match('/^\(UTC(?:([+-])(\d{2}):(\d{2}))?\)/', $zone['key'], $m);

        return isset($m[1]) ? ($m[1] === '-' ? -1 : 1) * ((int) $m[2] * 60 + (int) $m[3]) : 0;
    }, $zones);

    $sorted = $offsets;
    sort($sorted);

    expect($offsets)->toBe($sorted);
    expect($zones[0])->toBe(['value' => 'Pacific/Midway', 'key' => '(UTC-11:00) Midway']);
    expect(end($zones))->toBe(['value' => 'Pacific/Kiritimati', 'key' => '(UTC+14:00) Kiritimati']);
});
