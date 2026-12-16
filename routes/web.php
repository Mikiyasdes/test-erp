<?php

use App\Http\Controllers\Accounting\CashReceiptVoucherController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Accounting\AccountController;
use App\Http\Controllers\Accounting\JournalEntryController;
use App\Http\Controllers\Accounting\GeneralLedgerController;
use App\Http\Controllers\Accounting\TrialBalanceController;
use App\Http\Controllers\Accounting\PaymentVoucherController;
use App\Http\Controllers\Accounting\CashPaymentVoucherController;
use App\Http\Controllers\Accounting\AccountImportController;
use App\Http\Controllers\Accounting\JournalVoucherController;
use App\Http\Controllers\Accounting\CashSalesInvoiceController;
use App\Http\Controllers\Accounting\PettyCashPaymentVoucherController;
use App\Http\Controllers\Accounting\TaxConfigurationController;
use App\Http\Controllers\Accounting\FiscalYearController;
use App\Http\Controllers\Accounting\AccountingPeriodController;
use App\Http\Controllers\Accounting\BalanceSheetController;
use App\Http\Controllers\Accounting\IncomeStatementController;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::get('/accounts', [AccountController::class,'index'])->name('accounts.index');

    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');

    Route::get('/journal-entries', [JournalEntryController::class, 'index'])
    ->name('journal-entries.index');

Route::get('/journal-entries/{journalEntry}', [JournalEntryController::class, 'show'])
    ->name('journal-entries.show');

Route::get('/journal-entries/{journalEntry}/edit', [JournalEntryController::class, 'edit'])
    ->name('journal-entries.edit');

Route::put('/journal-entries/{journalEntry}', [JournalEntryController::class, 'update'])
    ->name('journal-entries.update');

    Route::post(
    '/journal-entries/{journalEntry}/post',
    [JournalEntryController::class, 'post']
)->name('journal-entries.post');

Route::get('/general-ledger', [GeneralLedgerController::class, 'index'])
    ->name('general-ledger.index');

    Route::get('/trial-balance', [TrialBalanceController::class, 'index'])
    ->name('trial-balance.index');

    Route::get('/taxes', [TaxConfigurationController::class, 'index'])
        ->name('taxes.index');

    Route::post('/taxes', [TaxConfigurationController::class, 'store'])
        ->name('taxes.store');

    Route::post('/taxes/setup-defaults', [TaxConfigurationController::class, 'setupDefaults'])
        ->name('taxes.setup-defaults');

    Route::patch('/taxes/{tax}', [TaxConfigurationController::class, 'update'])
        ->name('taxes.update');


    Route::prefix('payment-vouchers')->name('payment-vouchers.')->group(function () {
    Route::get('/', [PaymentVoucherController::class, 'index'])
        ->name('index');

    Route::get('/create', [PaymentVoucherController::class, 'create'])
        ->name('create');

    Route::post('/', [PaymentVoucherController::class, 'store'])
        ->name('store');

    Route::get('/{paymentVoucher}', [PaymentVoucherController::class, 'show'])
        ->name('show');

    Route::post('/{paymentVoucher}/post', [PaymentVoucherController::class, 'post'])
        ->name('post');
});

Route::prefix('cash-payment-vouchers')
    ->name('cash-payment-vouchers.')
    ->group(function () {
        Route::get(
            '/',
            [CashPaymentVoucherController::class, 'index']
        )->name('index');

        Route::get(
            '/create',
            [CashPaymentVoucherController::class, 'create']
        )->name('create');

        Route::post(
            '/',
            [CashPaymentVoucherController::class, 'store']
        )->name('store');

        Route::get(
            '/{cashPaymentVoucher}',
            [CashPaymentVoucherController::class, 'show']
        )->name('show');

        Route::post(
            '/{cashPaymentVoucher}/post',
            [CashPaymentVoucherController::class, 'post']
        )->name('post');
    });

    Route::get(
    '/accounts/import-template',
    [AccountImportController::class, 'template']
)->name('accounts.import-template');

Route::post(
    '/accounts/import',
    [AccountImportController::class, 'import']
)->name('accounts.import');


Route::prefix('journal-vouchers')->name('journal-vouchers.')->group(function () {
    Route::get('/', [JournalVoucherController::class, 'index'])
        ->name('index');

    Route::get('/create', [JournalVoucherController::class, 'create'])
        ->name('create');

    Route::post('/', [JournalVoucherController::class, 'store'])
        ->name('store');

    Route::get('/{journalVoucher}', [JournalVoucherController::class, 'show'])
        ->name('show');

    Route::post('/{journalVoucher}/post', [JournalVoucherController::class, 'post'])
        ->name('post');
});

Route::prefix('cash-receipt-vouchers')
    ->name('cash-receipt-vouchers.')
    ->group(function () {
        Route::get('/', [CashReceiptVoucherController::class, 'index'])
            ->name('index');

        Route::get('/create', [CashReceiptVoucherController::class, 'create'])
            ->name('create');

        Route::post('/', [CashReceiptVoucherController::class, 'store'])
            ->name('store');

        Route::get('/{cashReceiptVoucher}', [CashReceiptVoucherController::class, 'show'])
            ->name('show');

        Route::post('/{cashReceiptVoucher}/post', [CashReceiptVoucherController::class, 'post'])
            ->name('post');
    });

    Route::prefix('cash-sales-invoices')
    ->name('cash-sales-invoices.')
    ->group(function () {
        Route::get('/', [CashSalesInvoiceController::class, 'index'])
            ->name('index');

        Route::get('/create', [CashSalesInvoiceController::class, 'create'])
            ->name('create');

        Route::post('/', [CashSalesInvoiceController::class, 'store'])
            ->name('store');

        Route::get('/{cashSalesInvoice}', [CashSalesInvoiceController::class, 'show'])
            ->name('show');

        Route::post('/{cashSalesInvoice}/post', [CashSalesInvoiceController::class, 'post'])
            ->name('post');
    });

Route::prefix('petty-cash-payment-vouchers')
    ->name('petty-cash-payment-vouchers.')
    ->group(function () {
        Route::get('/', [PettyCashPaymentVoucherController::class, 'index'])
            ->name('index');

        Route::get('/create', [PettyCashPaymentVoucherController::class, 'create'])
            ->name('create');

        Route::post('/', [PettyCashPaymentVoucherController::class, 'store'])
            ->name('store');

        Route::get('/{pettyCashPaymentVoucher}', [PettyCashPaymentVoucherController::class, 'show'])
            ->name('show');

        Route::post('/{pettyCashPaymentVoucher}/post', [PettyCashPaymentVoucherController::class, 'post'])
            ->name('post');
    });
    // Fiscal Year Management
Route::prefix('fiscal-years')
    ->name('fiscal-years.')
    ->controller(FiscalYearController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/{fiscalYear}/open', 'open')->name('open');
        Route::post('/{fiscalYear}/close', 'close')->name('close');
    });

// Accounting Period Management
Route::prefix('accounting-periods')
    ->name('accounting-periods.')
    ->controller(AccountingPeriodController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{accountingPeriod}/close', 'close')->name('close');
    });
    
    Route::get('/balance-sheet', [BalanceSheetController::class, 'index'])
    ->name('balance-sheet.index');

    Route::get('/income-statement', [IncomeStatementController::class, 'index'])
    ->name('income-statement.index');

});

require __DIR__.'/settings.php';
