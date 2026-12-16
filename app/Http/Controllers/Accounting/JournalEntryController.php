<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\UpdateJournalEntryRequest;
use App\Models\Accounting\Account;
use App\Models\Accounting\CashPaymentVoucher;
use App\Models\Accounting\CashReceiptVoucher;
use App\Models\Accounting\CashSalesInvoice;
use App\Models\Accounting\JournalEntry;
use App\Models\Accounting\JournalVoucher;
use App\Models\Accounting\PaymentVoucher;
use App\Models\Accounting\PettyCashPaymentVoucher;
use App\Models\Accounting\Tax;
use App\Services\Accounting\JournalEntryService;
use App\Services\Accounting\VoucherTaxPostingHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JournalEntryController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:all,draft,posted'],
            'tax_id' => ['nullable', 'integer', 'exists:taxes,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $status = (string) ($validated['status'] ?? 'all');
        $taxId = isset($validated['tax_id']) ? (int) $validated['tax_id'] : null;
        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;

        $entries = JournalEntry::query()
            ->with([
                'creator:id,name',
                'lines.tax:id,code,name,direction,sort_order',
                'paymentVoucher.lines.taxes',
                'cashPaymentVoucher.lines.taxes',
                'journalVoucher.lines.taxes',
                'cashReceiptVoucher.lines.taxes',
                'cashSalesInvoice.lines.taxes',
                'pettyCashPaymentVoucher.lines.taxes',
            ])
            ->withCount('lines')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('entry_number', 'like', "%{$search}%")
                        ->orWhere('reference', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($startDate, fn ($query) => $query->whereDate('entry_date', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('entry_date', '<=', $endDate))
            ->when($taxId !== null, fn ($query) => $query->filterByTax($taxId))
            ->latest('entry_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $entries->getCollection()->transform(function (JournalEntry $entry) {
            $appliedTaxes = collect();

            foreach ($entry->lines as $line) {
                if ($line->tax) {
                    $appliedTaxes->put($line->tax->id, [
                        'id' => $line->tax->id,
                        'code' => $line->tax->code,
                        'name' => $line->tax->name,
                        'direction' => $line->tax->direction,
                    ]);
                }
            }

            $sourceVoucher = $entry->resolveSourceVoucher();
            if ($sourceVoucher && method_exists($sourceVoucher, 'lines')) {
                foreach ($sourceVoucher->lines as $vLine) {
                    if (method_exists($vLine, 'taxes')) {
                        foreach ($vLine->taxes as $lt) {
                            $appliedTaxes->put($lt->tax_id, [
                                'id' => $lt->tax_id,
                                'code' => $lt->tax_code,
                                'name' => $lt->tax_name,
                                'direction' => $lt->direction,
                            ]);
                        }
                    }
                }
            }

            $entry->setAttribute('applied_taxes', $appliedTaxes->values()->all());

            return $entry;
        });

        $taxes = Tax::query()
            ->ordered()
            ->get(['id', 'code', 'name', 'tax_category', 'rate', 'calculation_type']);

        return Inertia::render('Accounting/JournalEntries/Index', [
            'entries' => $entries,
            'taxes' => $taxes,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'tax_id' => $taxId ? (string) $taxId : '',
                'start_date' => $startDate ?? '',
                'end_date' => $endDate ?? '',
            ],
        ]);
    }

    public function edit(JournalEntry $journalEntry): Response
    {
        $journalEntry->load([
            'lines.account:id,code,name,type,is_active',
            'lines.tax:id,code,name,tax_category,calculation_type,rate,direction',
        ]);

        $existingLineAccountIds = $journalEntry->lines
            ->pluck('account_id')
            ->filter()
            ->unique()
            ->all();

        $accounts = Account::query()
            ->where('is_group', false)
            ->where(function ($query) use ($existingLineAccountIds): void {
                $query->where('is_active', true);
                if ($existingLineAccountIds !== []) {
                    $query->orWhereIn('id', $existingLineAccountIds);
                }
            })
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'type', 'is_active']);

        $taxes = Tax::query()
            ->ordered()
            ->get(['id', 'code', 'name', 'tax_category', 'calculation_type', 'rate', 'direction', 'is_active']);

        return Inertia::render('Accounting/JournalEntries/Edit', [
            'entry' => $journalEntry,
            'accounts' => $accounts,
            'taxes' => $taxes,
        ]);
    }

    public function update(
        UpdateJournalEntryRequest $request,
        JournalEntry $journalEntry,
        JournalEntryService $journalEntryService
    ): RedirectResponse {
        $journalEntryService->update(
            $journalEntry->id,
            $request->validated(),
            (int) $request->user()->id
        );

        return redirect()
            ->route('journal-entries.show', $journalEntry->id)
            ->with('success', 'Journal entry updated successfully.');
    }

    public function show(
        JournalEntry $journalEntry,
        VoucherTaxPostingHelper $taxPostingHelper
    ): Response {
        $journalEntry->load([
            'lines.account',
            'lines.tax:id,code,name,tax_category,calculation_type,rate,direction',
            'creator',
            'poster',
            'reversedEntry',
            'reversal',
            'paymentVoucher.lines.taxes',
            'cashPaymentVoucher.lines.taxes',
            'cashReceiptVoucher.lines.taxes',
            'cashSalesInvoice.lines.taxes',
            'pettyCashPaymentVoucher.lines.taxes',
            'journalVoucher.lines.taxes',
        ]);

        $sourceVoucher = $journalEntry->resolveSourceVoucher();
        $sourceVoucherMeta = null;
        $taxBreakdown = [
            'items' => [],
            'total_tax_amount' => '0.00',
            'total_tax_etb' => '0.00',
        ];

        if ($sourceVoucher) {
            if (method_exists($sourceVoucher, 'lines')) {
                $taxBreakdown = $taxPostingHelper->summarizeTaxBreakdownFromLines($sourceVoucher->lines);
            }

            $sourceVoucherMeta = match (true) {
                $sourceVoucher instanceof PaymentVoucher => [
                    'type_label' => 'Payment Voucher',
                    'number' => $sourceVoucher->voucher_number,
                    'url' => "/payment-vouchers/{$sourceVoucher->id}",
                    'currency_code' => $sourceVoucher->currency_code,
                    'exchange_rate' => $sourceVoucher->exchange_rate,
                    'subtotal_amount' => $sourceVoucher->subtotal_amount,
                    'total_amount' => $sourceVoucher->total_amount,
                    'total_etb' => $sourceVoucher->total_etb,
                ],
                $sourceVoucher instanceof CashPaymentVoucher => [
                    'type_label' => 'Cash Payment Voucher',
                    'number' => $sourceVoucher->voucher_number,
                    'url' => "/cash-payment-vouchers/{$sourceVoucher->id}",
                    'currency_code' => $sourceVoucher->currency_code,
                    'exchange_rate' => $sourceVoucher->exchange_rate,
                    'subtotal_amount' => $sourceVoucher->subtotal_amount,
                    'total_amount' => $sourceVoucher->total_amount,
                    'total_etb' => $sourceVoucher->total_etb,
                ],
                $sourceVoucher instanceof CashReceiptVoucher => [
                    'type_label' => 'Cash Receipt Voucher',
                    'number' => $sourceVoucher->voucher_number,
                    'url' => "/cash-receipt-vouchers/{$sourceVoucher->id}",
                    'currency_code' => $sourceVoucher->currency_code,
                    'exchange_rate' => $sourceVoucher->exchange_rate,
                    'subtotal_amount' => $sourceVoucher->subtotal_amount,
                    'total_amount' => $sourceVoucher->total_amount,
                    'total_etb' => $sourceVoucher->total_etb,
                ],
                $sourceVoucher instanceof CashSalesInvoice => [
                    'type_label' => 'Cash Sales Invoice',
                    'number' => $sourceVoucher->invoice_number,
                    'url' => "/cash-sales-invoices/{$sourceVoucher->id}",
                    'currency_code' => $sourceVoucher->currency_code,
                    'exchange_rate' => $sourceVoucher->exchange_rate,
                    'subtotal_amount' => $sourceVoucher->subtotal_amount,
                    'total_amount' => $sourceVoucher->total_amount,
                    'total_etb' => $sourceVoucher->total_etb,
                ],
                $sourceVoucher instanceof PettyCashPaymentVoucher => [
                    'type_label' => 'Petty Cash Payment Voucher',
                    'number' => $sourceVoucher->voucher_number,
                    'url' => "/petty-cash-payment-vouchers/{$sourceVoucher->id}",
                    'currency_code' => $sourceVoucher->currency_code,
                    'exchange_rate' => $sourceVoucher->exchange_rate,
                    'subtotal_amount' => $sourceVoucher->subtotal_amount,
                    'total_amount' => $sourceVoucher->total_amount,
                    'total_etb' => $sourceVoucher->total_etb,
                ],
                $sourceVoucher instanceof JournalVoucher => [
                    'type_label' => 'Journal Voucher',
                    'number' => $sourceVoucher->voucher_number,
                    'url' => "/journal-vouchers/{$sourceVoucher->id}",
                    'currency_code' => $sourceVoucher->currency_code,
                    'exchange_rate' => $sourceVoucher->exchange_rate,
                    'subtotal_amount' => $sourceVoucher->total_debit_currency,
                    'total_amount' => $sourceVoucher->total_debit_currency,
                    'total_etb' => $sourceVoucher->total_debit_etb,
                ],
                default => null,
            };
        }

        return Inertia::render('Accounting/JournalEntries/Show', [
            'entry' => $journalEntry,
            'sourceVoucher' => $sourceVoucherMeta,
            'taxBreakdown' => $taxBreakdown,
        ]);
    }


/**
 * Post a draft journal entry.
 */
public function post(
    JournalEntry $journalEntry,
    JournalEntryService $journalEntryService
): RedirectResponse {

    $journalEntryService->post(
        $journalEntry->id,
        (int) request()->user()->id
    );

    return redirect()
        ->route('journal-entries.show', $journalEntry->id)
        ->with('success', 'Journal entry posted successfully.');
}


}
