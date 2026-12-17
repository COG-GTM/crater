<?php

use Crater\Models\Invoice;
use Crater\Models\Setting;
use Crater\Models\User;
use Crater\Space\TimeZones;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
});

test('ping reports a self hosted crater instance', function () {
    getJson('api/ping')
        ->assertOk()
        ->assertExactJson(['success' => 'crater-self-hosted']);
});

test('app version endpoint returns the stored version', function () {
    Setting::setSetting('version', '6.0.6');

    getJson('api/v1/app/version')
        ->assertOk()
        ->assertExactJson(['version' => '6.0.6']);
});

test('countries endpoint is public and lists every seeded country', function () {
    getJson('api/v1/countries')
        ->assertOk()
        ->assertJsonCount(246, 'data')
        ->assertJsonFragment(['code' => 'US', 'name' => 'United States']);
});

test('admin api routes require authentication', function () {
    getJson('api/v1/currencies')->assertUnauthorized();
    getJson('api/v1/timezones')->assertUnauthorized();
    getJson('api/v1/bootstrap')->assertUnauthorized();
});

test('installation routes are closed once crater is installed', function () {
    getJson('api/v1/installation/wizard-step')->assertRedirect();
});

test('authenticated users can list currencies and time zones', function () {
    $user = User::find(1);
    Sanctum::actingAs($user, ['*']);

    $headers = ['company' => $user->companies()->first()->id];

    getJson('api/v1/currencies', $headers)
        ->assertOk()
        ->assertJsonCount(72, 'data')
        ->assertJsonFragment(['code' => 'USD', 'symbol' => '$']);

    getJson('api/v1/timezones', $headers)
        ->assertOk()
        ->assertExactJson(['time_zones' => TimeZones::get_list()]);
});

test('pdf and report endpoints reject guests', function () {
    $invoice = Invoice::factory()->create();
    $hash = User::find(1)->companies()->first()->unique_hash;

    get('/invoices/pdf/'.$invoice->unique_hash.'?preview=1')->assertRedirect('/login');
    getJson('/reports/tax-summary/'.$hash.'?from_date=2021-01-01&to_date=2021-12-31&preview=1')->assertUnauthorized();
});
