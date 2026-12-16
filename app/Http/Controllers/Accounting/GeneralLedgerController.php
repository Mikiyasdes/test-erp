<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\Account;
use App\Models\Accounting\JournalEntry;
use App\Models\Accounting\Tax;
use App\Support\Accounting\Money;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class GeneralLedgerController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'account_id' => [
                'nullable',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value !== null && $value !== '' && $value !== 'all' && ! ctype_digit((string) $value)) {
                        $fail('The selected account is invalid.');
                    }
                },
            ],
            'tax_id' => ['nullable', 'integer', 'exists:taxes,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $rawAccountId = $validated['account_id'] ?? null;
        $selectedTaxId = isset($validated['tax_id']) ? (int) $validated['tax_id'] : null;
        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;

        if (($rawAccountId === null || $rawAccountId === '') && $selectedTaxId !== null) {
            $rawAccountId = 'all';
        }

        $taxes = Tax::query()
            ->ordered()
            ->get(['id', 'code', 'name', 'tax_category', 'rate', 'direction', 'is_active']);

        $relevantAccountsQuery = $this->relevantAccountsQuery();
        $accounts = (clone $relevantAccountsQuery)->get([
            'id',
            'code',
            'name',
            'type',
            'is_active',
        ]);

        $mode = 'empty';
        $accountFilter = '';
        $selectedAccountId = 0;
        $transactions = collect();
        $openingBalance = '0.00';
        $closingBalance = '0.00';
        $allAccountsLedger = null;
        $allAccountsSummary = null;

        if ($rawAccountId === 'all') {
            $mode = 'all';
            $accountFilter = 'all';

            $allAccountsQuery = clone $relevantAccountsQuery;
            if ($selectedTaxId !== null) {
                $allAccountsQuery->whereExists(function ($sub) use ($selectedTaxId, $endDate): void {
                    $sub->selectRaw('1')
                        ->from('journal_entry_lines as jel')
                        ->join('journal_entries as je', 'je.id', '=', 'jel.journal_entry_id')
                        ->whereColumn('jel.account_id', 'accounts.id')
                        ->where('je.status', 'posted')
                        ->when($endDate, fn ($q) => $q->whereDate('je.entry_date', '<=', $endDate))
                        ->whereIn(
                            'je.id',
                            JournalEntry::query()->filterByTax($selectedTaxId)->select('journal_entries.id')
                        );
                });
            }

            $paginator = (clone $allAccountsQuery)
                ->select(['id', 'code', 'name', 'type', 'is_active'])
                ->paginate(20)
                ->withQueryString();

            $accountGroups = $this->buildAccountLedgers(
                $paginator->getCollection(),
                $startDate,
                $endDate,
                $selectedTaxId
            );

            $allAccountsLedger = [
                'data' => $accountGroups,
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'prev_page_url' => $paginator->previousPageUrl(),
                'next_page_url' => $paginator->nextPageUrl(),
            ];

            $matchingAccountIds = $selectedTaxId !== null
                ? (clone $allAccountsQuery)->pluck('id')->all()
                : $accounts->pluck('id')->all();

            $allAccountsSummary = $this->buildAllAccountsSummary(
                $matchingAccountIds,
                count($matchingAccountIds),
                $startDate,
                $endDate,
                $selectedTaxId
            );
        } elseif ($rawAccountId !== null && $rawAccountId !== '') {
            $selectedAccountId = (int) $rawAccountId;
            $accountFilter = (string) $selectedAccountId;
            $account = $accounts->firstWhere('id', $selectedAccountId);

            if ($account) {
                $mode = 'single';
                $ledgers = $this->buildAccountLedgers(
                    collect([$account]),
                    $startDate,
                    $endDate,
                    $selectedTaxId
                );

                if (isset($ledgers[0])) {
                    $transactions = collect($ledgers[0]['transactions']);
                    $openingBalance = $ledgers[0]['opening_balance'];
                    $closingBalance = $ledgers[0]['closing_balance'];
                }
            }
        }

        return Inertia::render('Accounting/GeneralLedger/Index', [
            'accounts' => $accounts,
            'taxes' => $taxes,
            'taxId' => $selectedTaxId,
            'transactions' => $transactions,
            'selectedAccountId' => $selectedAccountId,
            'accountFilter' => $accountFilter,
            'mode' => $mode,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'openingBalance' => $openingBalance,
            'closingBalance' => $closingBalance,
            'allAccountsLedger' => $allAccountsLedger,
            'allAccountsSummary' => $allAccountsSummary,
        ]);
    }

    private function relevantAccountsQuery(): Builder
    {
        return Account::query()
            ->where('is_group', false)
            ->where(function (Builder $query): void {
                $query->where('is_active', true)
                    ->orWhereExists(function ($sub): void {
                        $sub->selectRaw('1')
                            ->from('journal_entry_lines')
                            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                            ->whereColumn('journal_entry_lines.account_id', 'accounts.id')
                            ->where('journal_entries.status', 'posted');
                    });
            })
            ->orderBy('code')
            ->orderBy('id');
    }

    /**
     * Build independent opening, chronological running, and closing balances per ledger account.
     *
     * @param  Collection<int, Account>  $targetAccounts
     * @return array<int, array<string, mixed>>
     */
    private function buildAccountLedgers(
        Collection $targetAccounts,
        ?string $startDate,
        ?string $endDate,
        ?int $taxId = null
    ): array {
        $accountIds = $targetAccounts->pluck('id')->all();

        if ($accountIds === []) {
            return [];
        }

        $taxEntryIdsSubquery = $taxId !== null
            ? JournalEntry::query()->filterByTax($taxId)->select('journal_entries.id')
            : null;

        $openingRows = collect();
        if ($startDate) {
            $openingRows = DB::table('journal_entry_lines as jel')
                ->join('journal_entries as je', 'je.id', '=', 'jel.journal_entry_id')
                ->whereIn('jel.account_id', $accountIds)
                ->where('je.status', 'posted')
                ->when($taxEntryIdsSubquery, fn ($query) => $query->whereIn('je.id', clone $taxEntryIdsSubquery))
                ->whereDate('je.entry_date', '<', $startDate)
                ->groupBy('jel.account_id')
                ->selectRaw(
                    'jel.account_id, COALESCE(SUM(jel.debit), 0) as opening_debit, COALESCE(SUM(jel.credit), 0) as opening_credit'
                )
                ->get()
                ->keyBy('account_id');
        }

        $periodLinesByAccount = DB::table('journal_entry_lines as jel')
            ->join('journal_entries as je', 'je.id', '=', 'jel.journal_entry_id')
            ->whereIn('jel.account_id', $accountIds)
            ->where('je.status', 'posted')
            ->when($taxEntryIdsSubquery, fn ($query) => $query->whereIn('je.id', clone $taxEntryIdsSubquery))
            ->when($startDate, fn ($query) => $query->whereDate('je.entry_date', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('je.entry_date', '<=', $endDate))
            ->orderBy('jel.account_id')
            ->orderBy('je.entry_date')
            ->orderBy('jel.journal_entry_id')
            ->orderBy('jel.line_number')
            ->orderBy('jel.id')
            ->get([
                'jel.id',
                'jel.account_id',
                'jel.journal_entry_id',
                'jel.debit',
                'jel.credit',
                'jel.description as line_description',
                'je.entry_date',
                'je.entry_number',
                'je.description as entry_description',
            ])
            ->groupBy('account_id');

        $ledgers = [];

        foreach ($targetAccounts as $account) {
            $isDebitNormal = in_array($account->type, ['asset', 'expense'], true);
            $openingBalance = '0.00';

            if ($startDate && ($openingRow = $openingRows->get($account->id))) {
                $openingDebit = Money::round($openingRow->opening_debit, 2);
                $openingCredit = Money::round($openingRow->opening_credit, 2);
                $openingBalance = $isDebitNormal
                    ? Money::sub($openingDebit, $openingCredit, 2)
                    : Money::sub($openingCredit, $openingDebit, 2);
            }

            $runningBalance = $openingBalance;
            $periodDebit = '0.00';
            $periodCredit = '0.00';
            $accountTransactions = [];

            foreach ($periodLinesByAccount->get($account->id, collect()) as $line) {
                $debit = Money::round($line->debit, 2);
                $credit = Money::round($line->credit, 2);

                $movement = $isDebitNormal
                    ? Money::sub($debit, $credit, 2)
                    : Money::sub($credit, $debit, 2);

                $runningBalance = Money::add($runningBalance, $movement, 2);
                $periodDebit = Money::add($periodDebit, $debit, 2);
                $periodCredit = Money::add($periodCredit, $credit, 2);

                $accountTransactions[] = [
                    'id' => (int) $line->id,
                    'journal_entry_id' => (int) $line->journal_entry_id,
                    'account_id' => (int) $account->id,
                    'account_code' => $account->code,
                    'account_name' => $account->name,
                    'date' => substr((string) $line->entry_date, 0, 10),
                    'entry_number' => $line->entry_number,
                    'description' => $line->line_description ?? $line->entry_description,
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => $runningBalance,
                ];
            }

            $ledgers[] = [
                'account_id' => (int) $account->id,
                'account_code' => $account->code,
                'account_name' => $account->name,
                'account_type' => $account->type,
                'is_active' => (bool) $account->is_active,
                'normal_balance' => $isDebitNormal ? 'debit' : 'credit',
                'opening_balance' => $openingBalance,
                'period_debit' => $periodDebit,
                'period_credit' => $periodCredit,
                'closing_balance' => $runningBalance,
                'transactions' => $accountTransactions,
            ];
        }

        return $ledgers;
    }

    /**
     * Aggregate total period movement across all ledger accounts without combining unrelated balances.
     *
     * @param  array<int, int>  $accountIds
     * @return array<string, mixed>
     */
    private function buildAllAccountsSummary(
        array $accountIds,
        int $accountCount,
        ?string $startDate,
        ?string $endDate,
        ?int $taxId = null
    ): array {
        if ($accountIds === []) {
            return [
                'account_count' => 0,
                'transaction_count' => 0,
                'total_debit' => '0.00',
                'total_credit' => '0.00',
            ];
        }

        $totals = DB::table('journal_entry_lines as jel')
            ->join('journal_entries as je', 'je.id', '=', 'jel.journal_entry_id')
            ->whereIn('jel.account_id', $accountIds)
            ->where('je.status', 'posted')
            ->when(
                $taxId !== null,
                fn ($query) => $query->whereIn(
                    'je.id',
                    JournalEntry::query()->filterByTax($taxId)->select('journal_entries.id')
                )
            )
            ->when($startDate, fn ($query) => $query->whereDate('je.entry_date', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('je.entry_date', '<=', $endDate))
            ->selectRaw(
                'COUNT(jel.id) as transaction_count, COALESCE(SUM(jel.debit), 0) as total_debit, COALESCE(SUM(jel.credit), 0) as total_credit'
            )
            ->first();

        return [
            'account_count' => $accountCount,
            'transaction_count' => (int) ($totals->transaction_count ?? 0),
            'total_debit' => Money::round($totals->total_debit ?? '0.00', 2),
            'total_credit' => Money::round($totals->total_credit ?? '0.00', 2),
        ];
    }
}
