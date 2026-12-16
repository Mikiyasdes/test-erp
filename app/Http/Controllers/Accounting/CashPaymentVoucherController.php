<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\StoreCashPaymentVoucherRequest;
use App\Models\Accounting\Account;
use App\Models\Accounting\CashPaymentVoucher;
use App\Services\Accounting\CashPaymentVoucherService;
use App\Services\Accounting\CurrencyService;
use App\Services\Accounting\TaxCalculationService;
use App\Services\Accounting\VoucherTaxPostingHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CashPaymentVoucherController extends Controller
{
    public function __construct(
        protected CashPaymentVoucherService $cashPaymentVoucherService,
        protected CurrencyService $currencyService,
        protected TaxCalculationService $taxCalculationService,
        protected VoucherTaxPostingHelper $taxPostingHelper
    ) {}

    public function index(): Response
    {
        $vouchers = CashPaymentVoucher::query()
            ->with(['cashAccount', 'creator'])
            ->withCount('lines')
            ->withSum('lines', 'amount')
            ->latest('voucher_date')
            ->latest('id')
            ->paginate(15);

        return Inertia::render(
            'Accounting/CashPaymentVouchers/Index',
            [
                'vouchers' => $vouchers,
            ]
        );
    }

    public function create(): Response
    {
        $cashAccounts = Account::query()
            ->where('type', 'asset')
            ->where('is_active', true)
            ->where('is_group', false)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $accounts = Account::query()
            ->where('is_active', true)
            ->where('is_group', false)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'type']);

        return Inertia::render(
            'Accounting/CashPaymentVouchers/Create',
            [
                'cashAccounts' => $cashAccounts,
                'accounts' => $accounts,
                'currencies' => $this->currencyService->getActiveCurrencies(),
                'taxes' => $this->taxCalculationService->getActiveTaxes(),
            ]
        );
    }

    public function store(
        StoreCashPaymentVoucherRequest $request
    ): RedirectResponse {
        $voucher = $this->cashPaymentVoucherService->create(
            $request->validated(),
            $request->user()->id
        );

        return redirect()
            ->route('cash-payment-vouchers.show', $voucher->id)
            ->with(
                'success',
                'Cash Payment Voucher created successfully.'
            );
    }

    public function show(
        CashPaymentVoucher $cashPaymentVoucher
    ): Response {
        $cashPaymentVoucher->load([
            'lines.account',
            'lines.taxes',
            'cashAccount',
            'journalEntry',
            'creator',
            'poster',
        ]);

        return Inertia::render(
            'Accounting/CashPaymentVouchers/Show',
            [
                'voucher' => $cashPaymentVoucher,
                'taxBreakdown' => $this->taxPostingHelper->summarizeTaxBreakdownFromLines($cashPaymentVoucher->lines),
            ]
        );
    }

    public function post(
        Request $request,
        CashPaymentVoucher $cashPaymentVoucher
    ): RedirectResponse {
        $voucher = $this->cashPaymentVoucherService->post(
            $cashPaymentVoucher->id,
            $request->user()->id
        );

        return redirect()
            ->route('cash-payment-vouchers.show', $voucher->id)
            ->with(
                'success',
                'Cash Payment Voucher posted successfully.'
            );
    }
}
