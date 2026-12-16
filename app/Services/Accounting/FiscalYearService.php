<?php

namespace App\Services\Accounting;

use App\Models\Accounting\AccountingPeriod;
use App\Models\Accounting\FiscalYear;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FiscalYearService
{
    public function create(array $data, int $userId): FiscalYear
    {
        $startDate = CarbonImmutable::parse($data['start_date'])->startOfDay();
        $endDate = CarbonImmutable::parse($data['end_date'])->startOfDay();

        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages([
                'end_date' => 'The fiscal year end date must be after or equal to its start date.',
            ]);
        }

        return DB::transaction(function () use (
            $data,
            $userId,
            $startDate,
            $endDate
        ) {
            $overlappingYear = FiscalYear::query()
                ->whereDate('start_date', '<=', $endDate->toDateString())
                ->whereDate('end_date', '>=', $startDate->toDateString())
                ->lockForUpdate()
                ->exists();

            if ($overlappingYear) {
                throw ValidationException::withMessages([
                    'start_date' => 'This date range overlaps an existing fiscal year.',
                ]);
            }

            $fiscalYear = FiscalYear::create([
                'name' => $data['name'],
                'code' => $data['code'],
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => 'draft',
                'created_by' => $userId,
            ]);

            $this->generateMonthlyPeriods($fiscalYear);

            return $fiscalYear->load('accountingPeriods');
        });
    }

    private function generateMonthlyPeriods(FiscalYear $fiscalYear): void
    {
        $fiscalStart = CarbonImmutable::parse($fiscalYear->start_date);
        $fiscalEnd = CarbonImmutable::parse($fiscalYear->end_date);

        $periodStart = $fiscalStart;
        $periodNumber = 1;

        while ($periodStart->lte($fiscalEnd)) {
            $periodEnd = $periodStart
                ->endOfMonth()
                ->min($fiscalEnd);

            AccountingPeriod::create([
                'fiscal_year_id' => $fiscalYear->id,
                'name' => $periodStart->format('F Y'),
                'period_number' => $periodNumber,
                'start_date' => $periodStart->toDateString(),
                'end_date' => $periodEnd->toDateString(),
                'status' => 'open',
            ]);

            $periodStart = $periodEnd->addDay();
            $periodNumber++;
        }
    }
public function open(FiscalYear $fiscalYear): FiscalYear
{
    return DB::transaction(function () use ($fiscalYear) {
        $fiscalYear = FiscalYear::query()
            ->lockForUpdate()
            ->findOrFail($fiscalYear->id);

        if ($fiscalYear->status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => 'Only draft fiscal years can be opened.',
            ]);
        }

        if (!$fiscalYear->accountingPeriods()->exists()) {
            throw ValidationException::withMessages([
                'status' => 'A fiscal year must have accounting periods before it can be opened.',
            ]);
        }

        $fiscalYear->update([
            'status' => 'open',
        ]);

        return $fiscalYear->fresh('accountingPeriods');
    });
}

public function close(FiscalYear $fiscalYear, int $userId): FiscalYear
{
    return DB::transaction(function () use ($fiscalYear, $userId) {
        $fiscalYear = FiscalYear::query()
            ->lockForUpdate()
            ->findOrFail($fiscalYear->id);

        if ($fiscalYear->status !== 'open') {
            throw ValidationException::withMessages([
                'status' => 'Only open fiscal years can be closed.',
            ]);
        }

        if (
            !$fiscalYear->accountingPeriods()->exists() ||
            $fiscalYear->accountingPeriods()
                ->where('status', '!=', 'closed')
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'status' => 'All accounting periods must be closed before closing the fiscal year.',
            ]);
        }

        $fiscalYear->update([
            'status' => 'closed',
            'closed_by' => $userId,
            'closed_at' => now(),
        ]);

        return $fiscalYear->fresh('accountingPeriods');
    });
}
}