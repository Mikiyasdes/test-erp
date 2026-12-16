<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\StoreJournalVoucherRequest;
use App\Models\Accounting\Account;
use App\Models\Accounting\JournalVoucher;
use App\Services\Accounting\CurrencyService;
use App\Services\Accounting\JournalVoucherService;
use App\Services\Accounting\TaxCalculationService;
use App\Services\Accounting\VoucherTaxPostingHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JournalVoucherController extends Controller
{
    public function index(Request $request): Response
    {
        $vouchers = JournalVoucher::query()
            ->with(['creator', 'journalEntry'])
            ->withCount('lines')
            ->withSum('lines as total_debit', 'debit')
            ->withSum('lines as total_credit', 'credit')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('voucher_number', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhere('narration', 'like', "%{$search}%");
                });
            })
            ->when(
                $request->status && $request->status !== 'all',
                function ($query) use ($request) {
                    $query->where('status', $request->status);
                }
            )
            ->latest('voucher_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Accounting/JournalVouchers/Index', [
            'vouchers' => $vouchers,
            'filters' => $request->only('search', 'status'),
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

        return Inertia::render('Accounting/JournalVouchers/Create', [
            'accounts' => $accounts,
            'currencies' => $currencyService->getActiveCurrencies(),
            'taxes' => $taxCalculationService->getActiveTaxes(),
        ]);
    }

    public function store(
        StoreJournalVoucherRequest $request,
        JournalVoucherService $journalVoucherService
    ): RedirectResponse {
        $voucher = $journalVoucherService->create(
            $request->validated(),
            (int) $request->user()->id
        );

        return redirect()
            ->route('journal-vouchers.show', $voucher->id)
            ->with('success', 'Journal Voucher created successfully.');
    }

    public function show(
        JournalVoucher $journalVoucher,
        VoucherTaxPostingHelper $taxPostingHelper
    ): Response {
        $journalVoucher->load([
            'lines.account',
            'lines.taxes',
            'journalEntry',
            'creator',
            'poster',
        ]);

        return Inertia::render('Accounting/JournalVouchers/Show', [
            'voucher' => $journalVoucher,
            'taxBreakdown' => $taxPostingHelper->summarizeTaxBreakdownFromLines($journalVoucher->lines),
        ]);
    }

    public function post(
        JournalVoucher $journalVoucher,
        JournalVoucherService $journalVoucherService,
        Request $request
    ): RedirectResponse {
        $journalVoucherService->post(
            $journalVoucher->id,
            (int) $request->user()->id
        );

        return redirect()
            ->route('journal-vouchers.show', $journalVoucher->id)
            ->with('success', 'Journal Voucher posted successfully.');
    }
}