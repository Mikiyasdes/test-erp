<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Services\Accounting\FinancialReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IncomeStatementController extends Controller
{
    public function index(
        Request $request,
        FinancialReportService $reports
    ): Response {
        $validated = $request->validate([
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => [
                'sometimes',
                'required',
                'date',
                'after_or_equal:start_date',
            ],
        ]);

        $startDate = $validated['start_date']
            ?? now()->startOfYear()->toDateString();

        $endDate = $validated['end_date']
            ?? now()->toDateString();

        return Inertia::render('Accounting/IncomeStatement/Index', [
            'report' => $reports->incomeStatement(
                $startDate,
                $endDate
            ),
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }
}