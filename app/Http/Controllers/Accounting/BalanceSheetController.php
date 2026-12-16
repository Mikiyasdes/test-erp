<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Services\Accounting\FinancialReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BalanceSheetController extends Controller
{
    public function index(
        Request $request,
        FinancialReportService $reports
    ): Response {
        $validated = $request->validate([
            'as_of_date' => ['sometimes', 'required', 'date'],
        ]);

        $asOfDate = $validated['as_of_date'] ?? now()->toDateString();

        return Inertia::render('Accounting/BalanceSheet/Index', [
            'report' => $reports->balanceSheet($asOfDate),
            'asOfDate' => $asOfDate,
        ]);
    }
}
