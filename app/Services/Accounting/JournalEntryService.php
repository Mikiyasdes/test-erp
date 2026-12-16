<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\AccountingPeriod;
use App\Models\Accounting\FiscalYear;
use App\Models\Accounting\JournalEntry;
use App\Support\Accounting\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JournalEntryService
{
    /**
     * Create a balanced journal entry with its lines.
     * All ledger amounts are stored in base ETB.
     */
    public function create(array $data, int $userId): JournalEntry
    {
        return DB::transaction(function () use ($data, $userId) {
            $totalDebit = '0.00';
            $totalCredit = '0.00';

            // Validate accounts and calculate totals.
            foreach ($data['lines'] as $line) {
                $account = Account::whereKey($line['account_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$account || !$account->is_active) {
                    throw ValidationException::withMessages([
                        'lines' => 'One or more selected accounts are inactive or unavailable.',
                    ]);
                }

                if ($account->is_group) {
                    throw ValidationException::withMessages([
                        'lines' => 'Journal entries can only use ledger accounts, not group accounts.',
                    ]);
                }

                $cashFlowActivity = $line['cash_flow_activity'] ?? null;

                if (
                    $cashFlowActivity !== null
                    && !in_array($cashFlowActivity, [
                        'operating',
                        'investing',
                        'financing',
                    ], true)
                ) {
                    throw ValidationException::withMessages([
                        'lines' => 'Invalid cash flow activity classification.',
                    ]);
                }

                $debit = Money::round($line['debit'] ?? 0, 2);
                $credit = Money::round($line['credit'] ?? 0, 2);

                if (
                    (Money::comp($debit, '0.00', 2) > 0
                        && Money::comp($credit, '0.00', 2) > 0)
                    || (Money::comp($debit, '0.00', 2) <= 0
                        && Money::comp($credit, '0.00', 2) <= 0)
                ) {
                    throw ValidationException::withMessages([
                        'lines' => 'Each line must contain either a debit or credit amount, but not both.',
                    ]);
                }

                $totalDebit = Money::add($totalDebit, $debit, 2);
                $totalCredit = Money::add($totalCredit, $credit, 2);
            }

            // Verify double-entry accounting equality.
            if (Money::comp($totalDebit, $totalCredit, 2) !== 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Total debit must equal total credit.',
                ]);
            }

            // Generate a temporary journal entry number.
            $entryNumber = 'JE-' . now()->format('Ym') . '-' . strtoupper(uniqid());

            // Create the journal entry header.
            $entry = JournalEntry::create([
                'entry_number' => $entryNumber,
                'entry_date' => $data['entry_date'],
                'reference' => $data['reference'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'description' => $data['description'] ?? null,
                'currency_code' => $data['currency_code'] ?? 'ETB',
                'exchange_rate' => $data['exchange_rate'] ?? '1.000000',
                'status' => 'draft',
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'created_by' => $userId,
            ]);

            // Create journal entry lines.
            foreach ($data['lines'] as $index => $line) {
                $entry->lines()->create([
                    'line_number' => $index + 1,
                    'account_id' => $line['account_id'],
                    'tax_id' => $line['tax_id'] ?? null,
                    'description' => $line['description'] ?? null,
                    'debit' => Money::round($line['debit'] ?? 0, 2),
                    'credit' => Money::round($line['credit'] ?? 0, 2),
                    'cash_flow_activity' => $line['cash_flow_activity'] ?? null,
                ]);
            }

            return $entry->load('lines.account', 'creator');
        });
    }

    /**
     * Post a draft journal entry.
     */
    public function post(int $entryId, int $userId): JournalEntry
    {
        return DB::transaction(function () use ($entryId, $userId) {
            // Lock the journal entry to prevent simultaneous posting.
            $entry = JournalEntry::whereKey($entryId)
                ->lockForUpdate()
                ->firstOrFail();

            // Only draft entries can be posted.
            if ($entry->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft journal entries can be posted.',
                ]);
            }

            // Assign and validate the fiscal year and accounting period.
            $this->assignOpenAccountingPeriod($entry);

            // Load accounting lines and their accounts.
            $lines = $entry->lines()->with('account')->get();

            if ($lines->count() < 2) {
                throw ValidationException::withMessages([
                    'lines' => 'A journal entry must have at least two lines.',
                ]);
            }

            $totalDebit = '0.00';
            $totalCredit = '0.00';

            foreach ($lines as $line) {
                $account = $line->account;

                if (!$account || !$account->is_active || $account->is_group) {
                    throw ValidationException::withMessages([
                        'lines' => 'All journal lines must use active ledger accounts.',
                    ]);
                }

                $debit = Money::round((string) $line->debit, 2);
                $credit = Money::round((string) $line->credit, 2);

                if (
                    (Money::comp($debit, '0.00', 2) > 0
                        && Money::comp($credit, '0.00', 2) > 0)
                    || (Money::comp($debit, '0.00', 2) <= 0
                        && Money::comp($credit, '0.00', 2) <= 0)
                ) {
                    throw ValidationException::withMessages([
                        'lines' => 'Each line must contain either a debit or credit amount, but not both.',
                    ]);
                }

                $totalDebit = Money::add($totalDebit, $debit, 2);
                $totalCredit = Money::add($totalCredit, $credit, 2);
            }

            // Verify the accounting equation again before posting.
            if (Money::comp($totalDebit, $totalCredit, 2) !== 0) {
                throw ValidationException::withMessages([
                    'lines' => 'The journal entry is not balanced.',
                ]);
            }

            // Finalize the journal entry.
            $entry->update([
                'status' => 'posted',
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            return $entry->load('lines.account', 'creator', 'poster');
        });
    }

    /**
     * Assign an open fiscal year and accounting period based on entry date.
     */
    private function assignOpenAccountingPeriod(JournalEntry $entry): void
    {
        $fiscalYear = FiscalYear::query()
            ->whereDate('start_date', '<=', $entry->entry_date)
            ->whereDate('end_date', '>=', $entry->entry_date)
            ->lockForUpdate()
            ->first();

        if (!$fiscalYear) {
            throw ValidationException::withMessages([
                'entry_date' => 'The journal entry date does not belong to any configured fiscal year.',
            ]);
        }

        if ($fiscalYear->status !== 'open') {
            throw ValidationException::withMessages([
                'entry_date' => 'The fiscal year for this journal entry is not open.',
            ]);
        }

        $period = AccountingPeriod::query()
            ->where('fiscal_year_id', $fiscalYear->id)
            ->whereDate('start_date', '<=', $entry->entry_date)
            ->whereDate('end_date', '>=', $entry->entry_date)
            ->lockForUpdate()
            ->first();

        if (!$period) {
            throw ValidationException::withMessages([
                'entry_date' => 'No accounting period covers this journal entry date.',
            ]);
        }

        if ($period->status !== 'open') {
            throw ValidationException::withMessages([
                'entry_date' => 'The accounting period for this journal entry is closed.',
            ]);
        }

        $entry->update([
            'fiscal_year_id' => $fiscalYear->id,
            'accounting_period_id' => $period->id,
        ]);
    }

    /**
     * Reverse a posted journal entry.
     */
    public function reverse(int $entryId, int $userId): JournalEntry
    {
        return DB::transaction(function () use ($entryId, $userId) {
            // Lock the original entry.
            $original = JournalEntry::whereKey($entryId)
                ->lockForUpdate()
                ->firstOrFail();

            // Only posted entries can be reversed.
            if ($original->status !== 'posted') {
                throw ValidationException::withMessages([
                    'status' => 'Only posted journal entries can be reversed.',
                ]);
            }

            // Prevent duplicate reversals.
            $alreadyReversed = JournalEntry::where(
                'reverses_entry_id',
                $original->id
            )->exists();

            if ($alreadyReversed) {
                throw ValidationException::withMessages([
                    'status' => 'This journal entry has already been reversed.',
                ]);
            }

            $original->load('lines');

            // Create the reversal header.
            $reversal = JournalEntry::create([
                'entry_number' => 'JE-REV-' . strtoupper(uniqid()),
                'entry_date' => now()->toDateString(),
                'reference' => $original->entry_number,
                'description' => 'Reversal of ' . $original->entry_number,
                'currency_code' => $original->currency_code ?? 'ETB',
                'exchange_rate' => $original->exchange_rate ?? '1.000000',
                'status' => 'draft',
                'total_debit' => $original->total_credit,
                'total_credit' => $original->total_debit,
                'created_by' => $userId,
                'reverses_entry_id' => $original->id,
            ]);

            // Reverse every original accounting line.
            foreach ($original->lines as $index => $line) {
                $reversal->lines()->create([
                    'line_number' => $index + 1,
                    'account_id' => $line->account_id,
                    'tax_id' => $line->tax_id,
                    'description' => 'Reversal: ' . ($line->description ?? ''),
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'cash_flow_activity' => $line->cash_flow_activity,
                ]);
            }

            // Automatically post the reversal.
            return $this->post($reversal->id, $userId);
        });
    }

    /**
     * Update an existing draft journal entry.
     * Posted journal entries must be reversed instead of edited.
     */
    public function update(int $entryId, array $data, int $userId): JournalEntry
    {
        return DB::transaction(function () use ($entryId, $data) {
            $entry = JournalEntry::whereKey($entryId)
                ->lockForUpdate()
                ->firstOrFail();

            // Prevent modification of posted or reversed entries.
            if ($entry->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft journal entries can be edited. Posted journal entries must be reversed instead.',
                ]);
            }

            $totalDebit = '0.00';
            $totalCredit = '0.00';

            // Validate accounts and calculate totals.
            foreach ($data['lines'] as $line) {
                $account = Account::whereKey($line['account_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$account || !$account->is_active) {
                    throw ValidationException::withMessages([
                        'lines' => 'One or more selected accounts are inactive or unavailable.',
                    ]);
                }

                if ($account->is_group) {
                    throw ValidationException::withMessages([
                        'lines' => 'Journal entries can only use ledger accounts, not group accounts.',
                    ]);
                }

                $cashFlowActivity = $line['cash_flow_activity'] ?? null;

                if (
                    $cashFlowActivity !== null
                    && !in_array($cashFlowActivity, [
                        'operating',
                        'investing',
                        'financing',
                    ], true)
                ) {
                    throw ValidationException::withMessages([
                        'lines' => 'Invalid cash flow activity classification.',
                    ]);
                }

                $debit = Money::round($line['debit'] ?? 0, 2);
                $credit = Money::round($line['credit'] ?? 0, 2);

                if (
                    (Money::comp($debit, '0.00', 2) > 0
                        && Money::comp($credit, '0.00', 2) > 0)
                    || (Money::comp($debit, '0.00', 2) <= 0
                        && Money::comp($credit, '0.00', 2) <= 0)
                ) {
                    throw ValidationException::withMessages([
                        'lines' => 'Each line must contain either a debit or credit amount, but not both.',
                    ]);
                }

                $totalDebit = Money::add($totalDebit, $debit, 2);
                $totalCredit = Money::add($totalCredit, $credit, 2);
            }

            if (Money::comp($totalDebit, $totalCredit, 2) !== 0) {
                throw ValidationException::withMessages([
                    'lines' => 'Total debit must equal total credit.',
                ]);
            }

            // Allow controlled line replacement only for this draft update.
            $previousAllow = JournalEntry::$allowControlledEdit;
            JournalEntry::$allowControlledEdit = true;

            try {
                $entry->update([
                    'entry_date' => $data['entry_date'],
                    'reference' => $data['reference'] ?? null,
                    'reference_number' => $data['reference_number'] ?? $entry->reference_number,
                    'description' => $data['description'] ?? null,
                    'total_debit' => $totalDebit,
                    'total_credit' => $totalCredit,
                ]);

                $entry->lines()->delete();

                foreach ($data['lines'] as $index => $line) {
                    $entry->lines()->create([
                        'line_number' => $index + 1,
                        'account_id' => $line['account_id'],
                        'tax_id' => $line['tax_id'] ?? null,
                        'description' => $line['description'] ?? null,
                        'debit' => Money::round($line['debit'] ?? 0, 2),
                        'credit' => Money::round($line['credit'] ?? 0, 2),
                        'cash_flow_activity' => $line['cash_flow_activity'] ?? null,
                    ]);
                }
            } finally {
                JournalEntry::$allowControlledEdit = $previousAllow;
            }

            return $entry->load('lines.account', 'lines.tax', 'creator', 'poster');
        });
    }
}
