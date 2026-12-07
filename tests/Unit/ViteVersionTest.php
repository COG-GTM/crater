<?php

// Guards against CVE-2025-31125 (Vite dev server @fs file disclosure).
// Fixed in 4.5.11, 5.4.16, 6.0.13, 6.1.3 and 6.2.4; every 2.x/3.x release is affected.
$isPatchedVite = function (string $version): bool {
    [$major, $minor] = array_map('intval', explode('.', $version));

    if ($major < 4) {
        return false;
    }

    $minimums = [
        4 => '4.5.11',
        5 => '5.4.16',
        6 => [0 => '6.0.13', 1 => '6.1.3', 2 => '6.2.4'][$minor] ?? '6.3.0',
    ];

    return version_compare($version, $minimums[$major] ?? '0', '>=');
};

test('yarn.lock resolves vite to a release patched for CVE-2025-31125', function () use ($isPatchedVite) {
    $lock = file_get_contents(base_path('yarn.lock'));

    preg_match_all('/^"?vite@[^\r\n]*:\r?\n\s+version "([^"]+)"/m', $lock, $matches);

    expect($matches[1])->not->toBeEmpty();

    foreach ($matches[1] as $version) {
        expect($isPatchedVite($version))->toBeTrue("yarn.lock resolves vulnerable vite {$version}");
    }
});

test('the CVE-2025-31125 guard rejects unpatched vite releases', function () use ($isPatchedVite) {
    foreach (['2.6.14', '3.2.11', '4.5.10', '5.4.15', '6.0.12', '6.1.2', '6.2.3'] as $version) {
        expect($isPatchedVite($version))->toBeFalse();
    }

    foreach (['4.5.11', '4.5.14', '5.4.16', '6.0.13', '6.1.3', '6.2.4', '6.3.0', '7.0.0'] as $version) {
        expect($isPatchedVite($version))->toBeTrue();
    }
});
