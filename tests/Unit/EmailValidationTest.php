<?php

use Illuminate\Support\Facades\Validator;

it('rejects email addresses containing CR or LF characters (GHSA-5vg9-5847-vvmq)', function (string $maliciousEmail) {
    $validator = Validator::make(
        ['email' => $maliciousEmail],
        ['email' => 'email']
    );

    expect($validator->fails())->toBeTrue();
})->with([
    'crlf header injection in quoted local part' => ['"test'."\r\n".'Bcc:attacker@example.com"@example.com'],
    'lf in quoted local part' => ['"test'."\n".'user"@example.com'],
    'cr in quoted local part' => ['"test'."\r".'user"@example.com'],
    'trailing newline' => ["user@example.com\n"],
]);

it('accepts valid email addresses', function () {
    $validator = Validator::make(
        ['email' => 'billing@example.com'],
        ['email' => 'email']
    );

    expect($validator->passes())->toBeTrue();
});
