<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccountingPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingPeriodService
{
    public function close(AccountingPeriod $period, int $userId): AccountingPeriod
    {
        return DB::transaction(function () use ($period, $userId) {
            $period = AccountingPeriod::query()
                ->lockForUpdate()
                ->findOrFail($period->id);

            if ($period->status !== 'open') {
                throw ValidationException::withMessages([
                    'status' => 'Only open accounting periods can be closed.',
                ]);
            }

            if ($period->fiscalYear()->value('status') !== 'open') {
                throw ValidationException::withMessages([
                    'status' => 'The fiscal year must be open before closing its accounting periods.',
                ]);
            }

            $period->update([
                'status' => 'closed',
                'closed_by' => $userId,
                'closed_at' => now(),
            ]);

            return $period->fresh(['fiscalYear', 'closer']);
        });
    }
}
