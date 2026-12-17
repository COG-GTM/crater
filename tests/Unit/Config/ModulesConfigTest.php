<?php

test('modules are loaded from the Modules namespace and directory', function () {
    expect(config('modules.namespace'))->toBe('Modules');
    expect(config('modules.paths.modules'))->toBe(base_path('Modules'));
    expect(config('modules.paths.assets'))->toBe(public_path('modules'));
    expect(config('modules.paths.migration'))->toBe(base_path('database/migrations'));
});

test('module stubs are disabled and replacements list upper snake case placeholders', function () {
    $files = config('modules.stubs.files');
    $replacements = config('modules.stubs.replacements');

    expect(config('modules.stubs.enabled'))->toBeFalse();
    expect($files['routes/web'])->toBe('Routes/web.php');
    expect($files['routes/api'])->toBe('Routes/api.php');

    foreach ($replacements as $stub => $placeholders) {
        expect($placeholders)->toBeArray()->not->toBeEmpty();

        foreach ($placeholders as $placeholder) {
            expect($placeholder)->toMatch('/^[A-Z_]+$/');
        }
    }
});

test('module generator paths are relative and flagged for generation', function () {
    foreach (config('modules.paths.generator') as $name => $generator) {
        expect($generator)->toHaveKeys(['path', 'generate']);
        expect($generator['generate'])->toBeBool();
        expect($generator['path'])->not->toStartWith('/');
    }
});
