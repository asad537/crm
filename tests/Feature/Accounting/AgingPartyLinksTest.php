<?php

namespace Tests\Feature\Accounting;

/** From Chart of Accounts to the aging reports, each vendor / customer row opens that party's ledger or statement. */
class AgingPartyLinksTest extends AccountingTestCase
{
    use BuildsMoneyIn;

    public function test_payables_vendor_rows_open_the_vendor_ledger(): void
    {
        $vendor = $this->createVendor('Link Vendor');
        $this->createPurchaseInvoice($vendor, [['Board', 'Paper', 1, 400]]);
        $ledgerUrl = route('crm.vendor_purchases.index', ['vendor_id' => $vendor->id]);

        $response = $this->get(route('crm.financial_reports.index', ['report' => 'payables']))->assertOk();
        $tables = $response->viewData('report')['tables'];
        $this->assertSame(['text' => 'Link Vendor', 'url' => $ledgerUrl], $tables[0]['rows'][0][0], 'By Vendor');
        $this->assertSame(['text' => 'Link Vendor', 'url' => $ledgerUrl], $tables[1]['rows'][0][1], 'Open Items');
        $response->assertSee('href="' . e($ledgerUrl) . '"', false);

        $ledger = $this->get($ledgerUrl)->assertOk()->viewData('ledger');
        $this->assertCount(1, $ledger->items());
        $this->assertMoney(400, $ledger->items()[0]->balance);
    }

    public function test_receivables_customer_rows_open_the_customer_statement_for_the_same_period(): void
    {
        $this->createSale($this->createCustomer('Quiet Customer'), ['unit_price' => 900]);   // owes the most, so the statement's default
        $this->createSale($this->createCustomer('Link & Co Customer'), ['unit_price' => 50]);

        $report = $this->report('receivables', '2026-01-01', '2026-10-26');
        $cell = collect($report['tables'][0]['rows'])->first(fn ($r) => $r[0]['text'] === 'Link & Co Customer')[0];
        $this->assertSame(route('crm.financial_reports.index', ['report' => 'customer-statement', 'customer' => 'Link & Co Customer',
            'period' => 'custom', 'date_from' => '2026-01-01', 'date_to' => '2026-10-26']), $cell['url']);

        $statement = $this->get($cell['url'])->assertOk()->viewData('report');
        $this->assertSame('Link & Co Customer', $statement['filters'][0]['value'], 'the clicked customer, not the default one');
        $this->assertMoney(500, $this->cards($statement)['Balance Due']);
    }

    public function test_exports_keep_plain_names(): void
    {
        $vendor = $this->createVendor('Export Vendor');
        $this->createPurchaseInvoice($vendor, [['Board', 'Paper', 1, 400]]);

        $excel = $this->get(route('crm.financial_reports.export', ['report' => 'payables', 'format' => 'excel']))->assertOk();
        $excel->assertSee('Export Vendor');
        $this->assertStringNotContainsString('vendor_id=' . $vendor->id, $excel->getContent());
    }

    public function test_the_purchase_invoices_list_links_the_supplier_to_its_ledger(): void
    {
        $vendor = $this->createVendor('List Vendor');
        $this->createPurchaseInvoice($vendor, [['Board', 'Paper', 1, 400]]);

        $this->get(route('crm.purchase_invoices.index'))->assertOk()
            ->assertSee('href="' . e(route('crm.vendor_purchases.index', ['vendor_id' => $vendor->id])) . '"', false);
    }
}
