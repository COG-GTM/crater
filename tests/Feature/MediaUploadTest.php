<?php

use Crater\Media\Exceptions\FileNameNotAllowed;
use Crater\Media\Models\Media;
use Crater\Models\Expense;
use Crater\Models\Invoice;
use Crater\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use function Pest\Laravel\postJson;

function samplePngBase64(): string
{
    return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
}

beforeEach(function () {
    Storage::fake('public');
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $user = User::find(1);
    $this->withHeaders([
        'company' => $user->companies()->first()->id,
    ]);
    Sanctum::actingAs($user, ['*']);
});

test('expense receipt can be uploaded from base64, retrieved, cleared, and deleted with model', function () {
    $expense = Expense::factory()->create();

    postJson("api/v1/expenses/{$expense->id}/upload/receipts", [
        'attachment_receipt' => json_encode([
            'name' => 'receipt.png',
            'data' => samplePngBase64(),
        ]),
    ])->assertOk();

    $media = $expense->fresh()->getFirstMedia('receipts');

    expect($media)->toBeInstanceOf(Media::class);
    expect($media->file_name)->toEqual('receipt.png');
    expect($media->type)->toEqual('image');
    expect($expense->fresh()->receipt_url['type'])->toEqual('image');
    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());

    $relativePath = $media->getPathRelativeToRoot();
    $expense->clearMediaCollection('receipts');

    expect($expense->fresh()->getFirstMedia('receipts'))->toBeNull();
    Storage::disk('public')->assertMissing($relativePath);
});

test('expense receipt can be added from an uploaded file', function () {
    $expense = Expense::factory()->create();
    $file = UploadedFile::fake()->image('scan.png');

    $media = $expense->addMedia($file)->toMediaCollection('receipts');

    expect($media->file_name)->toEqual('scan.png');
    expect($media->collection_name)->toEqual('receipts');
    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
});

test('custom path generator places invoice media under Invoices directory', function () {
    $invoice = Invoice::factory()->create();
    $tmp = tempnam(sys_get_temp_dir(), 'crater-pdf-');
    file_put_contents($tmp, '%PDF-1.4 test');

    try {
        $media = $invoice->addMedia($tmp)
            ->withCustomProperties(['file_disk_id' => 1])
            ->usingFileName('INV-0001.pdf')
            ->toMediaCollection('invoice', 'public');

        expect($media->getPathRelativeToRoot())->toEqual('Invoices/INV-0001.pdf');
        expect($media->custom_properties)->toEqual(['file_disk_id' => 1]);
        expect($media->type)->toEqual('pdf');
        Storage::disk('public')->assertExists('Invoices/INV-0001.pdf');
    } finally {
        @unlink($tmp);
    }
});

test('malicious double-extension and executable filenames are rejected on base64 media upload', function (string $badName) {
    $expense = Expense::factory()->create();

    expect(function () use ($expense, $badName) {
        $expense->addMediaFromBase64(samplePngBase64())
            ->usingFileName($badName)
            ->toMediaCollection('receipts');
    })->toThrow(FileNameNotAllowed::class);

    expect($expense->fresh()->getFirstMedia('receipts'))->toBeNull();
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([
    'shell.php.jpg',
    'shell.PHP.png',
    'shell.php6',
    'shell.shtml',
    '.htaccess',
]);

test('deleting a model whose media references an unconfigured disk does not fail', function () {
    $invoice = Invoice::factory()->create();

    $invoice->media()->create([
        'collection_name' => 'invoice',
        'name' => 'INV-OLD',
        'file_name' => 'INV-OLD.pdf',
        'mime_type' => 'application/pdf',
        'disk' => 'temp_previous_driver',
        'conversions_disk' => 'temp_previous_driver',
        'size' => 128,
        'manipulations' => [],
        'custom_properties' => [],
        'responsive_images' => [],
    ]);

    expect($invoice->delete())->toBeTrue();
    expect(Invoice::find($invoice->id))->toBeNull();
    expect(Media::where('model_id', $invoice->id)->count())->toEqual(0);
});

test('failed storage resolution does not leave an orphaned media record', function () {
    $expense = Expense::factory()->create();

    expect(function () use ($expense) {
        $expense->addMediaFromBase64(samplePngBase64())
            ->usingFileName('receipt.png')
            ->toMediaCollection('receipts', 'unconfigured_disk');
    })->toThrow(InvalidArgumentException::class);

    expect($expense->fresh()->getFirstMedia('receipts'))->toBeNull();
});
