<?php

test('crater config declares minimum database and php versions', function () {
    expect(version_compare(PHP_VERSION, config('crater.min_php_version'), '>='))->toBeTrue();

    foreach (['min_php_version', 'min_mysql_version', 'min_mariadb_version', 'min_pgsql_version', 'min_sqlite_version'] as $key) {
        expect(config("crater.{$key}"))->toMatch('/^\d+\.\d+\.\d+$/');
    }
});

test('crater languages have unique codes and include english', function () {
    $codes = array_column(config('crater.languages'), 'code');

    expect(array_unique($codes))->toHaveCount(count($codes));
    expect($codes)->toContain('en');
});

test('crater fiscal years cover every starting month', function () {
    $years = config('crater.fiscal_years');

    expect($years)->toHaveCount(12);

    foreach ($years as $index => $year) {
        [$start, $end] = array_map('intval', explode('-', $year['value']));

        expect($start)->toBe($index + 1);
        expect($end)->toBe($start === 1 ? 12 : $start - 1);
    }
});

test('crater menus have navigation entries with valid abilities', function () {
    $abilities = array_column(config('abilities.abilities'), 'ability');

    foreach (['main_menu' => '/admin/', 'setting_menu' => '/admin/settings/', 'customer_menu' => '/customer/'] as $menu => $prefix) {
        $items = config("crater.{$menu}");

        expect($items)->not->toBeEmpty();

        foreach ($items as $item) {
            expect($item)->toHaveKeys(['title', 'link', 'icon', 'name', 'owner_only', 'ability', 'group', 'model']);
            expect($item['link'])->toStartWith($prefix);
            expect($item['owner_only'])->toBeBool();

            if ($item['ability'] !== '') {
                expect($abilities)->toContain($item['ability']);
            }

            if ($item['model'] !== '') {
                expect(class_exists($item['model']))->toBeTrue();
            }
        }
    }
});

test('crater option lists expose unique values', function () {
    foreach (['convert_estimate_options', 'retrospective_edits', 'currency_converter_servers', 'exchange_rate_drivers'] as $key) {
        $values = array_column(config("crater.{$key}"), 'value');

        expect($values)->not->toBeEmpty();
        expect(array_unique($values))->toHaveCount(count($values));
    }

    expect(array_column(config('crater.recurring_invoice_status.create_status'), 'value'))->toBe(['ACTIVE', 'ON_HOLD']);
    expect(array_column(config('crater.recurring_invoice_status.update_status'), 'value'))->toBe(['ACTIVE', 'ON_HOLD', 'COMPLETED']);
});

test('custom field models exist in the crater models namespace', function () {
    foreach (config('crater.custom_field_models') as $model) {
        expect(class_exists("Crater\\Models\\{$model}"))->toBeTrue();
    }
});
