<?php

namespace Tests\Feature\Accounting;

use App\DemandRequest;

/** On the Demand Requests page, clicking a summary card lists the requests behind its figure. */
class DemandRequestCardsTest extends AccountingTestCase
{
    private function demand(int $no, string $status, string $payBy, float $estimate, float $paid = 0): DemandRequest
    {
        $demand = DemandRequest::create(['workspace_id' => $this->workspace->id, 'created_by' => $this->admin->id, 'request_no' => $no,
            'request_date' => '2026-10-' . (10 + $no), 'requested_by' => 'Tester', 'priority' => 'Normal', 'status' => $status, 'estimated_total' => $estimate]);
        $item = $demand->items()->create(['category' => 'Consumable', 'description' => 'Item ' . $no, 'qty' => '1', 'estimated_price' => $estimate,
            'estimated_total' => $estimate, 'pay_by' => $payBy, 'position' => 1]);
        if ($paid > 0) {
            $demand->payments()->create(['item_id' => $item->id, 'category' => 'Consumable', 'pay_type' => $payBy === 'Company' ? 'Direct' : 'Account',
                'amount' => $paid, 'method' => 'Cash', 'paid_at' => '2026-10-20', 'created_by' => $this->admin->id]);
        }

        return $demand;
    }

    private function listed(array $query = []): array
    {
        $response = $this->get(route('crm.demand_requests.index', $query))->assertOk();

        return [collect($response->viewData('requests')->items())->pluck('request_no')->sort()->values()->all(), $response];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->demand(1, 'Submitted', 'Company', 100);        // waiting: only an estimate
        $this->demand(2, 'Completed', 'Company', 200, 150);   // company paid 50 less than requested
        $this->demand(3, 'Completed', 'Account', 80, 100);    // the account paid 20 more
        $this->demand(4, 'Approved', 'Account', 50);          // the account still has 50 to spend
    }

    public function test_each_card_lists_the_requests_behind_its_figure(): void
    {
        $this->assertSame([1, 2, 3, 4], $this->listed()[0]);
        $this->assertSame([1, 2, 3, 4], $this->listed(['card' => 'estimated'])[0]);
        $this->assertSame([2, 3], $this->listed(['card' => 'paid'])[0]);
        $this->assertSame([3, 4], $this->listed(['card' => 'account'])[0]);
        $this->assertSame([2], $this->listed(['card' => 'company'])[0]);
        $this->assertSame([3], $this->listed(['card' => 'cash'])[0], 'only completed requests count in cash in hand');
    }

    public function test_the_rows_add_up_to_the_card_and_the_figures_do_not_change(): void
    {
        [, $all] = $this->listed();
        $summary = $all->viewData('summary');
        [, $paid] = $this->listed(['card' => 'paid']);
        $this->assertSame($summary, $paid->viewData('summary'), 'the cards keep their figures while one is open');
        $this->assertMoney($summary['paid'], collect($paid->viewData('requests')->items())->sum(fn ($d) => $d->paidTotal()));
        [, $account] = $this->listed(['card' => 'account']);
        $this->assertMoney($summary['account_out'], collect($account->viewData('requests')->items())->sum(fn ($d) => $d->accountOutstanding()));
        [, $company] = $this->listed(['card' => 'company']);
        $this->assertMoney($summary['company_out'], collect($company->viewData('requests')->items())->sum(fn ($d) => $d->companyOutstanding()));
    }

    public function test_a_card_combines_with_the_other_filters_and_can_be_closed(): void
    {
        $this->assertSame([2], $this->listed(['card' => 'paid', 'search' => '#002'])[0]);
        $this->assertSame([4], $this->listed(['card' => 'account', 'status' => 'Approved'])[0]);
        $this->assertSame([1, 2, 3, 4], $this->listed(['card' => 'nonsense'])[0]);

        [, $response] = $this->listed(['card' => 'paid']);
        $response->assertSee('behind <b>Total Paid</b>', false)
            ->assertSee('href="' . e(route('crm.demand_requests.index')) . '"', false)
            ->assertSee('name="card" value="paid"', false);
    }
}
