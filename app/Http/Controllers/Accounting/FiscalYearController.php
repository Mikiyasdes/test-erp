<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\FiscalYear;
use App\Services\Accounting\FiscalYearService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FiscalYearController extends Controller
{
    public function index(): Response
    {
        $fiscalYears = FiscalYear::query()
            ->with(['creator:id,name', 'closer:id,name'])
            ->withCount('accountingPeriods')
            ->orderByDesc('start_date')
            ->get();

        return Inertia::render('Accounting/FiscalYears/Index', [
            'fiscalYears' => $fiscalYears,
        ]);
    }

    public function store(
        Request $request,
        FiscalYearService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('fiscal_years', 'code'),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $fiscalYear = $service->create(
            $validated,
            (int) $request->user()->id
        );

        return redirect()
            ->route('fiscal-years.index')
            ->with('success', "Fiscal year {$fiscalYear->name} created with {$fiscalYear->accountingPeriods->count()} accounting periods.");
    }

    public function open(
        FiscalYear $fiscalYear,
        FiscalYearService $service
    ): RedirectResponse {
        $service->open($fiscalYear);

        return redirect()
            ->route('fiscal-years.index')
            ->with('success', "Fiscal year {$fiscalYear->name} opened successfully.");
    }

    public function close(
        Request $request,
        FiscalYear $fiscalYear,
        FiscalYearService $service
    ): RedirectResponse {
        $service->close($fiscalYear, (int) $request->user()->id);

        return redirect()
            ->route('fiscal-years.index')
            ->with('success', "Fiscal year {$fiscalYear->name} closed successfully.");
    }
}
