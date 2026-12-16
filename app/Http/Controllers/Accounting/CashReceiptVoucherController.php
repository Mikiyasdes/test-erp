<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\StoreCashReceiptVoucherRequest;
use App\Models\Accounting\Account;
use App\Models\Accounting\CashReceiptVoucher;
use App\Services\Accounting\CashReceiptVoucherService;
use App\Services\Accounting\CurrencyService;
use App\Services\Accounting\TaxCalculationService;
use App\Services\Accounting\VoucherTaxPostingHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CashReceiptVoucherController extends Controller
{
    public function index(Request $request): Response
    {
        $query = CashReceiptVoucher::query()
            ->with(['creator', 'receivingAccount', 'journalEntry'])
            ->withCount('lines');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();

            $query->where(function ($q) use ($search) {
                $q->where('voucher_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('received_from', 'like', "%{$search}%")
                    ->orWhere('narration', 'like', "%{$search}%");
            });
        }

        if (
            $request->filled('status') &&
            $request->status !== 'all'
        ) {
            $query->where('status', $request->status);
        }

        $vouchers = $query
            ->latest('voucher_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render(
            'Accounting/CashReceiptVouchers/Index',
            [
                'vouchers' => $vouchers,
                'filters' => $request->only('search', 'status'),
            ]
        );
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

        $receivingAccounts = $accounts
            ->where('type', 'asset')
            ->values();

        return Inertia::render(
            'Accounting/CashReceiptVouchers/Create',
            [
                'accounts' => $accounts,
                'receivingAccounts' => $receivingAccounts,
                'currencies' => $currencyService->getActiveCurrencies(),
                'taxes' => $taxCalculationService->getActiveTaxes(),
            ]
        );
    }

    public function store(
        StoreCashReceiptVoucherRequest $request,
        CashReceiptVoucherService $service
    ): RedirectResponse {
        $voucher = $service->create(
            $request->validated(),
            (int) $request->user()->id
        );

        return redirect()
            ->route('cash-receipt-vouchers.show', $voucher)
            ->with('success', 'Cash receipt voucher created successfully.');
    }

    public function show(
        CashReceiptVoucher $cashReceiptVoucher,
        VoucherTaxPostingHelper $taxPostingHelper
    ): Response {
        $cashReceiptVoucher->load([
            'lines.account',
            'lines.taxes',
            'receivingAccount',
            'journalEntry',
            'creator',
            'poster',
        ]);

        return Inertia::render(
            'Accounting/CashReceiptVouchers/Show',
            [
                'voucher' => $cashReceiptVoucher,
                'taxBreakdown' => $taxPostingHelper->summarizeTaxBreakdownFromLines($cashReceiptVoucher->lines),
            ]
        );
    }

    public function post(
        CashReceiptVoucher $cashReceiptVoucher,
        CashReceiptVoucherService $service,
        Request $request
    ): RedirectResponse {
        $service->post(
            $cashReceiptVoucher->id,
            (int) $request->user()->id
        );

        return redirect()
            ->route('cash-receipt-vouchers.show', $cashReceiptVoucher)
            ->with('success', 'Cash receipt voucher posted successfully.');
    }
}
