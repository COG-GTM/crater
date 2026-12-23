<?php

use Crater\Media\Exceptions\FileNameNotAllowed;
use Crater\Media\FileAdder;

it('blocks a disallowed extension anywhere in the file name', function (string $fileName) {
    $adder = app(FileAdder::class);

    $adder->defaultSanitizer($fileName);
})->throws(FileNameNotAllowed::class)->with([
    'shell.php.jpg',
    'shell.PHP.jpg',
    'shell.php6',
    'shell.pht',
    'shell.phtml',
    'shell.shtml',
    'archive.phar',
    '.htaccess',
    'config.htaccess',
]);

it('allows files with multiple or non-dangerous extensions', function (string $fileName) {
    $adder = app(FileAdder::class);

    expect($adder->defaultSanitizer($fileName))->toEqual($fileName);
})->with([
    'archive.tar.gz',
    'report.docx',
    'video.mp4',
    'image.jpeg',
    'backup.2026.05.zip',
    'document.pdf',
]);

it('sanitizes control characters and unsafe filename characters', function () {
    $adder = app(FileAdder::class);

    expect($adder->defaultSanitizer("my #receipt /1.png\0"))->toEqual('my--receipt--1.png');
});

it('respects a custom disallowed extensions config', function () {
    config()->set('media-library.disallowed_extensions', ['exe']);

    $adder = app(FileAdder::class);

    $adder->defaultSanitizer('installer.exe');
})->throws(FileNameNotAllowed::class);

it('rejects files outside the allowlist when one is configured', function () {
    config()->set('media-library.allowed_extensions', ['jpg', 'png', 'pdf']);

    $adder = app(FileAdder::class);

    $adder->defaultSanitizer('archive.zip');
})->throws(FileNameNotAllowed::class);

it('accepts files inside the allowlist when one is configured', function () {
    config()->set('media-library.allowed_extensions', ['jpg', 'png', 'pdf']);

    $adder = app(FileAdder::class);

    expect($adder->defaultSanitizer('photo.jpg'))->toEqual('photo.jpg');
});

it('still blocks dangerous interior extensions when an allowlist is configured', function () {
    config()->set('media-library.allowed_extensions', ['jpg']);

    $adder = app(FileAdder::class);

    $adder->defaultSanitizer('shell.php.jpg');
})->throws(FileNameNotAllowed::class);

it('treats allowlist entries case-insensitively', function () {
    config()->set('media-library.allowed_extensions', ['JPG', '.PNG']);

    $adder = app(FileAdder::class);

    expect($adder->defaultSanitizer('photo.jpg'))->toEqual('photo.jpg');
    expect($adder->defaultSanitizer('photo.png'))->toEqual('photo.png');
});

it('rejects files without an extension when an allowlist is configured', function () {
    config()->set('media-library.allowed_extensions', ['jpg']);

    $adder = app(FileAdder::class);

    $adder->defaultSanitizer('Makefile');
})->throws(FileNameNotAllowed::class);

it('rejects all uploads when allowed_extensions is explicitly set to an empty array', function () {
    config()->set('media-library.allowed_extensions', []);

    $adder = app(FileAdder::class);

    $adder->defaultSanitizer('photo.jpg');
})->throws(FileNameNotAllowed::class);

it('cleans up base64 temporary files when FileAdder is destroyed before toMediaCollection', function () {
    $adder = app(FileAdder::class);
    $adder->setFileFromBase64('data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

    $reflection = new ReflectionProperty($adder, 'pathToFile');
    $reflection->setAccessible(true);
    $tmpPath = $reflection->getValue($adder);

    expect(is_file($tmpPath))->toBeTrue();

    unset($adder);

    expect(is_file($tmpPath))->toBeFalse();
});
