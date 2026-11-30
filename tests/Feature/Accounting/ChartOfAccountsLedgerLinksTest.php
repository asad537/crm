<?php

namespace Tests\Feature\Accounting;

use App\CrmEmployee;
use App\CrmPayrollLine;
use App\CrmPayrollRun;

/** Inside every Chart of Accounts line, each name opens that party's ledger. */
class ChartOfAccountsLedgerLinksTest extends AccountingTestCase
{
    use BuildsMoneyIn;

    private function href(string $url): string
    {
        return 'href="' . e($url) . '"';
    }

    /** An employee with an approved October sheet (4,000), partly recovered advance of 500, salary paid. */
    private function paidEmployee(): array
    {
        $employee = CrmEmployee::create(['name' => 'Ledger Worker', 'designation' => 'Operator', 'department' => 'Production', 'salary_type' => 'monthly',
            'basic_salary' => 4000, 'payment_method' => 'Cash', 'status' => 'active', 'joining_date' => '2024-01-01']);
        $this->post(route('crm.employees.advances.store', $employee->id), ['amount' => 500, 'given_date' => '2026-10-05', 'method' => 'Cash'])->assertSessionHasNoErrors();
        $this->post(route('crm.payroll.store'), ['period' => '2026-10'])->assertSessionHasNoErrors();
        $run = CrmPayrollRun::where('period', '2026-10')->firstOrFail();
        $line = CrmPayrollLine::where('payroll_run_id', $run->id)->where('employee_id', $employee->id)->firstOrFail();
        $this->put(route('crm.payroll.update', $run->id), ['lines' => [$line->id => ['days_worked' => '', 'absent_days' => '', 'overtime_hours' => '', 'overtime_rate' => '',
            'bonus' => '', 'other_deductions' => '', 'advance_deduction' => 200, 'note' => '']]])->assertSessionHasNoErrors();
        $this->post(route('crm.payroll.approve', $run->id))->assertSessionHasNoErrors();

        return [$employee, $run, $line->fresh()];
    }

    public function test_cost_entries_open_the_vendor_or_employee_ledger(): void
    {
        $vendor = $this->createVendor('Cost Vendor');
        $this->createPurchaseInvoice($vendor, [['Rent bill', 'Rent', 1, 300]], ['issue_date' => '2026-10-10']);
        $this->createExpense(['expense_date' => '2026-10-11', 'category' => 'Rent', 'payee_name' => 'cost vendor ', 'amount' => 70]);
        $this->createExpense(['expense_date' => '2026-10-12', 'category' => 'Rent', 'payee_name' => 'Unknown Landlord', 'amount' => 50]);

        $rent = collect($this->get(route('crm.financial_reports.entries', ['group' => 'opex', 'category' => 'Rent', 'period' => 'custom', 'date_from' => '2026-10-01', 'date_to' => '2026-10-26']))
            ->assertOk()->viewData('report')['tables'][0]['rows'])->map(fn ($r) => $r[1]);
        $ledger = route('crm.vendor_purchases.index', ['vendor_id' => $vendor->id]);
        $this->assertSame($ledger, $rent->firstWhere('text', 'Cost Vendor')['url'], 'purchase invoice');
        $this->assertSame($ledger, $rent->firstWhere('text', 'cost vendor')['url'] ?? $rent->firstWhere('text', 'cost vendor ')['url'], 'a payee typed by hand that is a saved vendor');
        $this->assertSame(route('crm.payments.index', ['party' => 'Unknown Landlord']), $rent->firstWhere('text', 'Unknown Landlord')['url'], 'not a vendor: everything paid to that name');
        $payee = $this->get(route('crm.payments.index', ['party' => 'Unknown Landlord']))->assertOk()->viewData('entries');
        $this->assertCount(1, $payee->items());

        [$employee] = $this->paidEmployee();
        $salaries = $this->get(route('crm.financial_reports.entries', ['group' => 'opex', 'category' => 'Salaries & Wages', 'period' => 'custom', 'date_from' => '2026-10-01', 'date_to' => '2026-10-26']))
            ->assertOk()->viewData('report')['tables'][0]['rows'];
        $this->assertSame(route('crm.employees.show', $employee->id), $salaries[0][1]['url']);
    }

    public function test_income_entries_open_the_customer_statement_and_other_income_opens_the_payers_receipts(): void
    {
        $this->createSale($this->createCustomer('Income Customer'), ['order_date' => '2026-10-10']);
        $report = $this->get(route('crm.financial_reports.entries', ['group' => 'income', 'period' => 'custom', 'date_from' => '2026-10-01', 'date_to' => '2026-10-26']))->assertOk()->viewData('report');
        $this->assertStringContainsString('customer-statement?customer=Income%20Customer', $report['tables'][0]['rows'][0][1]['url']);

        $this->makeDirectReceipt(['receipt_date' => '2026-10-11', 'payer_name' => 'Scrap Buyer', 'amount' => 90, 'category' => 'Scrap Sale']);
        $rows = collect($this->get(route('crm.financial_reports.entries', ['group' => 'income', 'period' => 'custom', 'date_from' => '2026-10-01', 'date_to' => '2026-10-26']))->viewData('report')['tables'][0]['rows']);
        $this->assertSame(route('crm.receipts.index', ['customer' => 'Scrap Buyer']), $rows->first(fn ($r) => $r[1]['text'] === 'Scrap Buyer')[1]['url']);
    }

    public function test_receipts_payments_and_bank_statement_link_their_parties(): void
    {
        $customer = $this->createCustomer('Bank Customer');
        $sale = $this->createSale($customer, ['order_date' => '2026-10-01']);
        $bank = $this->createBankAccount('Link Bank');
        $cash = $this->createBankAccount('Link Cash');
        $this->receive(['doc_type' => 'sale', 'doc_id' => $sale->id, 'amount' => 100, 'paid_at' => '2026-10-02', 'method' => 'Bank Transfer', 'bank_account_id' => $bank->id]);
        $vendor = $this->createVendor('Bank Vendor');
        $bill = $this->createPurchaseInvoice($vendor, [['Board', 'Paper', 1, 40]], ['issue_date' => '2026-10-03']);
        $this->post(route('crm.purchase_invoices.payments.store', $bill->id), ['amount' => 40, 'paid_at' => '2026-10-04', 'method' => 'Bank Transfer', 'bank_account_id' => $bank->id])->assertSessionHasNoErrors();
        $this->post(route('crm.bank_accounts.transfers.store'), ['from_account_id' => $bank->id, 'to_account_id' => $cash->id, 'transfer_date' => '2026-10-05', 'amount' => 10])->assertSessionHasNoErrors();

        $statement = \App\Support\PartyLinks::customer('Bank Customer');
        $ledger = route('crm.vendor_purchases.index', ['vendor_id' => $vendor->id]);
        $this->get(route('crm.receipts.index'))->assertOk()->assertSee($this->href($statement), false);
        $this->get(route('crm.payments.index'))->assertOk()->assertSee($this->href($ledger), false);
        $this->get(route('crm.bank_accounts.show', $bank->id))->assertOk()
            ->assertSee($this->href($statement), false)
            ->assertSee($this->href($ledger), false)
            ->assertSee($this->href(route('crm.bank_accounts.show', $cash->id)), false);
    }

    public function test_the_vat_report_lists_each_entry_with_its_party_and_document(): void
    {
        $customer = $this->createCustomer('Vat Customer');
        $sale = $this->createSale($customer, ['order_date' => '2026-10-10', 'tax_amount' => 50]);
        $this->assertGreaterThan(0, (float) $sale->tax_amount);

        $report = $this->report('vat');
        $this->assertSame('VAT Entries', $report['tables'][1]['title']);
        $entry = $report['tables'][1]['rows'][0];
        $this->assertSame('Vat Customer', $entry[2]['text']);
        $this->assertStringContainsString('customer-statement', $entry[2]['url']);
        $this->assertSame($sale->order_number, $entry[3]['text']);
        $this->assertMoney((float) $sale->tax_amount, $entry[5]);
    }

    public function test_the_owner_employee_and_supplier_names_open_their_ledgers(): void
    {
        $this->addCapital('Ledger Owner', 1000);
        $owner = \App\CrmCapitalOwner::where('name', 'Ledger Owner')->firstOrFail();
        $this->get(route('crm.owner_capital.index'))->assertOk()->assertSee($this->href(route('crm.owner_capital.index', ['owner' => $owner->id])), false);

        [$employee, $run] = $this->paidEmployee();
        $ledger = $this->href(route('crm.employees.show', $employee->id));
        $this->get(route('crm.employees.index'))->assertOk()->assertSee($ledger, false);
        $this->get(route('crm.employees.index', ['tab' => 'advances']))->assertOk()->assertSee($ledger, false);
        $this->get(route('crm.payroll.show', $run->id))->assertOk()->assertSee($ledger, false);

        $vendor = $this->createVendor('Show Vendor');
        $bill = $this->createPurchaseInvoice($vendor, [['Board', 'Paper', 1, 40]]);
        $this->get(route('crm.purchase_invoices.show', $bill->id))->assertOk()
            ->assertSee($this->href(route('crm.vendor_purchases.index', ['vendor_id' => $vendor->id])), false);
    }

    public function test_the_employee_ledger_nets_salary_paid_and_advances(): void
    {
        [$employee, $run, $line] = $this->paidEmployee();

        $page = $this->get(route('crm.employees.show', $employee->id))->assertOk();
        $this->assertMoney(4000, $page->viewData('earned'), 'net 3,800 + advance cut 200');
        $this->assertMoney(500, $page->viewData('advanced'));
        $this->assertMoney(0, $page->viewData('paid'));
        $this->assertMoney(3500, $page->viewData('balance'), 'earned less the advance given');
        $page->assertSee('company owes the employee')->assertSee($this->href(route('crm.payroll.show', $run->id)), false);

        $this->post(route('crm.payroll.pay_line', [$run->id, $line->id]), ['paid_at' => '2026-10-26', 'paid_method' => 'Cash', 'paid_reference' => ''])->assertSessionHasNoErrors();
        $page = $this->get(route('crm.employees.show', $employee->id))->assertOk();
        $this->assertMoney(3800, $page->viewData('paid'));
        $this->assertMoney(-300, $page->viewData('balance'), '300 of the advance is still to be cut');
        $page->assertSee('employee owes the company');
    }

    public function test_a_draft_sheet_is_not_on_the_ledger_and_other_roles_cannot_open_it(): void
    {
        $employee = CrmEmployee::create(['name' => 'Draft Worker', 'designation' => 'Operator', 'department' => 'Production', 'salary_type' => 'monthly',
            'basic_salary' => 4000, 'payment_method' => 'Cash', 'status' => 'active', 'joining_date' => '2024-01-01']);
        $this->post(route('crm.payroll.store'), ['period' => '2026-10'])->assertSessionHasNoErrors();
        $this->assertMoney(0, $this->get(route('crm.employees.show', $employee->id))->assertOk()->viewData('earned'));

        $this->signIn($this->makeUser('sales'));
        $this->get(route('crm.employees.show', $employee->id))->assertForbidden();
    }

    public function test_a_customer_link_with_nothing_on_account_shows_an_empty_statement_not_someone_elses(): void
    {
        $this->createSale($this->createCustomer('Big Debtor'), ['unit_price' => 900]);

        $statement = $this->get(\App\Support\PartyLinks::customer('Nobody Yet'))->assertOk()->viewData('report');
        $this->assertSame('Nobody Yet', $statement['filters'][0]['value']);
        $this->assertMoney(0, $this->cards($statement)['Balance Due']);

        $default = $this->get(route('crm.financial_reports.index', ['report' => 'customer-statement']))->assertOk()->viewData('report');
        $this->assertSame('Big Debtor', $default['filters'][0]['value'], 'without a name it still starts on who owes the most');
    }
}
