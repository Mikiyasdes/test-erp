<?php

namespace Tests\Feature\Accounting;

use App\Models\Accounting\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use App\Services\Accounting\FiscalYearService;
use App\Services\Accounting\JournalEntryService;
use App\Services\Accounting\PaymentVoucherService;
class AccountingModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounting_pages_render_for_authenticated_verified_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('accounts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/Accounts/Index')
                ->has('accounts'));

        $this->actingAs($user)
            ->get(route('journal-entries.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/JournalEntries/Index')
                ->has('entries.data'));

        $this->assertFalse(Route::has('journal-entries.create'));
        $this->assertFalse(Route::has('journal-entries.store'));
        $this->assertFalse(Route::has('journal-entries.reverse'));
        $this->assertTrue(Route::has('journal-entries.edit'));
        $this->assertTrue(Route::has('journal-entries.update'));

        $this->actingAs($user)
            ->get(route('general-ledger.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/GeneralLedger/Index')
                ->has('accounts')
                ->has('transactions'));

        $this->actingAs($user)
            ->get(route('trial-balance.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/TrialBalance/Index')
                ->has('accounts')
                ->where('isBalanced', true));
    }

    public function test_accounts_journal_entries_edit_general_ledger_and_trial_balance_workflow_works_end_to_end(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Configure and open the 2026 fiscal year for this workflow.
$fiscalYear = app(FiscalYearService::class)->create([
    'name' => 'Fiscal Year 2026',
    'code' => 'FY-2026',
    'start_date' => '2026-01-01',
    'end_date' => '2026-12-31',
], $user->id);

$fiscalYear = app(FiscalYearService::class)->open($fiscalYear);

        // 1. Create parent group account and two child ledger accounts
        $this->post(route('accounts.store'), [
            'code' => '1000',
            'name' => 'Assets',
            'type' => 'asset',
            'is_group' => true,
            'is_active' => true,
        ])->assertRedirect(route('accounts.index'));

        $assetsGroup = Account::where('code', '1000')->firstOrFail();

        $this->post(route('accounts.store'), [
            'code' => '1110',
            'name' => 'Cash on Hand',
            'type' => 'asset',
            'parent_id' => $assetsGroup->id,
            'is_group' => false,
            'is_active' => true,
        ])->assertRedirect(route('accounts.index'));

        $this->post(route('accounts.store'), [
            'code' => '4000',
            'name' => 'Sales Revenue',
            'type' => 'revenue',
            'is_group' => false,
            'is_active' => true,
        ])->assertRedirect(route('accounts.index'));

        $cash = Account::where('code', '1110')->firstOrFail();
        $revenue = Account::where('code', '4000')->firstOrFail();

        // 2. Create a balanced draft journal entry via JournalEntryService (as vouchers do)
        $entry = app(JournalEntryService::class)->create([
            'entry_date' => '2026-12-01',
            'reference' => 'INV-1001',
            'description' => 'Cash sale',
            'lines' => [
                [
                    'account_id' => $cash->id,
                    'description' => 'Cash received',
                    'debit' => 500,
                    'credit' => 0,
                ],
                [
                    'account_id' => $revenue->id,
                    'description' => 'Product revenue',
                    'debit' => 0,
                    'credit' => 500,
                ],
            ],
        ], $user->id);

        $this->assertSame('draft', $entry->status);

        
        // 3. View and edit the draft journal entry
        $this->get(route('journal-entries.show', $entry))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/JournalEntries/Show')
                ->where('entry.id', $entry->id));

        $this->get(route('journal-entries.edit', $entry))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/JournalEntries/Edit')
                ->where('entry.id', $entry->id)
                ->has('accounts')
                ->has('taxes'));

        // 4. Unbalanced draft edits must be rejected
        $this->put(route('journal-entries.update', $entry), [
            'entry_date' => '2026-12-01',
            'reference' => 'INV-1001-REV',
            'description' => 'Unbalanced edit attempt',
            'lines' => [
                ['account_id' => $cash->id, 'debit' => '750.00', 'credit' => '0.00'],
                ['account_id' => $revenue->id, 'debit' => '0.00', 'credit' => '500.00'],
            ],
        ])->assertSessionHasErrors('lines');

        // 5. Balanced draft edits must succeed
        $this->put(route('journal-entries.update', $entry), [
            'entry_date' => '2026-12-02',
            'reference' => 'INV-1001-ADJ',
            'reference_number' => 'REF-750',
            'description' => 'Corrected cash sale',
            'lines' => [
                [
                    'account_id' => $cash->id,
                    'description' => 'Corrected cash received',
                    'debit' => '750.00',
                    'credit' => '0.00',
                ],
                [
                    'account_id' => $revenue->id,
                    'description' => 'Corrected revenue',
                    'debit' => '0.00',
                    'credit' => '750.00',
                ],
            ],
        ])->assertRedirect(route('journal-entries.show', $entry->id));

        $entry->refresh();

        $this->assertSame('draft', $entry->status);
        $this->assertSame('750.00', $entry->total_debit);
        $this->assertSame('750.00', $entry->total_credit);
        $this->assertSame('INV-1001-ADJ', $entry->reference);

        // 6. Post the corrected journal entry
        $this->post(route('journal-entries.post', $entry))
            ->assertRedirect(route('journal-entries.show', $entry->id));

        $entry->refresh();

        $this->assertSame('posted', $entry->status);

        // 7. General Ledger reflects the corrected posted entry
        $this->get(route('general-ledger.index', [
            'account_id' => $cash->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/GeneralLedger/Index')
                ->where('selectedAccountId', $cash->id)
                ->where('closingBalance', '750.00')
                ->has('transactions', 1)
                ->where('transactions.0.journal_entry_id', $entry->id)
                ->where('transactions.0.debit', '750.00'));

        // 8. Trial Balance reflects the corrected posted entry
        $this->get(route('trial-balance.index', [
            'as_of_date' => '2026-12-31',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/TrialBalance/Index')
                ->where('totalDebit', '750.00')
                ->where('totalCredit', '750.00')
                ->where('isBalanced', true));

        // 9. Posted journal entries must reject direct edits
        $this->put(route('journal-entries.update', $entry), [
            'entry_date' => '2026-12-02',
            'reference' => 'INV-1001-POSTED-EDIT',
            'description' => 'Attempt to modify posted entry',
            'lines' => [
                ['account_id' => $cash->id, 'debit' => '800.00', 'credit' => '0.00'],
                ['account_id' => $revenue->id, 'debit' => '0.00', 'credit' => '800.00'],
            ],
        ])->assertSessionHasErrors('status');

        $entry->refresh();

        $this->assertSame('posted', $entry->status);
        $this->assertSame('750.00', $entry->total_debit);
        $this->assertSame('750.00', $entry->total_credit);
        $this->assertSame('INV-1001-ADJ', $entry->reference);

    }
}