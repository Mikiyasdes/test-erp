<?php

namespace Tests\Feature\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\PaymentVoucher;
use App\Models\Accounting\Tax;
use App\Models\User;
use Database\Seeders\TaxAccountSeeder;
use App\Services\Accounting\FiscalYearService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeparateTaxBreakdownTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $bankAccount;

    private Account $expenseAccount;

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

        $this->bankAccount = Account::create([
            'code' => '1121',
            'name' => 'Bank Commercial',
            'type' => 'asset',
            'is_group' => false,
            'is_active' => true,
            'is_cash_equivalent' => true,
        ]);

        $this->expenseAccount = Account::create([
            'code' => '5110',
            'name' => 'Office Rent Expense',
            'type' => 'expense',
            'is_group' => false,
            'is_active' => true,
        ]);

        $this->seed(TaxAccountSeeder::class);
    }

    public function test_voucher_with_vat_15_and_vat_30_wht_and_excise_displays_and_posts_taxes_separately(): void
    {
        $this->post(route('payment-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'payee_name' => 'Multi-Tax Vendor',
            'bank_account_id' => $this->bankAccount->id,
            'payment_method' => 'bank_transfer',
            'currency_code' => 'USD',
            'exchange_rate' => '150',
            'lines' => [
                [
                    'account_id' => $this->expenseAccount->id,
                    'description' => 'Taxable service',
                    'amount' => '100000.00',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [
                        ['tax_code' => 'vat_0'],
                        ['tax_code' => 'vat_15'],
                        ['tax_code' => 'wht_3'],
                        ['tax_code' => 'wht_30'],
                        ['tax_code' => 'excise', 'manual_amount' => '20.00'],
                    ],
                ],
            ],
        ])->assertRedirect();

        $voucher = PaymentVoucher::firstOrFail();

        // Check voucher Show page receives separated per-tax breakdown
        $this->get(route('payment-vouchers.show', $voucher))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/PaymentVouchers/Show')
                ->has('taxBreakdown.items', 5)
                ->where('taxBreakdown.items.0.tax_code', 'vat_0')
                ->where('taxBreakdown.items.0.tax_amount', '0.00')
                ->where('taxBreakdown.items.1.tax_code', 'vat_15')
                ->where('taxBreakdown.items.1.tax_amount', '15000.00')
                ->where('taxBreakdown.items.1.tax_amount_etb', '2250000.00')
                ->where('taxBreakdown.items.2.tax_code', 'wht_3')
                ->where('taxBreakdown.items.2.tax_amount', '3000.00')
                ->where('taxBreakdown.items.3.tax_code', 'wht_30')
                ->where('taxBreakdown.items.3.tax_amount', '30000.00')
                ->where('taxBreakdown.items.3.tax_amount_etb', '4500000.00')
                ->where('taxBreakdown.items.4.tax_code', 'excise')
                ->where('taxBreakdown.items.4.tax_amount', '20.00')
                ->where('taxBreakdown.total_tax_amount', '48020.00'));

        // Post voucher and inspect generated Journal Entry lines
        $this->post(route('payment-vouchers.post', $voucher))->assertRedirect();
        $voucher->refresh();

        $je = $voucher->journalEntry->load('lines.tax', 'lines.account');
        $this->assertSame('17253000.00', $je->total_debit);
        $this->assertSame('17253000.00', $je->total_credit);

        $vat15Id = Tax::where('code', 'vat_15')->value('id');
        $wht30Id = Tax::where('code', 'wht_30')->value('id');
        $wht3Id = Tax::where('code', 'wht_3')->value('id');
        $exciseId = Tax::where('code', 'excise')->value('id');

        // WHT 3% and WHT 30% remain separate JournalEntryLines on WHT Payable
        $vat15Line = $je->lines->firstWhere('tax_id', $vat15Id);
        $wht30Line = $je->lines->firstWhere('tax_id', $wht30Id);
        $whtLine = $je->lines->firstWhere('tax_id', $wht3Id);
        $exciseLine = $je->lines->firstWhere('tax_id', $exciseId);

        $this->assertNotNull($vat15Line);
        $this->assertNotNull($wht30Line);
        $this->assertNotNull($whtLine);
        $this->assertNotNull($exciseLine);

        $this->assertSame('2250000.00', $vat15Line->debit);
        $this->assertSame('4500000.00', $wht30Line->credit);
        $this->assertSame('450000.00', $whtLine->credit);
        $this->assertSame('3000.00', $exciseLine->debit);

        // Journal Entry Show page receives individual line tax info & source voucher tax breakdown
        $this->get(route('journal-entries.show', $je))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/JournalEntries/Show')
                ->where('sourceVoucher.number', $voucher->voucher_number)
                ->has('taxBreakdown.items', 5));
    }
}
