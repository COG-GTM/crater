<?php

use Crater\Models\Expense;
use Crater\Models\ExpenseCategory;
use Crater\Models\Invoice;
use Crater\Models\InvoiceItem;
use Crater\Models\User;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\get;

beforeEach(function () {
    Artisan::call('db:seed', ['--class' => 'DatabaseSeeder', '--force' => true]);
    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);

    $user = User::find(1);
    $this->company = $user->companies()->first();
    $this->withHeaders(['company' => $this->company->id]);
    Sanctum::actingAs($user, ['*']);

    $this->query = '?from_date=2021-01-01&to_date=2021-12-31&preview=1';
});

test('sales by customer report lists invoices in range with totals', function () {
    $invoice = Invoice::factory()->create(['invoice_date' => '2021-05-10', 'base_total' => 1500]);
    $outside = Invoice::factory()->create(['invoice_date' => '2020-05-10']);

    $response = get('/reports/sales/customers/'.$this->company->unique_hash.$this->query)
        ->assertOk()
        ->assertViewIs('app.pdf.reports.sales-customers')
        ->assertSee($this->company->name)
        ->assertSee($invoice->customer->name)
        ->assertSee($invoice->invoice_number)
        ->assertDontSee($outside->invoice_number);

    expect((int) $response->viewData('totalAmount'))->toBe(1500);
});

test('sales by item report sums sold items in range', function () {
    $invoice = Invoice::factory()->create(['invoice_date' => '2021-03-01']);
    InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'name' => 'Consulting hour', 'base_total' => 700]);

    $response = get('/reports/sales/items/'.$this->company->unique_hash.$this->query)
        ->assertOk()
        ->assertViewIs('app.pdf.reports.sales-items')
        ->assertSee('Consulting hour');

    expect((int) $response->viewData('totalAmount'))->toBe(700);
});

test('expenses report groups expenses by category', function () {
    $category = ExpenseCategory::factory()->create(['name' => 'Office rent']);
    Expense::factory()->create(['expense_category_id' => $category->id, 'expense_date' => '2021-02-01', 'base_amount' => 400]);

    $response = get('/reports/expenses/'.$this->company->unique_hash.$this->query)
        ->assertOk()
        ->assertViewIs('app.pdf.reports.expenses')
        ->assertSee('Office rent');

    expect((int) $response->viewData('totalExpense'))->toBe(400);
});

test('profit and loss report shows expense categories', function () {
    $category = ExpenseCategory::factory()->create(['name' => 'Travel']);
    Expense::factory()->create(['expense_category_id' => $category->id, 'expense_date' => '2021-02-01', 'base_amount' => 300]);

    get('/reports/profit-loss/'.$this->company->unique_hash.$this->query)
        ->assertOk()
        ->assertViewIs('app.pdf.reports.profit-loss')
        ->assertSee($this->company->name)
        ->assertSee('Travel');
});

test('tax summary report renders for the company', function () {
    get('/reports/tax-summary/'.$this->company->unique_hash.$this->query)
        ->assertOk()
        ->assertViewIs('app.pdf.reports.tax-summary')
        ->assertSee($this->company->name);
});
