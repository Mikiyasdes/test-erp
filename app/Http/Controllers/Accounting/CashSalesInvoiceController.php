<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\StoreCashSalesInvoiceRequest;
use App\Models\Accounting\Account;
use App\Models\Accounting\CashSalesInvoice;
use App\Services\Accounting\CashSalesInvoiceService;
use App\Services\Accounting\CurrencyService;
use App\Services\Accounting\TaxCalculationService;
use App\Services\Accounting\VoucherTaxPostingHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CashSalesInvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $query = CashSalesInvoice::query()
            ->with([
                'creator',
                'receivingAccount',
                'journalEntry',
            ])
            ->withCount('lines');

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('narration', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        $invoices = $query
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Accounting/CashSalesInvoices/Index', [
            'invoices' => $invoices,
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
            ],
        ]);
    }

    public function create(
        CurrencyService $currencyService,
        TaxCalculationService $taxCalculationService
    ): Response {
        $accounts = Account::query()
            ->where('is_active', true)
            ->where('is_group', false)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'type']);

        return Inertia::render('Accounting/CashSalesInvoices/Create', [
            'receivingAccounts' => $accounts
                ->where('type', 'asset')
                ->values(),

            'revenueAccounts' => $accounts
                ->where('type', 'revenue')
                ->values(),

            'currencies' => $currencyService->getActiveCurrencies(),
            'taxes' => $taxCalculationService->getActiveTaxes(),
        ]);
    }

    public function store(
        StoreCashSalesInvoiceRequest $request,
        CashSalesInvoiceService $service
    ): RedirectResponse {
        $invoice = $service->create(
            $request->validated(),
            (int) $request->user()->id
        );

        return redirect()
            ->route('cash-sales-invoices.show', $invoice)
            ->with('success', 'Cash sales invoice saved as draft.');
    }

    public function show(
        CashSalesInvoice $cashSalesInvoice,
        VoucherTaxPostingHelper $taxPostingHelper
    ): Response {
        $cashSalesInvoice->load([
            'lines.account',
            'lines.taxes',
            'receivingAccount',
            'journalEntry',
            'creator',
            'poster',
        ]);

        return Inertia::render('Accounting/CashSalesInvoices/Show', [
            'invoice' => $cashSalesInvoice,
            'taxBreakdown' => $taxPostingHelper->summarizeTaxBreakdownFromLines($cashSalesInvoice->lines),
        ]);
    }

    public function post(
        CashSalesInvoice $cashSalesInvoice,
        CashSalesInvoiceService $service,
        Request $request
    ): RedirectResponse {
        $service->post(
            $cashSalesInvoice->id,
            (int) $request->user()->id
        );

        return redirect()
            ->route('cash-sales-invoices.show', $cashSalesInvoice)
            ->with('success', 'Cash sales invoice posted successfully.');
    }
}
