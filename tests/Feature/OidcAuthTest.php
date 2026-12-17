<?php

use Crater\Models\User;
use Crater\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use function Pest\Laravel\getJson;
use phpseclib3\Crypt\RSA;

function oidc_b64url(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function oidc_token(array $claims, array $header = []): string
{
    $header = array_merge(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => 'test-key'], $header);
    $payload = oidc_b64url(json_encode($header)).'.'.oidc_b64url(json_encode($claims));

    if ($header['alg'] === 'HS256') {
        return $payload.'.'.oidc_b64url(hash_hmac('sha256', $payload, config('oidc.client_secret'), true));
    }

    $signature = test()->oidcKey->withPadding(RSA::SIGNATURE_PKCS1)->withHash('sha256')->sign($payload);

    return $payload.'.'.oidc_b64url($signature);
}

function oidc_claims(array $overrides = []): array
{
    return array_merge([
        'iss' => 'https://idp.example.test',
        'aud' => 'crater-client',
        'sub' => 'user-1',
        'email' => User::find(1)->email,
        'email_verified' => true,
        'iat' => time(),
        'exp' => time() + 300,
    ], $overrides);
}

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
    (new AppServiceProvider(app()))->addMenus();

    config([
        'oidc.issuer' => 'https://idp.example.test',
        'oidc.client_id' => 'crater-client',
        'oidc.client_secret' => 'test-only-client-secret',
    ]);

    $this->oidcKey = RSA::createKey(2048);

    $jwk = json_decode($this->oidcKey->getPublicKey()->toString('JWK'), true)['keys'][0];
    $jwk += ['kid' => 'test-key', 'use' => 'sig', 'alg' => 'RS256'];

    Cache::put('oidc.'.sha1('https://idp.example.test/.well-known/openid-configuration'), json_encode([
        'issuer' => 'https://idp.example.test',
        'jwks_uri' => 'https://idp.example.test/jwks',
    ]));
    Cache::put('oidc.'.sha1('https://idp.example.test/jwks'), json_encode(['keys' => [$jwk]]));

    $this->withHeaders(['company' => User::find(1)->companies()->first()->id]);
});

test('bootstrap returns the user from a valid OIDC access token', function () {
    getJson('/api/v1/bootstrap', ['Authorization' => 'Bearer '.oidc_token(oidc_claims())])
        ->assertOk()
        ->assertJsonPath('current_user.email', User::find(1)->email);
});

test('rejects an expired OIDC access token', function () {
    getJson('/api/v1/bootstrap', ['Authorization' => 'Bearer '.oidc_token(oidc_claims(['exp' => time() - 3600]))])
        ->assertUnauthorized();
});

test('rejects an OIDC access token for another audience', function () {
    getJson('/api/v1/bootstrap', ['Authorization' => 'Bearer '.oidc_token(oidc_claims(['aud' => 'other-client']))])
        ->assertUnauthorized();
});

test('rejects an OIDC access token with an unverified email', function () {
    getJson('/api/v1/bootstrap', ['Authorization' => 'Bearer '.oidc_token(oidc_claims(['email_verified' => false]))])
        ->assertUnauthorized();
});

test('rejects an HMAC signed token', function () {
    getJson('/api/v1/bootstrap', ['Authorization' => 'Bearer '.oidc_token(oidc_claims(), ['alg' => 'HS256'])])
        ->assertUnauthorized();
});

test('rejects a token signed by an unknown key', function () {
    $token = oidc_token(oidc_claims());
    $this->oidcKey = RSA::createKey(2048);
    [$header, $payload] = explode('.', $token);
    $forged = oidc_token(json_decode(base64_decode(strtr($payload, '-_', '+/')), true));

    getJson('/api/v1/bootstrap', ['Authorization' => 'Bearer '.$forged])
        ->assertUnauthorized();
});

test('rejects HTTP Basic credentials', function () {
    getJson('/api/v1/bootstrap', ['Authorization' => 'Basic '.base64_encode(User::find(1)->email.':crater@123')])
        ->assertUnauthorized();
});

test('refetches the JWKS when the provider rotates its signing key', function () {
    $this->oidcKey = RSA::createKey(2048);
    $jwk = json_decode($this->oidcKey->getPublicKey()->toString('JWK'), true)['keys'][0];
    $jwk += ['kid' => 'rotated-key', 'use' => 'sig', 'alg' => 'RS256'];

    Http::fake(['https://idp.example.test/jwks' => Http::response(['keys' => [$jwk]])]);

    getJson('/api/v1/bootstrap', ['Authorization' => 'Bearer '.oidc_token(oidc_claims(), ['kid' => 'rotated-key'])])
        ->assertOk()
        ->assertJsonPath('current_user.email', User::find(1)->email);
});

test('keeps the cached signing keys when a JWKS refresh fails', function () {
    $key = $this->oidcKey;
    $this->oidcKey = RSA::createKey(2048);

    Http::fake(['https://idp.example.test/jwks' => Http::response('unavailable', 503)]);

    getJson('/api/v1/bootstrap', ['Authorization' => 'Bearer '.oidc_token(oidc_claims(), ['kid' => 'unknown-key'])])
        ->assertUnauthorized();

    $this->oidcKey = $key;

    getJson('/api/v1/bootstrap', ['Authorization' => 'Bearer '.oidc_token(oidc_claims())])
        ->assertOk();
});

test('does not cache a malformed JWKS response', function () {
    $key = 'oidc.'.sha1('https://idp.example.test/jwks');
    Cache::forget($key);

    Http::fake(['https://idp.example.test/jwks' => Http::response('<html>maintenance</html>')]);

    getJson('/api/v1/bootstrap', ['Authorization' => 'Bearer '.oidc_token(oidc_claims())])
        ->assertUnauthorized();

    expect(Cache::has($key))->toBeFalse();
});
