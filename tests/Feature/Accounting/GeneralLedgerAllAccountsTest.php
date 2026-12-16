<?php

namespace Tests\Feature\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\Tax;
use App\Models\User;
use App\Services\Accounting\FiscalYearService;
use App\Services\Accounting\JournalEntryService;
use App\Services\Accounting\PaymentVoucherService;
use Database\Seeders\TaxAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GeneralLedgerAllAccountsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        // Create and open FY-2026 for accounting transaction tests.
        $fiscalYear = app(FiscalYearService::class)->create([
            'name' => 'Fiscal Year 2026',
            'code' => 'FY-2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ], $this->user->id);

        app(FiscalYearService::class)->open($fiscalYear);

        $this->seed(TaxAccountSeeder::class);
    }

    public function test_all_accounts_excludes_groups_includes_inactive_historical_accounts_and_isolates_balances(): void
    {
        $seededGroup = Account::query()->where('code', '1000')->firstOrFail();

        $groupAsset = Account::create([
            'code' => '1900',
            'name' => 'Test Group Assets',
            'type' => 'asset',
            'is_group' => true,
            'is_active' => true,
        ]);

        $bank = Account::create([
            'code' => '1921',
            'name' => 'Operating Bank',
            'type' => 'asset',
            'parent_id' => $groupAsset->id,
            'is_group' => false,
            'is_active' => true,
        ]);

        $inactiveHistorical = Account::create([
            'code' => '1999',
            'name' => 'Legacy Suspense',
            'type' => 'asset',
            'parent_id' => $groupAsset->id,
            'is_group' => false,
            'is_active' => true,
        ]);

        $inactiveUnused = Account::create([
            'code' => '1998',
            'name' => 'Unused Inactive',
            'type' => 'asset',
            'parent_id' => $groupAsset->id,
            'is_group' => false,
            'is_active' => false,
        ]);

        $revenue = Account::create([
            'code' => '4910',
            'name' => 'Consulting Revenue',
            'type' => 'revenue',
            'is_group' => false,
            'is_active' => true,
        ]);

        $expense = Account::create([
            'code' => '5910',
            'name' => 'Office Expense',
            'type' => 'expense',
            'is_group' => false,
            'is_active' => true,
        ]);

        $jeService = app(JournalEntryService::class);

        // Opening period entry (< 2026-02-01)
        $openJe = $jeService->create([
            'entry_date' => '2026-01-15',
            'description' => 'Opening equity and suspense funding',
            'lines' => [
                [
                    'account_id' => $bank->id,
                    'debit' => 1000.00,
                    'credit' => 0,
                    'description' => 'Initial bank deposit',
                ],
                [
                    'account_id' => $inactiveHistorical->id,
                    'debit' => 250.00,
                    'credit' => 0,
                    'description' => 'Legacy balance',
                ],
                [
                    'account_id' => $revenue->id,
                    'debit' => 0,
                    'credit' => 1250.00,
                    'description' => 'Prior revenue',
                ],
            ],
        ], $this->user->id);

        $jeService->post($openJe->id, $this->user->id);

        // Deactivate account after historical posting to verify historical reporting inclusion.
        $inactiveHistorical->update(['is_active' => false]);

        // Two posted entries on the same date inside period to verify deterministic ordering.
        $periodJe1 = $jeService->create([
            'entry_date' => '2026-02-10',
            'description' => 'February consulting receipt',
            'lines' => [
                [
                    'account_id' => $bank->id,
                    'debit' => 500.00,
                    'credit' => 0,
                    'description' => 'Receipt into bank',
                ],
                [
                    'account_id' => $revenue->id,
                    'debit' => 0,
                    'credit' => 500.00,
                    'description' => 'February sales',
                ],
            ],
        ], $this->user->id);

        $jeService->post($periodJe1->id, $this->user->id);

        $periodJe2 = $jeService->create([
            'entry_date' => '2026-02-10',
            'description' => 'February office expense',
            'lines' => [
                [
                    'account_id' => $expense->id,
                    'debit' => 300.00,
                    'credit' => 0,
                    'description' => 'Supplies',
                ],
                [
                    'account_id' => $bank->id,
                    'debit' => 0,
                    'credit' => 300.00,
                    'description' => 'Paid from bank',
                ],
            ],
        ], $this->user->id);

        $jeService->post($periodJe2->id, $this->user->id);

        // Draft entry must be ignored.
        $jeService->create([
            'entry_date' => '2026-02-15',
            'description' => 'Unposted draft entry',
            'lines' => [
                ['account_id' => $bank->id, 'debit' => 999.00, 'credit' => 0],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 999.00],
            ],
        ], $this->user->id);

        // Out-of-range later entry (> 2026-02-28).
        $afterJe = $jeService->create([
            'entry_date' => '2026-03-05',
            'description' => 'March entry excluded by end date',
            'lines' => [
                ['account_id' => $bank->id, 'debit' => 400.00, 'credit' => 0],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 400.00],
            ],
        ], $this->user->id);

        $jeService->post($afterJe->id, $this->user->id);

        $response = $this->get('/general-ledger?account_id=all&start_date=2026-02-01&end_date=2026-02-28');

        $response->assertOk()
            ->assertInertia(function (Assert $page) use (
                $seededGroup,
                $groupAsset,
                $bank,
                $inactiveHistorical,
                $inactiveUnused,
                $revenue,
                $expense,
                $periodJe1,
                $periodJe2
            ) {
                $page->component('Accounting/GeneralLedger/Index')
                    ->where('mode', 'all')
                    ->where('accountFilter', 'all')
                    ->where('selectedAccountId', 0)
                    ->where('allAccountsSummary.total_debit', '800.00')
                    ->where('allAccountsSummary.total_credit', '800.00');

                $groups = collect($page->toArray()['props']['allAccountsLedger']['data']);
                $accountIds = $groups->pluck('account_id')->all();

                // Group accounts and unused inactive accounts must be excluded.
                $this->assertNotContains($seededGroup->id, $accountIds);
                $this->assertNotContains($groupAsset->id, $accountIds);
                $this->assertNotContains($inactiveUnused->id, $accountIds);

                // Active ledger accounts and inactive accounts with historical transactions must be included.
                $this->assertContains($bank->id, $accountIds);
                $this->assertContains($inactiveHistorical->id, $accountIds);
                $this->assertContains($revenue->id, $accountIds);
                $this->assertContains($expense->id, $accountIds);

                // Bank (Asset, debit normal): Opening 1000.00 -> +500.00 = 1500.00 -> -300.00 = 1200.00
                $bankGroup = $groups->firstWhere('account_id', $bank->id);

                $this->assertSame('1000.00', $bankGroup['opening_balance']);
                $this->assertSame('1200.00', $bankGroup['closing_balance']);
                $this->assertCount(2, $bankGroup['transactions']);
                $this->assertSame($periodJe1->id, $bankGroup['transactions'][0]['journal_entry_id']);
                $this->assertSame('1500.00', $bankGroup['transactions'][0]['balance']);
                $this->assertSame($periodJe2->id, $bankGroup['transactions'][1]['journal_entry_id']);
                $this->assertSame('1200.00', $bankGroup['transactions'][1]['balance']);
                $this->assertSame('1921', $bankGroup['transactions'][0]['account_code']);
                $this->assertSame('Operating Bank', $bankGroup['transactions'][0]['account_name']);

                // Inactive Historical (Asset): Opening 250.00, 0 period transactions, Closing 250.00.
                $inactiveGroup = $groups->firstWhere('account_id', $inactiveHistorical->id);

                $this->assertFalse($inactiveGroup['is_active']);
                $this->assertSame('250.00', $inactiveGroup['opening_balance']);
                $this->assertSame('250.00', $inactiveGroup['closing_balance']);
                $this->assertCount(0, $inactiveGroup['transactions']);

                // Revenue (Credit normal): Opening 1250.00 -> +500.00 = 1750.00.
                $revGroup = $groups->firstWhere('account_id', $revenue->id);

                $this->assertSame('1250.00', $revGroup['opening_balance']);
                $this->assertSame('1750.00', $revGroup['closing_balance']);

                // Expense (Debit normal): Opening 0.00 -> +300.00 = 300.00.
                $expGroup = $groups->firstWhere('account_id', $expense->id);

                $this->assertSame('0.00', $expGroup['opening_balance']);
                $this->assertSame('300.00', $expGroup['closing_balance']);
            });

        // Existing single-account General Ledger remains accurate.
        $singleBank = $this->get('/general-ledger?account_id=' . $bank->id . '&start_date=2026-02-01&end_date=2026-02-28');

        $singleBank->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('mode', 'single')
                ->where('selectedAccountId', $bank->id)
                ->where('openingBalance', '1000.00')
                ->where('closingBalance', '1200.00')
                ->has('transactions', 2)
                ->where('transactions.1.balance', '1200.00')
            );
    }

    public function test_all_accounts_general_ledger_reports_foreign_currency_vouchers_in_etb(): void
    {
        $bank = Account::create([
            'code' => '1921',
            'name' => 'FX Bank',
            'type' => 'asset',
            'is_group' => false,
            'is_active' => true,
            'is_cash_equivalent' => true,
        ]);

        $rentExpense = Account::create([
            'code' => '5920',
            'name' => 'FX Rent Expense',
            'type' => 'expense',
            'is_group' => false,
            'is_active' => true,
        ]);

        $pvService = app(PaymentVoucherService::class);

        $pv = $pvService->create([
            'voucher_date' => '2026-02-12',
            'payee_name' => 'Global Landlord',
            'bank_account_id' => $bank->id,
            'payment_method' => 'bank_transfer',
            'currency_code' => 'USD',
            'exchange_rate' => '155',
            'description' => 'USD office rent',
            'lines' => [
                [
                    'account_id' => $rentExpense->id,
                    'description' => 'Monthly rent',
                    'amount' => '100.00',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [['tax_code' => 'vat_15']],
                ],
            ],
        ], $this->user->id);

        $pv = $pvService->post($pv->id, $this->user->id);

        // 100 USD * 155 = 15,500.00 ETB expense; VAT 15% = 2,325.00 ETB; Bank credit = 17,825.00 ETB.
        $response = $this->get('/general-ledger?account_id=all');

        $response->assertOk()
            ->assertInertia(function (Assert $page) use ($bank, $rentExpense, $pv) {
                $groups = collect($page->toArray()['props']['allAccountsLedger']['data']);

                $rentGroup = $groups->firstWhere('account_id', $rentExpense->id);

                $this->assertSame('15500.00', $rentGroup['closing_balance']);
                $this->assertSame($pv->journal_entry_id, $rentGroup['transactions'][0]['journal_entry_id']);
                $this->assertSame('15500.00', $rentGroup['transactions'][0]['debit']);

                $bankGroup = $groups->firstWhere('account_id', $bank->id);

                $this->assertSame('-17825.00', $bankGroup['closing_balance']);
                $this->assertSame('17825.00', $bankGroup['transactions'][0]['credit']);
            });
    }

    public function test_general_ledger_filters_by_tax_in_all_accounts_and_single_account_modes(): void
    {
        $bank = Account::create([
            'code' => '1925',
            'name' => 'Tax Filter Bank',
            'type' => 'asset',
            'is_group' => false,
            'is_active' => true,
            'is_cash_equivalent' => true,
        ]);

        $rentExpense = Account::create([
            'code' => '5925',
            'name' => 'Tax Filter Expense',
            'type' => 'expense',
            'is_group' => false,
            'is_active' => true,
        ]);

        $pvService = app(PaymentVoucherService::class);

        // PV 1: VAT 15%
        $pvVat15 = $pvService->create([
            'voucher_date' => '2026-02-10',
            'payee_name' => 'VAT Vendor',
            'bank_account_id' => $bank->id,
            'payment_method' => 'bank_transfer',
            'lines' => [
                [
                    'account_id' => $rentExpense->id,
                    'description' => 'Rent with VAT 15',
                    'amount' => '1000.00',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [['tax_code' => 'vat_15']],
                ],
            ],
        ], $this->user->id);

        $pvVat15 = $pvService->post($pvVat15->id, $this->user->id);

        // PV 2: WHT 30% (must NOT appear when filtering by VAT 15%).
        $pvWht30 = $pvService->create([
            'voucher_date' => '2026-02-12',
            'payee_name' => 'WHT Vendor',
            'bank_account_id' => $bank->id,
            'payment_method' => 'bank_transfer',
            'lines' => [
                [
                    'account_id' => $rentExpense->id,
                    'description' => 'Service with WHT 30',
                    'amount' => '500.00',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [['tax_code' => 'wht_30']],
                ],
            ],
        ], $this->user->id);

        $pvWht30 = $pvService->post($pvWht30->id, $this->user->id);

        $vat15 = Tax::query()->where('code', 'vat_15')->firstOrFail();

        // All Accounts + Tax Filter (VAT 15%): only accounts and lines from pvVat15.
        $this->get('/general-ledger?account_id=all&tax_id=' . $vat15->id)
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($vat15, $bank, $rentExpense, $pvVat15) {
                $page->where('mode', 'all')
                    ->where('taxId', $vat15->id)
                    ->where('allAccountsSummary.total_debit', '1150.00')
                    ->where('allAccountsSummary.total_credit', '1150.00');

                $groups = collect($page->toArray()['props']['allAccountsLedger']['data']);

                $rentGroup = $groups->firstWhere('account_id', $rentExpense->id);

                $this->assertNotNull($rentGroup);
                $this->assertCount(1, $rentGroup['transactions']);
                $this->assertSame($pvVat15->journal_entry_id, $rentGroup['transactions'][0]['journal_entry_id']);
                $this->assertSame('1000.00', $rentGroup['closing_balance']);

                $bankGroup = $groups->firstWhere('account_id', $bank->id);

                $this->assertNotNull($bankGroup);
                $this->assertCount(1, $bankGroup['transactions']);
                $this->assertSame('-1150.00', $bankGroup['closing_balance']);
            });

        // Single Account + Tax Filter (Bank + VAT 15%).
        $this->get('/general-ledger?account_id=' . $bank->id . '&tax_id=' . $vat15->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('mode', 'single')
                ->where('taxId', $vat15->id)
                ->has('transactions', 1)
                ->where('transactions.0.journal_entry_id', $pvVat15->journal_entry_id)
                ->where('closingBalance', '-1150.00'));
    }

    public function test_general_ledger_rejects_invalid_account_id_or_date_range(): void
    {
        $response = $this->from('/general-ledger')->get('/general-ledger?account_id=invalid&start_date=2026-02-20&end_date=2026-02-01');

        $response->assertRedirect('/general-ledger')
            ->assertSessionHasErrors(['account_id', 'end_date']);
    }
}
