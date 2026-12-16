<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\Tax;
use Illuminate\Validation\ValidationException;

class TaxAccountResolver
{
    /**
     * Resolve the configured ledger account for a tax line.
     *
     * @param  string  $side  'purchase' | 'sale'
     */
    public function resolveAccountForTax(Tax $tax, string $side): Account
    {
        $accountId = $side === 'sale'
            ? $tax->output_account_id
            : $tax->input_account_id;

        if (! $accountId) {
            $sideLabel = $side === 'sale' ? 'Sales / Output' : 'Purchase / Input';
            throw ValidationException::withMessages([
                'taxes' => "Tax [{$tax->name}] does not have a configured {$sideLabel} ledger account. Configure Tax Account Mappings in Accounting settings before posting.",
            ]);
        }

        $account = Account::query()->find($accountId);

        if (! $account || ! $account->is_active || $account->is_group) {
            throw ValidationException::withMessages([
                'taxes' => "Configured ledger account for tax [{$tax->name}] is inactive, missing, or a group account.",
            ]);
        }

        return $account;
    }
}
