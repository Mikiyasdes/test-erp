<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


class AccountService
{
    public function getAll(): Collection
    {
        return Account::with(['parent', 'children'])
            ->orderBy('code')
            ->get();
    }

    public function create(array $data): Account
    {
        return DB::transaction(function () use ($data) {
            if (isset($data['parent_id'])) {
                $parent = Account::find($data['parent_id']);

                if (!$parent) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'The selected parent account does not exist.',
                    ]);
                }

                if (!$parent->is_group) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'A ledger account cannot have child accounts.',
                    ]);
                }

                if (!$parent->is_active) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'An inactive account cannot be a parent.',
                    ]);
                }

                if ($parent->type !== $data['type']) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'The child account must have the same account type as its parent.',
                    ]);
                }
            }

            return Account::create($data);
        });
    }

    /**
     * Find an account.
     */
    public function find(int $id): Account
    {
        return Account::with(['parent', 'children'])->findOrFail($id);
    }

    /**
     * Update an account.
     */
    public function update(Account $account, array $data): Account
    {
        $account->update($data);

        return $account->fresh(['parent', 'children']);
    }

    /**
     * Delete an account.
     */
    public function delete(Account $account): void
    {
        if ($account->children()->exists()) {
            throw ValidationException::withMessages([
                'account' => 'This account cannot be deleted because it has child accounts.',
            ]);
        }

        $account->delete();
    }


public function getTree(): Collection
{
    $accounts = Account::orderBy('code')->get();

    // Prepare an empty children collection for every account.
    foreach ($accounts as $account) {
        $account->setRelation('children', new Collection());
    }

    // Build the hierarchy in memory.
    $roots = new Collection();

    foreach ($accounts as $account) {
        if ($account->parent_id === null) {
            $roots->push($account);
            continue;
        }

        $parent = $accounts->firstWhere('id', $account->parent_id);

        if ($parent) {
            $parent->getRelation('children')->push($account);
        }
    }

    return $roots;
}

}
