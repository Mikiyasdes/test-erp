<?php

namespace Tests\Feature\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\CashPaymentVoucher;
use App\Models\Accounting\CashReceiptVoucher;
use App\Models\Accounting\CashSalesInvoice;
use App\Models\Accounting\JournalVoucher;
use App\Models\Accounting\PaymentVoucher;
use App\Models\Accounting\PettyCashPaymentVoucher;
use App\Models\Accounting\Tax;
use App\Models\User;
use App\Services\Accounting\FiscalYearService;
use Database\Seeders\TaxAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VoucherMultiCurrencyAndTaxTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $bankAccount;

    private Account $cashAccount;

    private Account $pettyCashAccount;

    private Account $expenseAccount;

    private Account $revenueAccount;

    private Account $payableAccount;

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

        $this->cashAccount = Account::create([
            'code' => '1111',
            'name' => 'Main Cashbox',
            'type' => 'asset',
            'is_group' => false,
            'is_active' => true,
            'is_cash_equivalent' => true,
        ]);

        $this->pettyCashAccount = Account::create([
            'code' => '1115',
            'name' => 'Petty Cash Box',
            'type' => 'asset',
            'is_group' => false,
            'is_active' => true,
            'is_cash_equivalent' => true,
        ]);

        $this->expenseAccount = Account::create([
            'code' => '5110',
            'name' => 'Office Supplies Expense',
            'type' => 'expense',
            'is_group' => false,
            'is_active' => true,
        ]);

        $this->revenueAccount = Account::create([
            'code' => '4110',
            'name' => 'Service Revenue',
            'type' => 'revenue',
            'is_group' => false,
            'is_active' => true,
        ]);

        $this->payableAccount = Account::create([
            'code' => '2105',
            'name' => 'Trade Accounts Payable',
            'type' => 'liability',
            'is_group' => false,
            'is_active' => true,
        ]);

        $this->seed(TaxAccountSeeder::class);
    }

    public function test_all_six_voucher_create_pages_receive_active_currencies_and_taxes(): void
    {
        foreach ([
            'payment-vouchers.create',
            'cash-payment-vouchers.create',
            'cash-receipt-vouchers.create',
            'cash-sales-invoices.create',
            'petty-cash-payment-vouchers.create',
        ] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->has('currencies', 4)
                    ->has('taxes', 5));
        }

        $this->get(route('journal-vouchers.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('currencies', 4)
                ->has('taxes', 5));
    }

    public function test_payment_voucher_multi_currency_and_multi_tax_posts_balanced_etb_ledger_and_updates_gl_and_tb(): void
    {
        // 1,000 USD * 155, + 15% VAT (150), - 3% WHT (30), + Excise (50).
        // Net payable = 1,170.00 USD = 181,350.00 ETB.
        // Client attempts to tamper totals. Backend recalculates independently.
        $this->post(route('payment-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'payee_name' => 'Global Equipment Supplier',
            'bank_account_id' => $this->bankAccount->id,
            'payment_method' => 'bank_transfer',
            'payment_type' => 'direct_expense',
            'currency_code' => 'USD',
            'exchange_rate' => '155',
            'total_amount' => '1.00',
            'total_etb' => '1.00',
            'lines' => [
                [
                    'account_id' => $this->expenseAccount->id,
                    'description' => 'Imported hardware',
                    'amount' => '1000.00',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [
                        ['tax_code' => 'vat_15'],
                        ['tax_code' => 'wht_3'],
                        ['tax_code' => 'excise', 'manual_amount' => '50.00'],
                    ],
                ],
            ],
        ])->assertRedirect();

        $voucher = PaymentVoucher::with(['lines.taxes'])->firstOrFail();

        $this->assertSame('USD', $voucher->currency_code);
        $this->assertSame('155.000000', $voucher->exchange_rate);
        $this->assertSame('1000.00', $voucher->subtotal_amount);
        $this->assertSame('150.00', $voucher->vat_amount);
        $this->assertSame('50.00', $voucher->excise_amount);
        $this->assertSame('30.00', $voucher->wht_amount);
        $this->assertSame('1170.00', $voucher->total_amount);
        $this->assertSame('181350.00', $voucher->total_etb);
        $this->assertCount(3, $voucher->lines->first()->taxes);

        $this->post(route('payment-vouchers.post', $voucher))->assertRedirect();
        $voucher->refresh();

        $this->assertSame('posted', $voucher->status);

        $je = $voucher->journalEntry;

        $this->assertNotNull($je);
        $this->assertSame('posted', $je->status);
        $this->assertSame('USD', $je->currency_code);
        $this->assertSame('155.000000', $je->exchange_rate);

        // Debits = 155,000 Expense + 23,250 Input VAT + 7,750 Excise Expense.
        // Credits = 4,650 WHT Payable + 181,350 Bank.
        $this->assertSame('186000.00', $je->total_debit);
        $this->assertSame('186000.00', $je->total_credit);

        // Verify General Ledger uses ETB amounts.
        $this->get(route('general-ledger.index', [
            'account_id' => $this->expenseAccount->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('closingBalance', '155000.00'));

        // Verify Trial Balance remains balanced in ETB.
        $this->get(route('trial-balance.index', [
            'as_of_date' => '2026-12-31',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('totalDebit', '186000.00')
                ->where('totalCredit', '186000.00')
                ->where('isBalanced', true));
    }

    public function test_payable_settlement_payment_voucher_blocks_input_vat_and_excise_while_allowing_wht(): void
    {
        $this->post(route('payment-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'payee_name' => 'Vendor Co',
            'bank_account_id' => $this->bankAccount->id,
            'payment_method' => 'bank_transfer',
            'payment_type' => 'payable_settlement',
            'currency_code' => 'ETB',
            'lines' => [
                [
                    'account_id' => $this->payableAccount->id,
                    'description' => 'Settle invoice #44',
                    'amount' => '1000.00',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [
                        ['tax_code' => 'vat_15'],
                    ],
                ],
            ],
        ])->assertSessionHasErrors('lines.0.taxes');

        // Direct expense payment using a liability account also blocks Excise.
        $this->post(route('cash-payment-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'payee_name' => 'Vendor Co',
            'cash_account_id' => $this->cashAccount->id,
            'payment_method' => 'cash',
            'payment_type' => 'direct_expense',
            'currency_code' => 'ETB',
            'lines' => [
                [
                    'account_id' => $this->payableAccount->id,
                    'description' => 'Liability line',
                    'amount' => '1000.00',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [
                        ['tax_code' => 'excise', 'manual_amount' => '50.00'],
                    ],
                ],
            ],
        ])->assertSessionHasErrors('lines.0.taxes');

        // Settling payable with WHT 3% deduction:
        // DR Payable 1,000 / CR WHT Payable 30 / CR Bank 970.
        $this->post(route('payment-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'payee_name' => 'Vendor Co',
            'bank_account_id' => $this->bankAccount->id,
            'payment_method' => 'bank_transfer',
            'payment_type' => 'payable_settlement',
            'currency_code' => 'ETB',
            'lines' => [
                [
                    'account_id' => $this->payableAccount->id,
                    'description' => 'Liability line',
                    'amount' => '1000.00',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [
                        ['tax_code' => 'wht_3'],
                    ],
                ],
            ],
        ])->assertRedirect();

        $pv = PaymentVoucher::firstOrFail();

        $this->post(route('payment-vouchers.post', $pv))->assertRedirect();

        $je = $pv->fresh()->journalEntry;

        $this->assertSame('1000.00', $je->total_debit);
        $this->assertSame('1000.00', $je->total_credit);
        $this->assertSame('970.00', $pv->fresh()->total_amount);

        // Input VAT must NOT be debited.
        $inputVatAccount = Account::where('name', 'Input VAT')->firstOrFail();

        $this->assertSame(
            0,
            $je->lines()->where('account_id', $inputVatAccount->id)->count()
        );
    }

    public function test_cash_payment_voucher_and_petty_cash_payment_voucher_with_eur_and_taxes_post_cleanly(): void
    {
        // Cash Payment Voucher in EUR @ 165 with 30% WHT.
        $this->post(route('cash-payment-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'payee_name' => 'Luxury Supplies',
            'cash_account_id' => $this->cashAccount->id,
            'payment_method' => 'cash',
            'currency_code' => 'EUR',
            'exchange_rate' => '165',
            'lines' => [
                [
                    'account_id' => $this->expenseAccount->id,
                    'description' => 'Taxed 30% WHT item',
                    'amount' => '200.00',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [
                        ['tax_code' => 'wht_30'],
                    ],
                ],
            ],
        ])->assertRedirect();

        $cpv = CashPaymentVoucher::firstOrFail();

        $this->post(route('cash-payment-vouchers.post', $cpv))->assertRedirect();
        $cpv->refresh();

        $this->assertSame('140.00', $cpv->total_amount);
        $this->assertSame('23100.00', $cpv->total_etb);
        $this->assertSame('33000.00', $cpv->journalEntry->total_debit);
        $this->assertSame('33000.00', $cpv->journalEntry->total_credit);

        // Petty Cash Payment Voucher in legacy ETB mode.
        // Omitted currency defaults to ETB @ 1.
        $this->post(route('petty-cash-payment-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'payee_name' => 'Courier',
            'petty_cash_account_id' => $this->pettyCashAccount->id,
            'lines' => [
                [
                    'account_id' => $this->expenseAccount->id,
                    'description' => 'Local delivery',
                    'amount' => '100.00',
                    'taxes' => [
                        ['tax_code' => 'vat_0'],
                        ['tax_code' => 'vat_15'],
                    ],
                ],
            ],
        ])->assertRedirect();

        $pcpv = PettyCashPaymentVoucher::firstOrFail();

        $this->post(route('petty-cash-payment-vouchers.post', $pcpv))->assertRedirect();
        $pcpv->refresh();

        $this->assertSame('ETB', $pcpv->currency_code);
        $this->assertSame('115.00', $pcpv->total_amount);
        $this->assertSame('115.00', $pcpv->journalEntry->total_debit);
        $this->assertSame('115.00', $pcpv->journalEntry->total_credit);
    }

    public function test_cash_receipt_voucher_and_cash_sales_invoice_post_output_vat_wht_receivable_and_excise_payable(): void
    {
        // Cash Sales Invoice in GBP @ 190:
        // 1,000 + 150 VAT + 50 Excise - 30 WHT = 1,170 GBP.
        // Total settlement = 222,300 ETB.
        $this->post(route('cash-sales-invoices.store'), [
            'invoice_date' => '2026-12-10',
            'customer_name' => 'Acme Buyer',
            'receiving_account_id' => $this->bankAccount->id,
            'payment_method' => 'bank_transfer',
            'currency_code' => 'GBP',
            'exchange_rate' => '190',
            'lines' => [
                [
                    'account_id' => $this->revenueAccount->id,
                    'description' => 'Consulting package',
                    'amount' => '1000.00',
                    'taxes' => [
                        ['tax_code' => 'vat_15'],
                        ['tax_code' => 'wht_3'],
                        ['tax_code' => 'excise', 'manual_amount' => '50.00'],
                    ],
                ],
            ],
        ])->assertRedirect();

        $csi = CashSalesInvoice::firstOrFail();

        $this->post(route('cash-sales-invoices.post', $csi))->assertRedirect();
        $csi->refresh();

        $this->assertSame('1170.00', $csi->total_amount);
        $this->assertSame('222300.00', $csi->total_etb);
        $this->assertSame('228000.00', $csi->journalEntry->total_debit);
        $this->assertSame('228000.00', $csi->journalEntry->total_credit);

        // Cash Receipt Voucher in ETB with 15% VAT.
        $this->post(route('cash-receipt-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'received_from' => 'Walk-in Client',
            'receiving_account_id' => $this->cashAccount->id,
            'payment_method' => 'cash',
            'currency_code' => 'ETB',
            'lines' => [
                [
                    'account_id' => $this->revenueAccount->id,
                    'description' => 'Service fee',
                    'amount' => '1000.00',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [
                        ['tax_code' => 'vat_15'],
                    ],
                ],
            ],
        ])->assertRedirect();

        $crv = CashReceiptVoucher::firstOrFail();

        $this->post(route('cash-receipt-vouchers.post', $crv))->assertRedirect();
        $crv->refresh();

        $this->assertSame('1150.00', $crv->total_amount);
        $this->assertSame('1150.00', $crv->journalEntry->total_debit);
        $this->assertSame('1150.00', $crv->journalEntry->total_credit);
    }

    public function test_journal_voucher_converts_foreign_currency_lines_to_balanced_etb(): void
    {
        $this->post(route('journal-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'currency_code' => 'USD',
            'exchange_rate' => '155.333',
            'narration' => 'FX adjustment',
            'lines' => [
                [
                    'account_id' => $this->expenseAccount->id,
                    'description' => 'Half 1',
                    'debit' => '50.01',
                    'credit' => '0',
                ],
                [
                    'account_id' => $this->expenseAccount->id,
                    'description' => 'Half 2',
                    'debit' => '50.01',
                    'credit' => '0',
                ],
                [
                    'account_id' => $this->bankAccount->id,
                    'description' => 'USD Outflow',
                    'debit' => '0',
                    'credit' => '100.02',
                ],
            ],
        ])->assertRedirect();

        $jv = JournalVoucher::firstOrFail();

        $this->assertSame('USD', $jv->currency_code);
        $this->assertSame('100.02', $jv->total_debit_currency);
        $this->assertSame('100.02', $jv->total_credit_currency);
        $this->assertSame($jv->total_debit_etb, $jv->total_credit_etb);

        $this->post(route('journal-vouchers.post', $jv))->assertRedirect();

        $jv->refresh();

        $this->assertSame('posted', $jv->status);
        $this->assertSame(
            $jv->journalEntry->total_debit,
            $jv->journalEntry->total_credit
        );
    }

    public function test_journal_voucher_preserves_cash_flow_classification_when_posted(): void
    {
        $this->post(route('journal-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'currency_code' => 'ETB',
            'narration' => 'Cash flow classification test',
            'lines' => [
                [
                    'account_id' => $this->expenseAccount->id,
                    'description' => 'Operating expense',
                    'debit' => '500.00',
                    'credit' => '0.00',
                    'cash_flow_activity' => 'operating',
                ],
                [
                    'account_id' => $this->bankAccount->id,
                    'description' => 'Equipment purchase',
                    'debit' => '0.00',
                    'credit' => '500.00',
                    'cash_flow_activity' => 'investing',
                ],
            ],
        ])->assertRedirect();

        $voucher = JournalVoucher::with('lines')->firstOrFail();

        $this->assertSame(
            'operating',
            $voucher->lines->firstWhere(
                'description',
                'Operating expense'
            )->cash_flow_activity
        );

        $this->assertSame(
            'investing',
            $voucher->lines->firstWhere(
                'description',
                'Equipment purchase'
            )->cash_flow_activity
        );

        $this->post(route('journal-vouchers.post', $voucher))->assertRedirect();

        $journalEntry = $voucher->fresh()->journalEntry->load('lines');

        $this->assertSame('posted', $journalEntry->status);

        $this->assertSame(
            'operating',
            $journalEntry->lines->firstWhere(
                'description',
                'Operating expense'
            )->cash_flow_activity
        );

        $this->assertSame(
            'investing',
            $journalEntry->lines->firstWhere(
                'description',
                'Equipment purchase'
            )->cash_flow_activity
        );
    }

    public function test_journal_voucher_supports_multi_tax_selection_calculation_posting_and_filtering(): void
    {
        // Debit Expense 1,000 USD @ 155:
        // 15% VAT (+150), 3% WHT (-30), Excise (+50).
        // Expense + VAT + Excise = 1,200 USD.
        // WHT payable 30 + Supplier payable 1,170 = 1,200 USD.
        $this->post(route('journal-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'currency_code' => 'USD',
            'exchange_rate' => '155',
            'narration' => 'Taxed JV accrual',
            'lines' => [
                [
                    'account_id' => $this->expenseAccount->id,
                    'description' => 'Imported service',
                    'debit' => '1000.00',
                    'credit' => '0.00',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [
                        ['tax_code' => 'vat_15'],
                        ['tax_code' => 'wht_3'],
                        ['tax_code' => 'excise', 'manual_amount' => '50.00'],
                    ],
                ],
                [
                    'account_id' => $this->payableAccount->id,
                    'description' => 'Supplier payable',
                    'debit' => '0.00',
                    'credit' => '1170.00',
                ],
            ],
        ])->assertRedirect();

        $jv = JournalVoucher::latest('id')->firstOrFail();

        $this->assertSame('1200.00', $jv->total_debit_currency);
        $this->assertSame('1200.00', $jv->total_credit_currency);
        $this->assertSame('186000.00', $jv->total_debit_etb);
        $this->assertSame('186000.00', $jv->total_credit_etb);

        $this->get(route('journal-vouchers.show', $jv))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/JournalVouchers/Show')
                ->has('taxBreakdown.items', 3)
                ->where('taxBreakdown.total_tax_amount', '230.00'));

        $this->post(route('journal-vouchers.post', $jv))->assertRedirect();

        $jv->refresh();

        $je = $jv->journalEntry->load('lines');

        $this->assertSame('186000.00', $je->total_debit);
        $this->assertSame('186000.00', $je->total_credit);

        $vat15Id = Tax::where('code', 'vat_15')->value('id');
        $wht3Id = Tax::where('code', 'wht_3')->value('id');
        $exciseId = Tax::where('code', 'excise')->value('id');

        $this->assertSame(
            '23250.00',
            $je->lines->firstWhere('tax_id', $vat15Id)?->debit
        );

        $this->assertSame(
            '4650.00',
            $je->lines->firstWhere('tax_id', $wht3Id)?->credit
        );

        $this->assertSame(
            '7750.00',
            $je->lines->firstWhere('tax_id', $exciseId)?->debit
        );

        // Journal Entry Show renders Source Voucher Tax Breakdown for JV too.
        $this->get(route('journal-entries.show', $je))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('sourceVoucher.type_label', 'Journal Voucher')
                ->has('taxBreakdown.items', 3));

        // Tax filter in Journal Entries and General Ledger matches posted JV.
        $this->get(route('journal-entries.index', ['tax_id' => $vat15Id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('entries.total', 1)
                ->where('entries.data.0.id', $je->id));

        $this->get('/general-ledger?account_id=all&tax_id=' . $vat15Id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('allAccountsSummary.total_debit', '186000.00')
                ->where('allAccountsSummary.total_credit', '186000.00'));

        // Liability debit line cannot claim Input VAT.
        $this->post(route('journal-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'currency_code' => 'ETB',
            'lines' => [
                [
                    'account_id' => $this->payableAccount->id,
                    'debit' => '100.00',
                    'credit' => '0.00',
                    'taxes' => [
                        ['tax_code' => 'vat_15'],
                    ],
                ],
                [
                    'account_id' => $this->bankAccount->id,
                    'debit' => '0.00',
                    'credit' => '115.00',
                ],
            ],
        ])->assertSessionHasErrors('lines.0.taxes');
    }

    public function test_backend_rejects_invalid_exchange_rates_negative_excise_and_unmapped_tax_accounts(): void
    {
        // Foreign currency with zero or negative exchange rate.
        $this->post(route('payment-vouchers.store'), [
            'voucher_date' => '2026-12-10',
            'payee_name' => 'Test',
            'bank_account_id' => $this->bankAccount->id,
            'payment_method' => 'bank_transfer',
            'currency_code' => 'USD',
            'exchange_rate' => '0',
            'lines' => [
                [
                    'account_id' => $this->expenseAccount->id,
                    'amount' => '100.00',
                    'cash_flow_activity' => 'operating',
                ],
            ],
        ])->assertSessionHasErrors('exchange_rate');

        // Negative excise amount rejected.
        $this->post(route('cash-sales-invoices.store'), [
            'invoice_date' => '2026-12-10',
            'customer_name' => 'Buyer',
            'receiving_account_id' => $this->cashAccount->id,
            'payment_method' => 'cash',
            'currency_code' => 'ETB',
            'lines' => [
                [
                    'account_id' => $this->revenueAccount->id,
                    'amount' => '100.00',
                    'taxes' => [
                        ['tax_code' => 'excise', 'manual_amount' => '-5.00'],
                    ],
                ],
            ],
        ])->assertSessionHasErrors('lines.0.taxes.0.manual_amount');

        // Unmapped tax account blocks posting cleanly.
        Tax::where('code', 'vat_15')->update([
            'output_account_id' => null,
        ]);

        $this->post(route('cash-sales-invoices.store'), [
            'invoice_date' => '2026-12-10',
            'customer_name' => 'Unmapped Test',
            'receiving_account_id' => $this->cashAccount->id,
            'payment_method' => 'cash',
            'currency_code' => 'ETB',
            'lines' => [
                [
                    'account_id' => $this->revenueAccount->id,
                    'amount' => '100.00',
                    'taxes' => [
                        ['tax_code' => 'vat_15'],
                    ],
                ],
            ],
        ])->assertRedirect();

        $csi = CashSalesInvoice::latest('id')->firstOrFail();

        $this->post(route('cash-sales-invoices.post', $csi))
            ->assertSessionHasErrors('taxes');

        $this->assertSame('draft', $csi->fresh()->status);
    }
}
