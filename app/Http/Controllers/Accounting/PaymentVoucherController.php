<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\StorePaymentVoucherRequest;
use App\Models\Accounting\Account;
use App\Models\Accounting\PaymentVoucher;
use App\Services\Accounting\CurrencyService;
use App\Services\Accounting\PaymentVoucherService;
use App\Services\Accounting\TaxCalculationService;
use App\Services\Accounting\VoucherTaxPostingHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentVoucherController extends Controller
{
    public function __construct(
        protected PaymentVoucherService $paymentVoucherService,
        protected CurrencyService $currencyService,
        protected TaxCalculationService $taxCalculationService,
        protected VoucherTaxPostingHelper $taxPostingHelper
    ) {}

    /**
     * Display payment vouchers.
     */
    public function index(): Response
    {
        $vouchers = PaymentVoucher::query()
            ->with(['bankAccount', 'creator'])
            ->withCount('lines')
            ->latest('voucher_date')
            ->latest('id')
            ->paginate(15);

        return Inertia::render('Accounting/PaymentVouchers/Index', [
            'vouchers' => $vouchers,
        ]);
    }

    /**
     * Display the payment voucher creation form.
     */
    public function create(): Response
    {
        $bankAccounts = Account::query()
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

        return Inertia::render('Accounting/PaymentVouchers/Create', [
            'bankAccounts' => $bankAccounts,
            'accounts' => $accounts,
            'currencies' => $this->currencyService->getActiveCurrencies(),
            'taxes' => $this->taxCalculationService->getActiveTaxes(),
        ]);
    }

    /**
     * Save a draft payment voucher.
     */
    public function store(
        StorePaymentVoucherRequest $request
    ): RedirectResponse {
        $voucher = $this->paymentVoucherService->create(
            $request->validated(),
            $request->user()->id
        );

        return redirect()
            ->route('payment-vouchers.show', $voucher->id)
            ->with('success', 'Payment Voucher created successfully.');
    }

    /**
     * Display a payment voucher.
     */
    public function show(PaymentVoucher $paymentVoucher): Response
    {
        $paymentVoucher->load([
            'lines.account',
            'lines.taxes',
            'bankAccount',
            'journalEntry',
            'creator',
            'poster',
        ]);

        return Inertia::render('Accounting/PaymentVouchers/Show', [
            'voucher' => $paymentVoucher,
            'taxBreakdown' => $this->taxPostingHelper->summarizeTaxBreakdownFromLines($paymentVoucher->lines),
        ]);
    }

    /**
     * Post a payment voucher.
     */
    public function post(
        Request $request,
        PaymentVoucher $paymentVoucher
    ): RedirectResponse {
        $voucher = $this->paymentVoucherService->post(
            $paymentVoucher->id,
            $request->user()->id
        );

        return redirect()
            ->route('payment-vouchers.show', $voucher->id)
            ->with('success', 'Payment Voucher posted successfully.');
    }
}