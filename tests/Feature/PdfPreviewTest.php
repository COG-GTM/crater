<?php

use Crater\Models\Estimate;
use Crater\Models\EstimateItem;
use Crater\Models\Invoice;
use Crater\Models\InvoiceItem;
use Crater\Models\Payment;
use Crater\Models\User;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\get;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $user = User::find(1);
    $this->withHeaders(['company' => $user->companies()->first()->id]);
    Sanctum::actingAs($user, ['*']);
});

test('invoice pdf template renders invoice details and items', function (string $template) {
    $invoice = Invoice::factory()->create(['template_name' => $template, 'notes' => 'Thanks for your business']);
    $item = InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'name' => 'Website redesign']);

    get('/invoices/pdf/'.$invoice->unique_hash.'?preview=1')
        ->assertOk()
        ->assertViewIs("app.pdf.invoice.{$template}")
        ->assertSee($invoice->invoice_number)
        ->assertSee($item->name)
        ->assertSee('Thanks for your business');
})->with(['invoice1', 'invoice2', 'invoice3']);

test('estimate pdf template renders estimate details and items', function (string $template) {
    $estimate = Estimate::factory()->create(['template_name' => $template, 'notes' => 'Valid for thirty days']);
    $item = EstimateItem::factory()->create(['estimate_id' => $estimate->id, 'name' => 'Logo design']);

    get('/estimates/pdf/'.$estimate->unique_hash.'?preview=1')
        ->assertOk()
        ->assertViewIs("app.pdf.estimate.{$template}")
        ->assertSee($estimate->estimate_number)
        ->assertSee($item->name)
        ->assertSee('Valid for thirty days');
})->with(['estimate1', 'estimate2', 'estimate3']);

test('invoice pdf groups per item taxes', function () {
    $invoice = Invoice::factory()->create(['tax_per_item' => 'YES']);
    $item = InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);
    $taxType = \Crater\Models\TaxType::factory()->create(['name' => 'Service Tax', 'percent' => 10]);
    \Crater\Models\Tax::factory()->count(2)->create([
        'invoice_item_id' => $item->id,
        'tax_type_id' => $taxType->id,
        'name' => 'Service Tax',
        'percent' => 10,
        'amount' => 500,
    ]);

    $response = get('/invoices/pdf/'.$invoice->unique_hash.'?preview=1')->assertOk();

    $taxes = $response->viewData('taxes');
    expect($taxes)->toHaveCount(1);
    expect((int) $taxes->first()->amount)->toBe(1000);
    $response->assertSee('Service Tax (10%)');
});

test('payment pdf renders payment details', function () {
    $payment = Payment::factory()->create(['notes' => 'Paid by bank transfer']);

    get('/payments/pdf/'.$payment->unique_hash.'?preview=1')
        ->assertOk()
        ->assertViewIs('app.pdf.payment.payment')
        ->assertSee($payment->payment_number)
        ->assertSee($payment->paymentMethod->name)
        ->assertSee('Paid by bank transfer');
});
