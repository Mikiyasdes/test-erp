<?php

namespace Tests\Feature\Accounting;

use App\Models\Accounting\Account;
use App\Models\User;
use App\Services\Accounting\FiscalYearService;
use App\Services\Accounting\JournalEntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class IncomeStatementTest extends TestCase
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

    public function test_income_statement_calculates_revenue_expenses_and_net_income(): void
    {
        $revenueGroup = Account::create([
            'code' => '4000',
            'name' => 'Revenue',
            'type' => 'revenue',
            'is_group' => true,
            'is_active' => true,
        ]);

        $serviceRevenue = Account::create([
            'code' => '4100',
            'name' => 'Service Revenue',
            'type' => 'revenue',
            'parent_id' => $revenueGroup->id,
            'is_group' => false,
            'is_active' => true,
        ]);

        $otherRevenue = Account::create([
            'code' => '4200',
            'name' => 'Other Revenue',
            'type' => 'revenue',
            'parent_id' => $revenueGroup->id,
            'is_group' => false,
            'is_active' => true,
        ]);

        $expenseGroup = Account::create([
            'code' => '5000',
            'name' => 'Expenses',
            'type' => 'expense',
            'is_group' => true,
            'is_active' => true,
        ]);

        $salaryExpense = Account::create([
            'code' => '5100',
            'name' => 'Salary Expense',
            'type' => 'expense',
            'parent_id' => $expenseGroup->id,
            'is_group' => false,
            'is_active' => true,
        ]);

        $rentExpense = Account::create([
            'code' => '5200',
            'name' => 'Rent Expense',
            'type' => 'expense',
            'parent_id' => $expenseGroup->id,
            'is_group' => false,
            'is_active' => true,
        ]);

        $journalService = app(JournalEntryService::class);

        // January service revenue: 20,000 ETB.
        $januaryRevenue = $journalService->create([
            'entry_date' => '2026-01-15',
            'description' => 'January service revenue',
            'lines' => [
                [
                    'account_id' => $serviceRevenue->id,
                    'debit' => '0.00',
                    'credit' => '20000.00',
                ],
                [
                    'account_id' => $this->createCashAccount()->id,
                    'debit' => '20000.00',
                    'credit' => '0.00',
                ],
            ],
        ], $this->user->id);

        $journalService->post($januaryRevenue->id, $this->user->id);

        // January other revenue: 5,000 ETB.
        $otherRevenueEntry = $journalService->create([
            'entry_date' => '2026-01-20',
            'description' => 'January other revenue',
            'lines' => [
                [
                    'account_id' => $otherRevenue->id,
                    'debit' => '0.00',
                    'credit' => '5000.00',
                ],
                [
                    'account_id' => $this->createCashAccount()->id,
                    'debit' => '5000.00',
                    'credit' => '0.00',
                ],
            ],
        ], $this->user->id);

        $journalService->post($otherRevenueEntry->id, $this->user->id);

        // January salary expense: 8,000 ETB.
        $salaryEntry = $journalService->create([
            'entry_date' => '2026-01-25',
            'description' => 'January salaries',
            'lines' => [
                [
                    'account_id' => $salaryExpense->id,
                    'debit' => '8000.00',
                    'credit' => '0.00',
                ],
                [
                    'account_id' => $this->createCashAccount()->id,
                    'debit' => '0.00',
                    'credit' => '8000.00',
                ],
            ],
        ], $this->user->id);

        $journalService->post($salaryEntry->id, $this->user->id);

        // January rent expense: 2,000 ETB.
        $rentEntry = $journalService->create([
            'entry_date' => '2026-01-28',
            'description' => 'January office rent',
            'lines' => [
                [
                    'account_id' => $rentExpense->id,
                    'debit' => '2000.00',
                    'credit' => '0.00',
                ],
                [
                    'account_id' => $this->createCashAccount()->id,
                    'debit' => '0.00',
                    'credit' => '2000.00',
                ],
            ],
        ], $this->user->id);

        $journalService->post($rentEntry->id, $this->user->id);

        // February revenue must not appear in the January report.
        $februaryRevenue = $journalService->create([
            'entry_date' => '2026-02-10',
            'description' => 'February service revenue',
            'lines' => [
                [
                    'account_id' => $serviceRevenue->id,
                    'debit' => '0.00',
                    'credit' => '10000.00',
                ],
                [
                    'account_id' => $this->createCashAccount()->id,
                    'debit' => '10000.00',
                    'credit' => '0.00',
                ],
            ],
        ], $this->user->id);

        $journalService->post($februaryRevenue->id, $this->user->id);

        // Draft January revenue must not appear in the report.
        $journalService->create([
            'entry_date' => '2026-01-30',
            'description' => 'Unposted revenue',
            'lines' => [
                [
                    'account_id' => $serviceRevenue->id,
                    'debit' => '0.00',
                    'credit' => '9999.00',
                ],
                [
                    'account_id' => $this->createCashAccount()->id,
                    'debit' => '9999.00',
                    'credit' => '0.00',
                ],
            ],
        ], $this->user->id);

        $this->get('/income-statement?start_date=2026-01-01&end_date=2026-01-31')
            ->assertOk()
            ->assertInertia(function (Assert $page) use (
                $revenueGroup,
                $serviceRevenue,
                $expenseGroup,
                $salaryExpense
            ) {
                $page->component('Accounting/IncomeStatement/Index')
                    ->where('startDate', '2026-01-01')
                    ->where('endDate', '2026-01-31')
                    ->where('report.total_revenue', '25000.00')
                    ->where('report.total_expenses', '10000.00')
                    ->where('report.net_income', '15000.00')
                    ->where('report.is_profitable', true);

                $report = $page->toArray()['props']['report'];

                $this->assertSame(
                    $revenueGroup->id,
                    $report['revenue'][0]['id']
                );

                $this->assertSame(
                    '25000.00',
                    $report['revenue'][0]['balance']
                );

                $this->assertSame(
                    $serviceRevenue->id,
                    $report['revenue'][0]['children'][0]['id']
                );

                $this->assertSame(
                    $expenseGroup->id,
                    $report['expenses'][0]['id']
                );

                $this->assertSame(
                    '10000.00',
                    $report['expenses'][0]['balance']
                );

                $this->assertSame(
                    $salaryExpense->id,
                    $report['expenses'][0]['children'][0]['id']
                );
            });
    }

    public function test_income_statement_defaults_to_current_year_to_date(): void
    {
        $this->get('/income-statement')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/IncomeStatement/Index')
                ->where('startDate', now()->startOfYear()->toDateString())
                ->where('endDate', now()->toDateString())
            );
    }

    public function test_income_statement_rejects_end_date_before_start_date(): void
    {
        $this->from('/income-statement')
            ->get('/income-statement?start_date=2026-02-01&end_date=2026-01-01')
            ->assertRedirect('/income-statement')
            ->assertSessionHasErrors('end_date');
    }

    private function createCashAccount(): Account
    {
        static $cashAccount = null;

        if ($cashAccount !== null) {
            return $cashAccount;
        }

        $cashAccount = Account::create([
            'code' => '1000',
            'name' => 'Cash',
            'type' => 'asset',
            'is_group' => false,
            'is_active' => true,
        ]);

        return $cashAccount;
    }
}
