<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use App\Support\Accounting\Money;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    /**
     * Generate a Balance Sheet as of a specific accounting date.
     *
     * Only posted journal entries are included.
     * Group account balances are calculated from their descendants.
     */
    public function balanceSheet(string $asOfDate): array
    {
        $accounts = Account::query()
            ->orderBy('code')
            ->orderBy('id')
            ->get([
                'id',
                'code',
                'name',
                'type',
                'parent_id',
                'is_group',
                'is_active',
            ]);

        $ledgerBalances = DB::table('journal_entry_lines as jel')
            ->join(
                'journal_entries as je',
                'je.id',
                '=',
                'jel.journal_entry_id'
            )
            ->where('je.status', 'posted')
            ->whereDate('je.entry_date', '<=', $asOfDate)
            ->groupBy('jel.account_id')
            ->select('jel.account_id')
            ->selectRaw('COALESCE(SUM(jel.debit), 0) as total_debit')
            ->selectRaw('COALESCE(SUM(jel.credit), 0) as total_credit')
            ->get()
            ->keyBy('account_id');

        $nodes = [];
        $childrenByParent = [];

        // Build the initial account nodes from leaf ledger balances.
        foreach ($accounts as $account) {
            $ledger = $ledgerBalances->get($account->id);

            $debit = Money::round($ledger->total_debit ?? '0.00', 2);
            $credit = Money::round($ledger->total_credit ?? '0.00', 2);

            $isDebitNormal = in_array(
                $account->type,
                ['asset', 'expense'],
                true
            );

            $balance = $isDebitNormal
                ? Money::sub($debit, $credit, 2)
                : Money::sub($credit, $debit, 2);

            $nodes[$account->id] = [
                'id' => (int) $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'parent_id' => $account->parent_id
                    ? (int) $account->parent_id
                    : null,
                'is_group' => (bool) $account->is_group,
                'is_active' => (bool) $account->is_active,
                'balance' => $account->is_group ? '0.00' : $balance,
            ];

            if ($account->parent_id !== null) {
                $childrenByParent[$account->parent_id][] =
                    (int) $account->id;
            }
        }

        // Calculate group balances recursively from their children.
        foreach ($nodes as $id => $node) {
            if ($node['is_group']) {
                $this->aggregateAccountBalance(
                    $id,
                    $nodes,
                    $childrenByParent
                );
            }
        }

        // Build the three Balance Sheet sections.
        $assets = $this->buildAccountSection(
            'asset',
            $nodes,
            $childrenByParent
        );

        $liabilities = $this->buildAccountSection(
            'liability',
            $nodes,
            $childrenByParent
        );

        $equity = $this->buildAccountSection(
            'equity',
            $nodes,
            $childrenByParent
        );

        $totalAssets = $this->sumRootBalances('asset', $nodes);
        $totalLiabilities = $this->sumRootBalances('liability', $nodes);
        $totalEquity = $this->sumRootBalances('equity', $nodes);

        // Calculate cumulative unclosed earnings from revenue and expenses.
        $totalRevenue = '0.00';
        $totalExpenses = '0.00';

        foreach ($nodes as $node) {
            if ($node['is_group']) {
                continue;
            }

            if ($node['type'] === 'revenue') {
                $totalRevenue = Money::add(
                    $totalRevenue,
                    $node['balance'],
                    2
                );
            }

            if ($node['type'] === 'expense') {
                $totalExpenses = Money::add(
                    $totalExpenses,
                    $node['balance'],
                    2
                );
            }
        }

        $currentEarnings = Money::sub(
            $totalRevenue,
            $totalExpenses,
            2
        );

        $totalLiabilitiesAndEquity = Money::add(
            Money::add($totalLiabilities, $totalEquity, 2),
            $currentEarnings,
            2
        );

        $difference = Money::sub(
            $totalAssets,
            $totalLiabilitiesAndEquity,
            2
        );

        return [
            'as_of_date' => $asOfDate,
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'current_earnings' => $currentEarnings,
            'total_liabilities_and_equity' => $totalLiabilitiesAndEquity,
            'difference' => $difference,
            'is_balanced' => Money::comp($difference, '0.00', 2) === 0,
        ];
    }

    /**
 * Generate an Income Statement for a specific accounting period.
 *
 * Only posted journal entries within the selected date range
 * are included.
 */
public function incomeStatement(
    string $startDate,
    string $endDate
): array {
    $accounts = Account::query()
        ->orderBy('code')
        ->orderBy('id')
        ->get([
            'id',
            'code',
            'name',
            'type',
            'parent_id',
            'is_group',
            'is_active',
        ]);

    $ledgerBalances = DB::table('journal_entry_lines as jel')
        ->join(
            'journal_entries as je',
            'je.id',
            '=',
            'jel.journal_entry_id'
        )
        ->where('je.status', 'posted')
        ->whereBetween('je.entry_date', [$startDate, $endDate])
        ->groupBy('jel.account_id')
        ->select('jel.account_id')
        ->selectRaw('COALESCE(SUM(jel.debit), 0) as total_debit')
        ->selectRaw('COALESCE(SUM(jel.credit), 0) as total_credit')
        ->get()
        ->keyBy('account_id');

    $nodes = [];
    $childrenByParent = [];

    foreach ($accounts as $account) {
        $ledger = $ledgerBalances->get($account->id);

        $debit = Money::round($ledger->total_debit ?? '0.00', 2);
        $credit = Money::round($ledger->total_credit ?? '0.00', 2);

        $isDebitNormal = in_array(
            $account->type,
            ['asset', 'expense'],
            true
        );

        $balance = $isDebitNormal
            ? Money::sub($debit, $credit, 2)
            : Money::sub($credit, $debit, 2);

        $nodes[$account->id] = [
            'id' => (int) $account->id,
            'code' => $account->code,
            'name' => $account->name,
            'type' => $account->type,
            'parent_id' => $account->parent_id
                ? (int) $account->parent_id
                : null,
            'is_group' => (bool) $account->is_group,
            'is_active' => (bool) $account->is_active,
            'balance' => $account->is_group ? '0.00' : $balance,
        ];

        if ($account->parent_id !== null) {
            $childrenByParent[$account->parent_id][] =
                (int) $account->id;
        }
    }

    // Aggregate group account balances from their descendants.
    foreach ($nodes as $id => $node) {
        if ($node['is_group']) {
            $this->aggregateAccountBalance(
                $id,
                $nodes,
                $childrenByParent
            );
        }
    }

    $revenue = $this->buildAccountSection(
        'revenue',
        $nodes,
        $childrenByParent
    );

    $expenses = $this->buildAccountSection(
        'expense',
        $nodes,
        $childrenByParent
    );

    $totalRevenue = $this->sumRootBalances('revenue', $nodes);
    $totalExpenses = $this->sumRootBalances('expense', $nodes);

    $netIncome = Money::sub(
        $totalRevenue,
        $totalExpenses,
        2
    );

    return [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'revenue' => $revenue,
        'expenses' => $expenses,
        'total_revenue' => $totalRevenue,
        'total_expenses' => $totalExpenses,
        'net_income' => $netIncome,
        'is_profitable' => Money::comp($netIncome, '0.00', 2) > 0,
    ];
}

    /**
     * Recursively calculate a group account's balance.
     */
    private function aggregateAccountBalance(
        int $accountId,
        array &$nodes,
        array $childrenByParent
    ): string {
        if (! $nodes[$accountId]['is_group']) {
            return $nodes[$accountId]['balance'];
        }

        $balance = '0.00';

        foreach ($childrenByParent[$accountId] ?? [] as $childId) {
            $childBalance = $this->aggregateAccountBalance(
                $childId,
                $nodes,
                $childrenByParent
            );

            $balance = Money::add($balance, $childBalance, 2);
        }

        $nodes[$accountId]['balance'] = $balance;

        return $balance;
    }

    /**
     * Build a hierarchical account section for the frontend.
     */
    private function buildAccountSection(
        string $type,
        array $nodes,
        array $childrenByParent
    ): array {
        $section = [];

        foreach ($nodes as $id => $node) {
            if ($node['type'] !== $type || $node['parent_id'] !== null) {
                continue;
            }

            $section[] = $this->buildAccountTree(
                $id,
                $nodes,
                $childrenByParent
            );
        }

        return $section;
    }

    /**
     * Recursively build an account and its children.
     */
    private function buildAccountTree(
        int $accountId,
        array $nodes,
        array $childrenByParent
    ): array {
        $node = $nodes[$accountId];
        $children = [];

        foreach ($childrenByParent[$accountId] ?? [] as $childId) {
            $children[] = $this->buildAccountTree(
                $childId,
                $nodes,
                $childrenByParent
            );
        }

        return [
            'id' => $node['id'],
            'code' => $node['code'],
            'name' => $node['name'],
            'type' => $node['type'],
            'is_group' => $node['is_group'],
            'is_active' => $node['is_active'],
            'balance' => $node['balance'],
            'children' => $children,
        ];
    }

    /**
     * Sum top-level account balances without double counting children.
     */
    private function sumRootBalances(string $type, array $nodes): string
    {
        $total = '0.00';

        foreach ($nodes as $node) {
            if (
                $node['type'] === $type
                && $node['parent_id'] === null
            ) {
                $total = Money::add($total, $node['balance'], 2);
            }
        }

        return $total;
    }
}
