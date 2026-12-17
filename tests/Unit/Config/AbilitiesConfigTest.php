<?php

test('every ability has a unique slug, a name and a model', function () {
    $abilities = config('abilities.abilities');
    $slugs = array_column($abilities, 'ability');

    expect($abilities)->toHaveCount(47);
    expect(array_unique($slugs))->toHaveCount(count($slugs));

    foreach ($abilities as $ability) {
        expect($ability)->toHaveKeys(['name', 'ability', 'model']);
        expect($ability['ability'])->toMatch('/^[a-z]+(-[a-z]+)*$/');
        expect($ability['name'])->not->toBeEmpty();
    }
});

test('ability models point to existing classes', function () {
    foreach (config('abilities.abilities') as $ability) {
        if ($ability['model'] !== null) {
            expect(class_exists($ability['model']))->toBeTrue("{$ability['model']} does not exist");
        }
    }
});

test('ability dependencies reference defined abilities', function () {
    $abilities = config('abilities.abilities');
    $slugs = array_column($abilities, 'ability');

    foreach ($abilities as $ability) {
        foreach ($ability['depends_on'] ?? [] as $dependency) {
            expect($slugs)->toContain($dependency);
            expect($dependency)->not->toBe($ability['ability']);
        }
    }
});

test('owner only flags are booleans on the abilities that declare them', function () {
    $flagged = collect(config('abilities.abilities'))
        ->filter(fn ($ability) => array_key_exists('owner_only', $ability));

    expect($flagged->pluck('ability')->all())->toBe([
        'create-invoice',
        'view-exchange-rate-provider',
        'create-exchange-rate-provider',
        'edit-exchange-rate-provider',
        'delete-exchange-rate-provider',
    ]);

    $flagged->each(fn ($ability) => expect($ability['owner_only'])->toBeBool());
});
