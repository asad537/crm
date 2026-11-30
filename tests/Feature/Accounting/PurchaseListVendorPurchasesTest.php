<?php

namespace Tests\Feature\Accounting;

use App\VendorPurchase;

/** Purchases entered on a vendor's page (Vendor Purchases) also show in the Purchase Invoices list, by date. */
class PurchaseListVendorPurchasesTest extends AccountingTestCase
{
    use BuildsMoneyIn;

    private function list(array $query = []): array
    {
        $response = $this->get(route('crm.purchase_invoices.index', $query))->assertOk();

        return [collect($response->viewData('entries')->items()), $response->viewData('totals'), $response];
    }

    private function vendorPurchase($vendor, string $date, string $number, float $total, array $extra = []): VendorPurchase
    {
        $this->post(route('crm.vendor_purchases.store'), array_merge([
            'vendor_id' => $vendor->id, 'purchase_date' => $date, 'invoice_number' => $number, 'payment_status' => 'Unpaid', 'currency' => 'AED',
            'items' => [['category' => 'Paper', 'item_name' => 'Board ' . $number, 'quantity' => 1, 'unit_price' => $total]],
        ], $extra))->assertSessionHasNoErrors();

        return VendorPurchase::where('invoice_number', $number)->firstOrFail();
    }

    public function test_both_kinds_show_together_newest_first_with_their_own_links(): void
    {
        $paperCo = $this->createVendor('Paper Co');
        $inkCo = $this->createVendor('Ink Co');
        $old = $this->vendorPurchase($paperCo, '2026-10-01', 'VP-OLD', 100);
        $bill = $this->createPurchaseInvoice($inkCo, [['Ink', 'Ink', 1, 300]], ['issue_date' => '2026-10-05']);
        $new = $this->vendorPurchase($inkCo, '2026-10-09', 'VP-NEW', 200);

        [$rows, $totals] = $this->list();
        $this->assertSame(['VP-NEW', $bill->number, 'VP-OLD'], $rows->pluck('number')->all());
        $this->assertSame(['vendor', 'invoice', 'vendor'], $rows->pluck('kind')->all());
        $this->assertSame(['Ink Co', 'Ink Co', 'Paper Co'], $rows->pluck('vendor_name')->all());
        $this->assertMoney(600, $totals['invoiced']);
        $this->assertSame([1, 2], [$totals['invoice_count'], $totals['vendor_count']]);

        $this->assertSame(route('crm.vendor_purchases.edit', $new->id), $rows[0]->edit_url, 'a vendor purchase is edited where it was entered');
        $this->assertSame(route('crm.vendor_purchases.index', ['vendor_id' => $inkCo->id, 'search' => 'VP-NEW']), $rows[0]->view_url);
        $this->assertSame(route('crm.purchase_invoices.show', $bill->id), $rows[1]->view_url);
        $this->assertSame('Board VP-OLD', $rows[2]->description);
        $this->assertNotNull($old->id);
    }

    public function test_filters_work_on_both_kinds(): void
    {
        $paperCo = $this->createVendor('Paper Co');
        $inkCo = $this->createVendor('Ink Co');
        $this->vendorPurchase($paperCo, '2026-10-01', 'VP-1', 100);
        $paid = $this->vendorPurchase($paperCo, '2026-10-03', 'VP-2', 50, ['paid_amount' => 50, 'payment_status' => 'Paid', 'payment_method' => 'Cash']);
        $bill = $this->createPurchaseInvoice($inkCo, [['Ink', 'Ink', 1, 300]], ['issue_date' => '2026-10-05']);

        $this->assertSame(['VP-2', 'VP-1'], $this->list(['type' => 'vendor'])[0]->pluck('number')->all());
        $this->assertSame([$bill->number], $this->list(['type' => 'invoice'])[0]->pluck('number')->all());
        $this->assertSame([$bill->number], $this->list(['vendor' => 'Ink Co'])[0]->pluck('number')->all());
        $this->assertSame(['VP-2', 'VP-1'], $this->list(['date_from' => '2026-10-01', 'date_to' => '2026-10-04'])[0]->pluck('number')->all());
        $this->assertSame(['VP-2'], $this->list(['status' => 'paid'])[0]->pluck('number')->all());
        $this->assertSame(['VP-1'], $this->list(['search' => 'Board VP-1'])[0]->pluck('number')->all(), 'search looks at the items too');
        $this->assertSame('paid', $this->list(['search' => 'VP-2'])[0][0]->status);
        $this->assertNotNull($paid->id);
    }

    public function test_an_unpaid_vendor_purchase_past_its_due_date_is_overdue(): void
    {
        $vendor = $this->createVendor('Late Co');
        $this->vendorPurchase($vendor, '2026-09-01', 'VP-LATE', 120, ['due_date' => '2026-09-15']);
        $this->vendorPurchase($vendor, '2026-10-20', 'VP-SOON', 80, ['due_date' => '2026-11-30']);

        [$rows, $totals] = $this->list();
        $this->assertSame(['unpaid', 'overdue'], $rows->pluck('status')->all());
        $this->assertMoney(120, $totals['overdue']);
        $this->assertSame(1, $totals['overdue_count']);
        $this->assertSame(['VP-LATE'], $this->list(['status' => 'overdue'])[0]->pluck('number')->all());
    }

    public function test_the_page_shows_the_type_column_and_filter(): void
    {
        $this->vendorPurchase($this->createVendor('Paper Co'), '2026-10-01', 'VP-1', 100);
        [, , $response] = $this->list();
        $response->assertSee('Vendor Purchase')->assertSee('name="type"', false)->assertSee('VP-1');
    }

    public function test_the_chart_of_accounts_lines_open_the_purchase_invoices_only(): void
    {
        $lines = collect($this->get(route('crm.chart_of_accounts.index'))->assertOk()->viewData('chart')['groups'])->pluck('accounts')->flatten(1);
        $this->assertStringContainsString('type=invoice', $lines->firstWhere(0, 'Purchase Invoices Payable')[2]);
        $this->assertStringContainsString('type=invoice', $lines->firstWhere(0, 'Advances to Vendors (paid more than billed)')[2]);
    }
}
