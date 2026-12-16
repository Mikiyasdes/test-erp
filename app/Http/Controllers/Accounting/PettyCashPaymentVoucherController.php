<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\StorePettyCashPaymentVoucherRequest;
use App\Models\Accounting\Account;
use App\Models\Accounting\PettyCashPaymentVoucher;
use App\Services\Accounting\CurrencyService;
use App\Services\Accounting\PettyCashPaymentVoucherService;
use App\Services\Accounting\TaxCalculationService;
use App\Services\Accounting\VoucherTaxPostingHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PettyCashPaymentVoucherController extends Controller
{
    public function index(Request $request): Response
    {
        $query = PettyCashPaymentVoucher::query()
            ->with([
                'creator',
                'pettyCashAccount',
                'journalEntry',
            ])
            ->withCount('lines');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();

            $query->where(function ($q) use ($search) {
                $q->where('voucher_number', 'like', "%{$search}%")
                    ->orWhere('payee_name', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('narration', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $vouchers = $query
            ->latest('voucher_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Accounting/PettyCashPaymentVouchers/Index', [
            'vouchers' => $vouchers,
            'filters' => [
                'search' => $request->input('search', ''),
                'status' => $request->input('status', ''),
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

        $pettyCashAccounts = $accounts
            ->where('type', 'asset')
            ->values();

        $expenseAccounts = $accounts
            ->where('type', 'expense')
            ->values();

        return Inertia::render('Accounting/PettyCashPaymentVouchers/Create', [
            'pettyCashAccounts' => $pettyCashAccounts,
            'expenseAccounts' => $expenseAccounts,
            'currencies' => $currencyService->getActiveCurrencies(),
            'taxes' => $taxCalculationService->getActiveTaxes(),
        ]);
    }

    public function store(
        StorePettyCashPaymentVoucherRequest $request,
        PettyCashPaymentVoucherService $service
    ): RedirectResponse {
        $voucher = $service->create(
            $request->validated(),
            (int) $request->user()->id
        );

        return redirect()
            ->route('petty-cash-payment-vouchers.show', $voucher)
            ->with('success', 'Petty cash payment voucher created successfully.');
    }

    public function show(
        PettyCashPaymentVoucher $pettyCashPaymentVoucher,
        VoucherTaxPostingHelper $taxPostingHelper
    ): Response {
        $pettyCashPaymentVoucher->load([
            'lines.account',
            'lines.taxes',
            'pettyCashAccount',
            'journalEntry',
            'creator',
            'poster',
        ]);

        return Inertia::render(
            'Accounting/PettyCashPaymentVouchers/Show',
            [
                'voucher' => $pettyCashPaymentVoucher,
                'taxBreakdown' => $taxPostingHelper->summarizeTaxBreakdownFromLines($pettyCashPaymentVoucher->lines),
            ]
        );
    }

    public function post(
        PettyCashPaymentVoucher $pettyCashPaymentVoucher,
        PettyCashPaymentVoucherService $service
    ): RedirectResponse {
        $service->post(
            $pettyCashPaymentVoucher->id,
            (int) request()->user()->id
        );

        return redirect()
            ->route('petty-cash-payment-vouchers.show', $pettyCashPaymentVoucher)
            ->with('success', 'Petty cash payment voucher posted successfully.');
    }
}