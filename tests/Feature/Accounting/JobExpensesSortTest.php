<?php

namespace Tests\Feature\Accounting;

/** The Job Expenses list sorted by Job ID, ascending or descending. */
class JobExpensesSortTest extends AccountingTestCase
{
    use BuildsMoneyIn;

    private function jobs(array $query = []): array
    {
        $own = ['AMS-0010', 'AMS-0009', 'AMS-0100', 'Null', 'AMS-0001 , AMS-0002'];

        return $this->get(route('crm.vendor_purchases.jobs', $query))->assertOk()->viewData('jobGroups')->pluck('job_id')->intersect($own)->values()->all();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $vendor = $this->createVendor('Job Vendor');
        foreach (['AMS-0010', 'AMS-0009', 'AMS-0100', 'Null', 'AMS-0001 , AMS-0002'] as $i => $job) {
            $this->post(route('crm.vendor_purchases.store'), [
                'vendor_id' => $vendor->id, 'purchase_date' => '2026-10-' . (10 + $i), 'job_id' => $job, 'payment_status' => 'Unpaid', 'currency' => 'AED',
                'items' => [['category' => 'Paper', 'item_name' => 'Board', 'quantity' => 1, 'unit_price' => 100]],
            ])->assertSessionHasNoErrors();
        }
    }

    public function test_job_ids_sort_ascending_by_default_by_their_number(): void
    {
        $this->assertSame(['AMS-0001 , AMS-0002', 'AMS-0009', 'AMS-0010', 'AMS-0100', 'Null'], $this->jobs());
    }

    public function test_job_ids_sort_descending_with_other_ids_still_last(): void
    {
        $this->assertSame(['AMS-0100', 'AMS-0010', 'AMS-0009', 'AMS-0001 , AMS-0002', 'Null'], $this->jobs(['dir' => 'desc']));
    }

    public function test_the_header_switches_direction_and_keeps_the_search(): void
    {
        $this->get(route('crm.vendor_purchases.jobs'))->assertOk()
            ->assertSee('href="' . e(route('crm.vendor_purchases.jobs', ['dir' => 'desc'])) . '"', false);
        $this->get(route('crm.vendor_purchases.jobs', ['dir' => 'desc', 'search' => 'AMS-00']))->assertOk()
            ->assertSee('href="' . e(route('crm.vendor_purchases.jobs', ['search' => 'AMS-00', 'dir' => 'asc'])) . '"', false)
            ->assertSee('name="dir" value="desc"', false);
        $this->assertSame(['AMS-0010', 'AMS-0009', 'AMS-0001 , AMS-0002'], $this->jobs(['dir' => 'desc', 'search' => 'AMS-00']));
    }
}
