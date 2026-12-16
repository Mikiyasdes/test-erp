<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\AccountingPeriod;
use App\Models\Accounting\FiscalYear;
use App\Services\Accounting\AccountingPeriodService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountingPeriodController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'fiscal_year_id' => ['nullable', 'integer', 'exists:fiscal_years,id'],
        ]);

        $periods = AccountingPeriod::query()
            ->with([
                'fiscalYear:id,name,code,status',
                'closer:id,name',
            ])
            ->when(
                $validated['fiscal_year_id'] ?? null,
                fn ($query, $yearId) => $query->where('fiscal_year_id', $yearId)
            )
            ->orderByDesc('start_date')
            ->orderBy('period_number')
            ->get();

        $fiscalYears = FiscalYear::query()
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'code', 'status']);

        return Inertia::render('Accounting/AccountingPeriods/Index', [
            'periods' => $periods,
            'fiscalYears' => $fiscalYears,
            'selectedFiscalYearId' => $validated['fiscal_year_id'] ?? null,
        ]);
    }

    public function close(
        AccountingPeriod $accountingPeriod,
        AccountingPeriodService $service
    ): RedirectResponse {
        $service->close(
            $accountingPeriod,
            (int) request()->user()->id
        );

        return redirect()
            ->route('accounting-periods.index', [
                'fiscal_year_id' => $accountingPeriod->fiscal_year_id,
            ])
            ->with('success', "Accounting period {$accountingPeriod->name} closed successfully.");
    }
}
