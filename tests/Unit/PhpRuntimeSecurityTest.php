<?php

test('php runtime is patched against PHP2Shell (CVE-2026-109618 / CVE-2026-109619)', function () {
    $minPatchedByMinor = [
        '8.2' => '8.2.35',
        '8.3' => '8.3.36',
        '8.4' => '8.4.27',
        '8.5' => '8.5.12',
    ];

    $minor = PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;

    expect(version_compare(PHP_VERSION, '8.2.35', '>='))->toBeTrue(
        'PHP '.PHP_VERSION.' is vulnerable to PHP2Shell (CVE-2026-109618 / CVE-2026-109619).'
    );

    if (isset($minPatchedByMinor[$minor])) {
        expect(version_compare(PHP_VERSION, $minPatchedByMinor[$minor], '>='))->toBeTrue(
            'PHP '.PHP_VERSION.' is below the PHP2Shell patched version '.$minPatchedByMinor[$minor].'.'
        );
    }
});

test('dockerfiles pin PHP runtimes patched against PHP2Shell', function () {
    $minPatchedByMinor = [
        '8.2' => '8.2.35',
        '8.3' => '8.3.36',
        '8.4' => '8.4.27',
        '8.5' => '8.5.12',
    ];

    $dockerfiles = [
        'Dockerfile',
        'uffizzi/Dockerfile',
        'docker-compose/cron.dockerfile',
        'uffizzi/crond/Dockerfile',
    ];

    foreach ($dockerfiles as $relativePath) {
        $fullPath = base_path($relativePath);
        expect(file_exists($fullPath))->toBeTrue("Missing {$relativePath}");

        $contents = file_get_contents($fullPath);
        preg_match_all('/^\s*FROM\s+php:([^\s]+)/mi', $contents, $matches);
        expect($matches[1])->not->toBeEmpty("Expected a php FROM line in {$relativePath}");

        foreach ($matches[1] as $tag) {
            expect(preg_match('/^(\d+)\.(\d+)\.(\d+)/', $tag, $versionMatch))->toBe(
                1,
                "{$relativePath} uses unpinned PHP tag php:{$tag}; pin an explicit patched patch version."
            );

            $version = $versionMatch[1].'.'.$versionMatch[2].'.'.$versionMatch[3];
            $minor = $versionMatch[1].'.'.$versionMatch[2];

            expect(version_compare($version, '8.2.35', '>='))->toBeTrue(
                "{$relativePath} pins vulnerable PHP {$version}."
            );

            if (isset($minPatchedByMinor[$minor])) {
                expect(version_compare($version, $minPatchedByMinor[$minor], '>='))->toBeTrue(
                    "{$relativePath} pins vulnerable PHP {$version} (minimum for {$minor} is {$minPatchedByMinor[$minor]})."
                );
            }
        }
    }
});
