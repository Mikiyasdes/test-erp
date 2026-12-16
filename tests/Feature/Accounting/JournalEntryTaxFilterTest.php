<?php

namespace Tests\Feature\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\Tax;
use App\Models\User;
use App\Services\Accounting\CashPaymentVoucherService;
use App\Services\Accounting\CashReceiptVoucherService;
use App\Services\Accounting\CashSalesInvoiceService;
use App\Services\Accounting\FiscalYearService;
use App\Services\Accounting\JournalEntryService;
use App\Services\Accounting\PaymentVoucherService;
use App\Services\Accounting\PettyCashPaymentVoucherService;
use Database\Seeders\TaxAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class JournalEntryTaxFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $bank;

    private Account $cash;

    private Account $pettyCash;

    private Account $expense;

    private Account $revenue;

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

        // Cash-equivalent settlement accounts.
        $this->bank = Account::create([
            'code' => '1121',
            'name' => 'Bank',
            'type' => 'asset',
            'is_group' => false,
            'is_active' => true,
            'is_cash_equivalent' => true,
        ]);

        $this->cash = Account::create([
            'code' => '1111',
            'name' => 'Cash',
            'type' => 'asset',
            'is_group' => false,
            'is_active' => true,
            'is_cash_equivalent' => true,
        ]);

        $this->pettyCash = Account::create([
            'code' => '1115',
            'name' => 'Petty Cash',
            'type' => 'asset',
            'is_group' => false,
            'is_active' => true,
            'is_cash_equivalent' => true,
        ]);

        $this->expense = Account::create([
            'code' => '5110',
            'name' => 'Rent Expense',
            'type' => 'expense',
            'is_group' => false,
            'is_active' => true,
        ]);

        $this->revenue = Account::create([
            'code' => '4110',
            'name' => 'Sales Revenue',
            'type' => 'revenue',
            'is_group' => false,
            'is_active' => true,
        ]);

        $this->seed(TaxAccountSeeder::class);
    }

    public function test_journal_entry_update_and_reversal_preserve_cash_flow_classifications(): void
    {
        $service = app(JournalEntryService::class);

        // Create a draft journal entry with an Operating classification.
        $entry = $service->create([
            'entry_date' => '2026-12-10',
            'description' => 'Cash flow classification lifecycle test',
            'lines' => [
                [
                    'account_id' => $this->expense->id,
                    'description' => 'Office expense',
                    'debit' => '500.00',
                    'credit' => '0.00',
                    'cash_flow_activity' => 'operating',
                ],
                [
                    'account_id' => $this->bank->id,
                    'description' => 'Bank payment',
                    'debit' => '0.00',
                    'credit' => '500.00',
                    'cash_flow_activity' => 'operating',
                ],
            ],
        ], $this->user->id);

        // Update the draft and change the classification.
        $updated = $service->update($entry->id, [
            'entry_date' => '2026-12-10',
            'description' => 'Updated cash flow classification',
            'lines' => [
                [
                    'account_id' => $this->expense->id,
                    'description' => 'Equipment depreciation',
                    'debit' => '500.00',
                    'credit' => '0.00',
                    'cash_flow_activity' => 'investing',
                ],
                [
                    'account_id' => $this->bank->id,
                    'description' => 'Equipment payment',
                    'debit' => '0.00',
                    'credit' => '500.00',
                    'cash_flow_activity' => 'investing',
                ],
            ],
        ], $this->user->id);

        $this->assertSame(
            ['investing', 'investing'],
            $updated->lines->pluck('cash_flow_activity')->all()
        );

        // Post the updated entry.
        $posted = $service->post($updated->id, $this->user->id);

        $this->assertSame('posted', $posted->status);

        // Reverse the posted entry.
        $reversal = $service->reverse($posted->id, $this->user->id);

        $this->assertSame('posted', $reversal->status);

        // Reversal must preserve classifications and swap debit/credit.
        $this->assertSame(
            ['investing', 'investing'],
            $reversal->lines->pluck('cash_flow_activity')->all()
        );

        $this->assertSame('0.00', $reversal->lines->first()->debit);
        $this->assertSame('500.00', $reversal->lines->first()->credit);
    }

    public function test_journal_entries_can_be_filtered_by_each_tax_across_all_voucher_modules_and_preserve_pagination(): void
    {
        $pvService = app(PaymentVoucherService::class);
        $cpvService = app(CashPaymentVoucherService::class);
        $crvService = app(CashReceiptVoucherService::class);
        $csiService = app(CashSalesInvoiceService::class);
        $pcpvService = app(PettyCashPaymentVoucherService::class);
        $jeService = app(JournalEntryService::class);

        // 1. PV with VAT 15%.
        $pv = $pvService->create([
            'voucher_date' => '2026-12-01',
            'payee_name' => 'PV Vendor',
            'bank_account_id' => $this->bank->id,
            'payment_method' => 'bank_transfer',
            'lines' => [
                [
                    'account_id' => $this->expense->id,
                    'amount' => '100',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [
                        ['tax_code' => 'vat_15'],
                    ],
                ],
            ],
        ], $this->user->id);

        $pv = $pvService->post($pv->id, $this->user->id);

        // 2. CPV with WHT 30%.
        $cpv = $cpvService->create([
            'voucher_date' => '2026-12-02',
            'payee_name' => 'CPV Vendor',
            'cash_account_id' => $this->cash->id,
            'payment_method' => 'cash',
            'lines' => [
                [
                    'account_id' => $this->expense->id,
                    'amount' => '200',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [
                        ['tax_code' => 'wht_30'],
                    ],
                ],
            ],
        ], $this->user->id);

        $cpv = $cpvService->post($cpv->id, $this->user->id);

        // 3. CRV with WHT 3%.
        $crv = $crvService->create([
            'voucher_date' => '2026-12-03',
            'received_from' => 'CRV Customer',
            'receiving_account_id' => $this->cash->id,
            'payment_method' => 'cash',
            'lines' => [
                [
                    'account_id' => $this->revenue->id,
                    'amount' => '300',
                    'cash_flow_activity' => 'operating',
                    'taxes' => [
                        ['tax_code' => 'wht_3'],
                    ],
                ],
            ],
        ], $this->user->id);

        $crv = $crvService->post($crv->id, $this->user->id);

        // 4. CSI with Excise.
        // CSI defaults its allocation cash-flow classification to operating.
        $csi = $csiService->create([
            'invoice_date' => '2026-12-04',
            'customer_name' => 'CSI Buyer',
            'receiving_account_id' => $this->bank->id,
            'payment_method' => 'bank_transfer',
            'lines' => [
                [
                    'account_id' => $this->revenue->id,
                    'amount' => '400',
                    'taxes' => [
                        [
                            'tax_code' => 'excise',
                            'manual_amount' => '25',
                        ],
                    ],
                ],
            ],
        ], $this->user->id);

        $csi = $csiService->post($csi->id, $this->user->id);

        // 5. PCPV with VAT 15% + Excise.
        // PCPV defaults its allocation cash-flow classification to operating.
        $pcpv = $pcpvService->create([
            'voucher_date' => '2026-12-05',
            'payee_name' => 'PCPV Courier',
            'petty_cash_account_id' => $this->pettyCash->id,
            'lines' => [
                [
                    'account_id' => $this->expense->id,
                    'amount' => '50',
                    'taxes' => [
                        ['tax_code' => 'vat_15'],
                        [
                            'tax_code' => 'excise',
                            'manual_amount' => '5',
                        ],
                    ],
                ],
            ],
        ], $this->user->id);

        $pcpv = $pcpvService->post($pcpv->id, $this->user->id);

        // 6. Manual / JV-style tax-tagged entry (e.g. VAT 15%).
        $vat15Id = Tax::where('code', 'vat_15')->value('id');
        $wht30Id = Tax::where('code', 'wht_30')->value('id');
        $wht3Id = Tax::where('code', 'wht_3')->value('id');
        $exciseId = Tax::where('code', 'excise')->value('id');

        $manualVat15Je = $jeService->create([
            'entry_date' => '2026-12-06',
            'description' => 'Untaxed description text',
            'lines' => [
                [
                    'account_id' => $this->expense->id,
                    'tax_id' => $vat15Id,
                    'debit' => '15.00',
                    'credit' => '0.00',
                ],
                [
                    'account_id' => $this->cash->id,
                    'debit' => '0.00',
                    'credit' => '15.00',
                ],
            ],
        ], $this->user->id);

        // Untaxed JE whose description contains "VAT 15%" (must NOT match tax filter).
        $decoyJe = $jeService->create([
            'entry_date' => '2026-12-07',
            'description' => 'Adjustment mentioning VAT 15% in text only',
            'lines' => [
                [
                    'account_id' => $this->expense->id,
                    'debit' => '10.00',
                    'credit' => '0.00',
                ],
                [
                    'account_id' => $this->cash->id,
                    'debit' => '0.00',
                    'credit' => '10.00',
                ],
            ],
        ], $this->user->id);

        // Filter by VAT 15% -> PV, PCPV, and manualVat15Je (NOT decoyJe!).
        $this->get(route('journal-entries.index', ['tax_id' => $vat15Id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('taxes', 5)
                ->where('entries.total', 3)
                ->where('entries.data', function ($items) use ($pv, $pcpv, $manualVat15Je, $decoyJe) {
                    $ids = collect($items)->pluck('id')->all();

                    return in_array($pv->journal_entry_id, $ids, true)
                        && in_array($pcpv->journal_entry_id, $ids, true)
                        && in_array($manualVat15Je->id, $ids, true)
                        && ! in_array($decoyJe->id, $ids, true);
                }));

        // Filter by WHT 30% -> CPV only.
        $this->get(route('journal-entries.index', ['tax_id' => $wht30Id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('entries.total', 1)
                ->where('entries.data.0.id', $cpv->journal_entry_id));

        // Filter by WHT 3% -> CRV only.
        $this->get(route('journal-entries.index', ['tax_id' => $wht3Id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('entries.total', 1)
                ->where('entries.data.0.id', $crv->journal_entry_id));

        // Filter by Excise -> CSI and PCPV.
        $this->get(route('journal-entries.index', ['tax_id' => $exciseId]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('entries.total', 2));

        // Combined filter: VAT 15% + status=posted + search='PV-'.
        $this->get(route('journal-entries.index', [
            'tax_id' => $vat15Id,
            'status' => 'posted',
            'search' => $pv->voucher_number,
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('entries.total', 1)
                ->where('entries.data.0.id', $pv->journal_entry_id));

        // Pagination preserves tax_id across pages (>15 entries).
        for ($i = 0; $i < 15; $i++) {
            $jeService->create([
                'entry_date' => '2026-12-08',
                'description' => "Bulk VAT15 #{$i}",
                'lines' => [
                    [
                        'account_id' => $this->expense->id,
                        'tax_id' => $vat15Id,
                        'debit' => '5.00',
                        'credit' => '0.00',
                    ],
                    [
                        'account_id' => $this->cash->id,
                        'debit' => '0.00',
                        'credit' => '5.00',
                    ],
                ],
            ], $this->user->id);
        }

        $this->get(route('journal-entries.index', [
            'tax_id' => $vat15Id,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('entries.current_page', 2)
                ->where('filters.tax_id', (string) $vat15Id)
                ->where('entries.prev_page_url', fn (string $url) => str_contains($url, "tax_id={$vat15Id}")));
    }
}