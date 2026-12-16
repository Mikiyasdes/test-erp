<?php

namespace Tests\Feature\Accounting;

use App\Models\Accounting\Account;
use App\Models\User;
use App\Services\Accounting\FiscalYearService;
use App\Services\Accounting\JournalEntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BalanceSheetTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $fiscalYear = app(FiscalYearService::class)->create([
            'name' => 'Fiscal Year 2026',
            'code' => 'FY-2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ], $this->user->id);

        app(FiscalYearService::class)->open($fiscalYear);
    }

    public function test_balance_sheet_calculates_hierarchical_balances_and_unclosed_earnings(): void
    {
        // Asset accounts
        $assets = Account::create([
            'code' => '1000',
            'name' => 'Assets',
            'type' => 'asset',
            'is_group' => true,
            'is_active' => true,
        ]);

        $currentAssets = Account::create([
            'code' => '1100',
            'name' => 'Current Assets',
            'type' => 'asset',
            'parent_id' => $assets->id,
            'is_group' => true,
            'is_active' => true,
        ]);

        $bank = Account::create([
            'code' => '1110',
            'name' => 'Operating Bank',
            'type' => 'asset',
            'parent_id' => $currentAssets->id,
            'is_group' => false,
            'is_active' => true,
        ]);

        // Liability account
        $liabilities = Account::create([
            'code' => '2000',
            'name' => 'Liabilities',
            'type' => 'liability',
            'is_group' => true,
            'is_active' => true,
        ]);

        $payable = Account::create([
            'code' => '2100',
            'name' => 'Accounts Payable',
            'type' => 'liability',
            'parent_id' => $liabilities->id,
            'is_group' => false,
            'is_active' => true,
        ]);

        // Equity account
        $equity = Account::create([
            'code' => '3000',
            'name' => 'Owner Capital',
            'type' => 'equity',
            'is_group' => false,
            'is_active' => true,
        ]);

        // Revenue and expense accounts
        $revenue = Account::create([
            'code' => '4000',
            'name' => 'Service Revenue',
            'type' => 'revenue',
            'is_group' => false,
            'is_active' => true,
        ]);

        $expense = Account::create([
            'code' => '5000',
            'name' => 'Office Expense',
            'type' => 'expense',
            'is_group' => false,
            'is_active' => true,
        ]);

        $journalService = app(JournalEntryService::class);

        // Opening capital: Bank Dr 10,000, Owner Capital Cr 10,000
        $opening = $journalService->create([
            'entry_date' => '2026-01-15',
            'description' => 'Initial owner investment',
            'lines' => [
                ['account_id' => $bank->id, 'debit' => '10000.00', 'credit' => '0.00'],
                ['account_id' => $equity->id, 'debit' => '0.00', 'credit' => '10000.00'],
            ],
        ], $this->user->id);

        $journalService->post($opening->id, $this->user->id);

        // Revenue: Bank Dr 5,000, Revenue Cr 5,000
        $sales = $journalService->create([
            'entry_date' => '2026-02-10',
            'description' => 'Service revenue received',
            'lines' => [
                ['account_id' => $bank->id, 'debit' => '5000.00', 'credit' => '0.00'],
                ['account_id' => $revenue->id, 'debit' => '0.00', 'credit' => '5000.00'],
            ],
        ], $this->user->id);

        $journalService->post($sales->id, $this->user->id);

        // Expense: Office Expense Dr 2,000, Bank Cr 2,000
        $expenseEntry = $journalService->create([
            'entry_date' => '2026-02-15',
            'description' => 'Office expenses paid',
            'lines' => [
                ['account_id' => $expense->id, 'debit' => '2000.00', 'credit' => '0.00'],
                ['account_id' => $bank->id, 'debit' => '0.00', 'credit' => '2000.00'],
            ],
        ], $this->user->id);

        $journalService->post($expenseEntry->id, $this->user->id);

        // Liability: Bank Dr 1,000, Accounts Payable Cr 1,000
        $liabilityEntry = $journalService->create([
            'entry_date' => '2026-02-20',
            'description' => 'Supplier payable funding',
            'lines' => [
                ['account_id' => $bank->id, 'debit' => '1000.00', 'credit' => '0.00'],
                ['account_id' => $payable->id, 'debit' => '0.00', 'credit' => '1000.00'],
            ],
        ], $this->user->id);

        $journalService->post($liabilityEntry->id, $this->user->id);

        // Draft entry must not affect the report.
        $journalService->create([
            'entry_date' => '2026-02-22',
            'description' => 'Unposted transaction',
            'lines' => [
                ['account_id' => $bank->id, 'debit' => '999.00', 'credit' => '0.00'],
                ['account_id' => $revenue->id, 'debit' => '0.00', 'credit' => '999.00'],
            ],
        ], $this->user->id);

        // Later posted entry must be excluded from the February 28 report.
        $laterEntry = $journalService->create([
            'entry_date' => '2026-03-05',
            'description' => 'March revenue',
            'lines' => [
                ['account_id' => $bank->id, 'debit' => '3000.00', 'credit' => '0.00'],
                ['account_id' => $revenue->id, 'debit' => '0.00', 'credit' => '3000.00'],
            ],
        ], $this->user->id);

        $journalService->post($laterEntry->id, $this->user->id);

        $this->get('/balance-sheet?as_of_date=2026-02-28')
            ->assertOk()
            ->assertInertia(function (Assert $page) use (
                $assets,
                $currentAssets,
                $bank,
                $liabilities,
                $payable,
                $equity
            ) {
                $page->component('Accounting/BalanceSheet/Index')
                    ->where('asOfDate', '2026-02-28')
                    ->where('report.as_of_date', '2026-02-28')
                    ->where('report.total_assets', '14000.00')
                    ->where('report.total_liabilities', '1000.00')
                    ->where('report.total_equity', '10000.00')
                    ->where('report.total_revenue', '5000.00')
                    ->where('report.total_expenses', '2000.00')
                    ->where('report.current_earnings', '3000.00')
                    ->where('report.total_liabilities_and_equity', '14000.00')
                    ->where('report.difference', '0.00')
                    ->where('report.is_balanced', true);

                $report = $page->toArray()['props']['report'];

                $this->assertSame(
                    '14000.00',
                    $report['assets'][0]['balance']
                );

                $this->assertSame(
                    $assets->id,
                    $report['assets'][0]['id']
                );

                $this->assertSame(
                    $currentAssets->id,
                    $report['assets'][0]['children'][0]['id']
                );

                $this->assertSame(
                    '14000.00',
                    $report['assets'][0]['children'][0]['balance']
                );

                $this->assertSame(
                    $bank->id,
                    $report['assets'][0]['children'][0]['children'][0]['id']
                );

                $this->assertSame(
                    '14000.00',
                    $report['assets'][0]['children'][0]['children'][0]['balance']
                );

                $this->assertSame(
                    $liabilities->id,
                    $report['liabilities'][0]['id']
                );

                $this->assertSame(
                    $payable->id,
                    $report['liabilities'][0]['children'][0]['id']
                );

                $this->assertSame(
                    $equity->id,
                    $report['equity'][0]['id']
                );
            });
    }

    public function test_balance_sheet_defaults_to_current_date(): void
    {
        $this->get('/balance-sheet')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/BalanceSheet/Index')
                ->where('asOfDate', now()->toDateString())
                ->where('report.as_of_date', now()->toDateString())
            );
    }

    public function test_balance_sheet_rejects_invalid_as_of_date(): void
    {
        $this->from('/balance-sheet')
            ->get('/balance-sheet?as_of_date=not-a-date')
            ->assertRedirect('/balance-sheet')
            ->assertSessionHasErrors('as_of_date');
    }
}
