<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TrialBalanceController extends Controller
{
    public function index(Request $request): Response
    {
        // Validate the report date.
        $validated = $request->validate([
    'as_of_date' => ['sometimes', 'required', 'date'],
]);

$asOfDate = $validated['as_of_date'] ?? now()->toDateString();

        // Get all active ledger accounts.
        $accounts = Account::query()
            ->where('is_active', true)
            ->where('is_group', false)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'type']);

        // Calculate posted debit and credit totals per account.
        $balances = DB::table('journal_entry_lines')
            ->join(
                'journal_entries',
                'journal_entry_lines.journal_entry_id',
                '=',
                'journal_entries.id'
            )
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<=', $asOfDate)
            ->select('journal_entry_lines.account_id')
            ->selectRaw('COALESCE(SUM(journal_entry_lines.debit), 0) as total_debit')
            ->selectRaw('COALESCE(SUM(journal_entry_lines.credit), 0) as total_credit')
            ->groupBy('journal_entry_lines.account_id')
            ->get()
            ->keyBy('account_id');

        $totalDebit = 0;
        $totalCredit = 0;

        // Calculate each account's remaining balance.
        $trialBalance = $accounts->map(function ($account) use (
            $balances,
            &$totalDebit,
            &$totalCredit
        ) {
            $balance = $balances->get($account->id);

            $debit = (float) ($balance->total_debit ?? 0);
            $credit = (float) ($balance->total_credit ?? 0);

            // Net balance determines the debit or credit column.
            $netBalance = round($debit - $credit, 2);

            $debitBalance = max($netBalance, 0);
            $creditBalance = max(-$netBalance, 0);

            $totalDebit += $debitBalance;
            $totalCredit += $creditBalance;

            return [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'debit' => number_format($debitBalance, 2, '.', ''),
                'credit' => number_format($creditBalance, 2, '.', ''),
            ];
        });

        return Inertia::render('Accounting/TrialBalance/Index', [
            'accounts' => $trialBalance,
            'asOfDate' => $asOfDate,
            'totalDebit' => number_format($totalDebit, 2, '.', ''),
            'totalCredit' => number_format($totalCredit, 2, '.', ''),
            'isBalanced' => round($totalDebit, 2) === round($totalCredit, 2),
        ]);
    }
}