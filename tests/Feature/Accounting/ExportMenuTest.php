<?php

namespace Tests\Feature\Accounting;

/** Financial Reports, Accounts and Orders export through one "Export" dropdown holding Excel and PDF. */
class ExportMenuTest extends AccountingTestCase
{
    private function assertOneExportMenu($response, string $excelUrl, string $pdfUrl): void
    {
        $response->assertOk();
        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, '<details class="crm-export">'));
        foreach ([$excelUrl, $pdfUrl] as $url) {
            $this->assertSame(1, substr_count($html, 'href="' . e($url) . '"'), $url . ' should be in the menu once');
            $this->get($url)->assertOk();
        }
        $this->assertStringNotContainsString('class="gl-export" href="' . e($excelUrl), $html, 'no separate Excel button');
    }

    public function test_financial_reports_keep_their_period_in_the_menu(): void
    {
        $query = ['period' => 'last_month'];
        $this->assertOneExportMenu(
            $this->get(route('crm.financial_reports.index', ['report' => 'profit-loss'] + $query)),
            route('crm.financial_reports.export', ['report' => 'profit-loss'] + $query + ['format' => 'excel']),
            route('crm.financial_reports.export', ['report' => 'profit-loss'] + $query + ['format' => 'pdf'])
        );
    }

    public function test_the_budget_report_keeps_its_own_button_next_to_the_menu(): void
    {
        $this->get(route('crm.financial_reports.index', ['report' => 'budget']))->assertOk()
            ->assertSee('Set Budget')
            ->assertSee('<details class="crm-export">', false);
    }

    public function test_the_accounts_page_has_the_menu(): void
    {
        $html = $this->get(route('crm.general_ledger.index'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<details class="crm-export">'));
        $this->assertStringContainsString('format=excel', $html);
        $this->assertStringContainsString('format=pdf', $html);
    }
}
