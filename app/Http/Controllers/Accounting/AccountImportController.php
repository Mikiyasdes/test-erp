<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\ImportAccountsRequest;
use App\Services\Accounting\AccountImportService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountImportController extends Controller
{
    public function import(
        ImportAccountsRequest $request,
        AccountImportService $accountImportService
    ): RedirectResponse {
        $count = $accountImportService->import(
            $request->file('file')
        );

        return redirect()
            ->route('accounts.index')
            ->with('success', "{$count} accounts imported successfully.");
    }

    public function template(): StreamedResponse
    {
        $headers = [
            'code',
            'name',
            'type',
            'parent_code',
            'is_group',
            'is_active',
            'description',
            'is_cash_equivalent',
            'cash_flow_category',
            'cash_flow_adjustment',
        ];

        $rows = [
            ['1000', 'Assets', 'asset', '', 'TRUE', 'TRUE', 'All company assets', 'FALSE', '', ''],
            ['1100', 'Current Assets', 'asset', '1000', 'TRUE', 'TRUE', 'Current assets', 'FALSE', '', ''],
            ['1110', 'Cash on Hand', 'asset', '1100', 'FALSE', 'TRUE', 'Physical cash', 'TRUE', '', ''],
            ['1120', 'Bank Accounts', 'asset', '1100', 'TRUE', 'TRUE', 'Bank account group', 'FALSE', '', ''],
            ['1121', 'Operating Bank Account', 'asset', '1120', 'FALSE', 'TRUE', 'Operating bank account', 'TRUE', '', ''],
            ['1130', 'Accounts Receivable', 'asset', '1100', 'FALSE', 'TRUE', 'Customer receivables', 'FALSE', 'operating', ''],
            ['1500', 'Property Plant and Equipment', 'asset', '1000', 'FALSE', 'TRUE', 'Fixed assets', 'FALSE', 'investing', ''],
            ['2000', 'Liabilities', 'liability', '', 'TRUE', 'TRUE', 'Company liabilities', 'FALSE', '', ''],
            ['2100', 'Accounts Payable', 'liability', '2000', 'FALSE', 'TRUE', 'Supplier payables', 'FALSE', 'operating', ''],
            ['2500', 'Long-term Bank Loan', 'liability', '2000', 'FALSE', 'TRUE', 'Long-term borrowing', 'FALSE', 'financing', ''],
            ['3000', 'Equity', 'equity', '', 'TRUE', 'TRUE', 'Owner equity', 'FALSE', '', ''],
            ['3100', 'Share Capital', 'equity', '3000', 'FALSE', 'TRUE', 'Capital contributed by owners', 'FALSE', 'financing', ''],
            ['4000', 'Revenue', 'revenue', '', 'TRUE', 'TRUE', 'Company revenue', 'FALSE', '', ''],
            ['4100', 'Sales Revenue', 'revenue', '4000', 'FALSE', 'TRUE', 'Sales income', 'FALSE', '', ''],
            ['5000', 'Expenses', 'expense', '', 'TRUE', 'TRUE', 'Company expenses', 'FALSE', '', ''],
            ['5100', 'Depreciation Expense', 'expense', '5000', 'FALSE', 'TRUE', 'Depreciation expense', 'FALSE', '', 'add_back'],
        ];

        return response()->streamDownload(function () use ($headers, $rows) {
            $output = fopen('php://output', 'w');

            // UTF-8 BOM for spreadsheet compatibility.
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, $headers);

            foreach ($rows as $row) {
                fputcsv($output, $row);
            }

            fclose($output);
        }, 'chart-of-accounts-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
