<?php

use Crater\Models\Expense;
use Crater\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

use Spatie\MediaLibrary\MediaCollections\Exceptions\FileNameNotAllowed;

beforeEach(function () {
    Storage::fake('public');
    config(['media-library.disk_name' => 'public']);

    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $user = User::find(1);
    $this->withHeaders([
        'company' => $user->companies()->first()->id,
    ]);
    Sanctum::actingAs($user, ['*']);
});

function sampleBase64Png(): string
{
    return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
}

test('expense receipt upload rejects double-extension and executable filenames (GHSA-3ggm-c5m7-hfv5)', function (string $maliciousName) {
    $expense = Expense::factory()->create();

    $response = postJson("api/v1/expenses/{$expense->id}/upload/receipts", [
        'attachment_receipt' => json_encode([
            'name' => $maliciousName,
            'data' => sampleBase64Png(),
        ]),
    ]);

    expect($response->exception)->toBeInstanceOf(FileNameNotAllowed::class);
    expect($expense->fresh()->getMedia('receipts'))->toHaveCount(0);
})->with([
    'double extension php.jpg' => ['shell.php.jpg'],
    'uppercase double extension PHP.png' => ['shell.PHP.png'],
    'php6 extension' => ['payload.php6'],
    'shtml extension' => ['payload.shtml'],
    'htaccess file' => ['.htaccess'],
]);

test('expense receipt upload accepts legitimate image filename and persists media record', function () {
    $expense = Expense::factory()->create();

    postJson("api/v1/expenses/{$expense->id}/upload/receipts", [
        'attachment_receipt' => json_encode([
            'name' => 'receipt.png',
            'data' => sampleBase64Png(),
        ]),
    ])->assertOk();

    $media = $expense->fresh()->getFirstMedia('receipts');
    expect($media)->not->toBeNull();
    expect($media->file_name)->toBe('receipt.png');
});

test('creating expense with multipart double-extension receipt is blocked by media library', function () {
    $payload = Expense::factory()->raw([
        'amount' => 150,
        'exchange_rate' => 1,
        'base_amount' => 150,
        'attachment_receipt' => UploadedFile::fake()->image('shell.php.jpg'),
    ]);

    $response = post('api/v1/expenses', $payload, ['Accept' => 'application/json']);

    expect($response->exception)->toBeInstanceOf(FileNameNotAllowed::class);
    $this->assertDatabaseCount('media', 0);
});

test('creating expense with valid multipart receipt succeeds', function () {
    $payload = Expense::factory()->raw([
        'amount' => 150,
        'exchange_rate' => 1,
        'base_amount' => 150,
        'attachment_receipt' => UploadedFile::fake()->image('receipt.jpg'),
    ]);

    post('api/v1/expenses', $payload, ['Accept' => 'application/json'])->assertStatus(201);

    $this->assertDatabaseHas('media', [
        'collection_name' => 'receipts',
        'file_name' => 'receipt.jpg',
    ]);
});

test('company logo upload rejects double-extension filename and accepts valid png', function () {
    $badResponse = postJson('api/v1/company/upload-logo', [
        'company_logo' => json_encode([
            'name' => 'logo.php.png',
            'data' => sampleBase64Png(),
        ]),
    ]);

    expect($badResponse->exception)->toBeInstanceOf(FileNameNotAllowed::class);
    $this->assertDatabaseCount('media', 0);

    postJson('api/v1/company/upload-logo', [
        'company_logo' => json_encode([
            'name' => 'logo.png',
            'data' => sampleBase64Png(),
        ]),
    ])->assertOk();

    $this->assertDatabaseHas('media', [
        'collection_name' => 'logo',
        'file_name' => 'logo.png',
    ]);
});

test('sanctum personal access token creation works with expires_at column', function () {
    $user = User::find(1);
    $token = $user->createToken('security-test-token', ['*'], now()->addDay());

    expect($token->plainTextToken)->not->toBeEmpty();
    $this->assertDatabaseHas('personal_access_tokens', [
        'name' => 'security-test-token',
    ]);
});

test('app view renders built vite asset bundle', function () {
    $response = $this->followingRedirects()->get('/');

    $response->assertOk();
    $response->assertSee('/build/assets/main.', false);
});
