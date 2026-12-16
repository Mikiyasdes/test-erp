<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->string('currency_code', 3)->default('ETB')->after('description');
            $table->decimal('exchange_rate', 18, 6)->default(1)->after('currency_code');
        });

        // 5 single-amount voucher header tables
        foreach ([
            'payment_vouchers',
            'cash_payment_vouchers',
            'cash_receipt_vouchers',
            'cash_sales_invoices',
            'petty_cash_payment_vouchers',
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->string('currency_code', 3)->default('ETB')->after('narration');
                $table->decimal('exchange_rate', 18, 6)->default(1)->after('currency_code');

                if (in_array($tableName, ['payment_vouchers', 'cash_payment_vouchers'], true)) {
                    $table->string('payment_type', 30)->default('direct_expense')->after('payment_method');
                }

                $table->decimal('subtotal_amount', 20, 2)->default(0)->after('exchange_rate');
                $table->decimal('vat_amount', 20, 2)->default(0)->after('subtotal_amount');
                $table->decimal('excise_amount', 20, 2)->default(0)->after('vat_amount');
                $table->decimal('wht_amount', 20, 2)->default(0)->after('excise_amount');
                $table->decimal('total_amount', 20, 2)->default(0)->after('wht_amount');

                $table->decimal('subtotal_etb', 20, 2)->default(0)->after('total_amount');
                $table->decimal('vat_etb', 20, 2)->default(0)->after('subtotal_etb');
                $table->decimal('excise_etb', 20, 2)->default(0)->after('vat_etb');
                $table->decimal('wht_etb', 20, 2)->default(0)->after('excise_etb');
                $table->decimal('total_etb', 20, 2)->default(0)->after('wht_etb');
            });
        }

        // 5 single-amount voucher line tables
        foreach ([
            'payment_voucher_lines',
            'cash_payment_voucher_lines',
            'cash_receipt_voucher_lines',
            'cash_sales_invoice_lines',
            'petty_cash_payment_voucher_lines',
        ] as $lineTable) {
            Schema::table($lineTable, function (Blueprint $table) {
                $table->decimal('vat_amount', 20, 2)->default(0)->after('amount');
                $table->decimal('excise_amount', 20, 2)->default(0)->after('vat_amount');
                $table->decimal('wht_amount', 20, 2)->default(0)->after('excise_amount');
                $table->decimal('net_amount', 20, 2)->default(0)->after('wht_amount');
                $table->decimal('base_amount_etb', 20, 2)->default(0)->after('net_amount');
                $table->decimal('vat_amount_etb', 20, 2)->default(0)->after('base_amount_etb');
                $table->decimal('excise_amount_etb', 20, 2)->default(0)->after('vat_amount_etb');
                $table->decimal('wht_amount_etb', 20, 2)->default(0)->after('excise_amount_etb');
                $table->decimal('net_amount_etb', 20, 2)->default(0)->after('wht_amount_etb');
            });
        }

        // Journal Vouchers (debit/credit currency support)
        Schema::table('journal_vouchers', function (Blueprint $table) {
            $table->string('currency_code', 3)->default('ETB')->after('narration');
            $table->decimal('exchange_rate', 18, 6)->default(1)->after('currency_code');
            $table->decimal('total_debit_currency', 20, 2)->default(0)->after('exchange_rate');
            $table->decimal('total_credit_currency', 20, 2)->default(0)->after('total_debit_currency');
            $table->decimal('total_debit_etb', 20, 2)->default(0)->after('total_credit_currency');
            $table->decimal('total_credit_etb', 20, 2)->default(0)->after('total_debit_etb');
        });

        Schema::table('journal_voucher_lines', function (Blueprint $table) {
            $table->decimal('debit_currency', 20, 2)->default(0)->after('description');
            $table->decimal('credit_currency', 20, 2)->default(0)->after('debit_currency');
        });

        // Backfill historical ETB records non-destructively
        $voucherLinePairs = [
            ['payment_vouchers', 'payment_voucher_lines', 'payment_voucher_id'],
            ['cash_payment_vouchers', 'cash_payment_voucher_lines', 'cash_payment_voucher_id'],
            ['cash_receipt_vouchers', 'cash_receipt_voucher_lines', 'cash_receipt_voucher_id'],
            ['cash_sales_invoices', 'cash_sales_invoice_lines', 'cash_sales_invoice_id'],
            ['petty_cash_payment_vouchers', 'petty_cash_payment_voucher_lines', 'petty_cash_payment_voucher_id'],
        ];

        foreach ($voucherLinePairs as [$headerTable, $lineTable, $fk]) {
            DB::table($lineTable)->update([
                'net_amount' => DB::raw('amount'),
                'base_amount_etb' => DB::raw('amount'),
                'net_amount_etb' => DB::raw('amount'),
            ]);

            $sums = DB::table($lineTable)
                ->select($fk)
                ->selectRaw('COALESCE(SUM(amount), 0) as total')
                ->groupBy($fk)
                ->get();

            foreach ($sums as $row) {
                DB::table($headerTable)
                    ->where('id', $row->{$fk})
                    ->update([
                        'subtotal_amount' => $row->total,
                        'total_amount' => $row->total,
                        'subtotal_etb' => $row->total,
                        'total_etb' => $row->total,
                    ]);
            }
        }

        DB::table('journal_voucher_lines')->update([
            'debit_currency' => DB::raw('debit'),
            'credit_currency' => DB::raw('credit'),
        ]);

        $jvSums = DB::table('journal_voucher_lines')
            ->select('journal_voucher_id')
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
            ->groupBy('journal_voucher_id')
            ->get();

        foreach ($jvSums as $row) {
            DB::table('journal_vouchers')
                ->where('id', $row->journal_voucher_id)
                ->update([
                    'total_debit_currency' => $row->total_debit,
                    'total_credit_currency' => $row->total_credit,
                    'total_debit_etb' => $row->total_debit,
                    'total_credit_etb' => $row->total_credit,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('journal_voucher_lines', function (Blueprint $table) {
            $table->dropColumn(['debit_currency', 'credit_currency']);
        });

        Schema::table('journal_vouchers', function (Blueprint $table) {
            $table->dropColumn([
                'currency_code',
                'exchange_rate',
                'total_debit_currency',
                'total_credit_currency',
                'total_debit_etb',
                'total_credit_etb',
            ]);
        });

        foreach ([
            'payment_voucher_lines',
            'cash_payment_voucher_lines',
            'cash_receipt_voucher_lines',
            'cash_sales_invoice_lines',
            'petty_cash_payment_voucher_lines',
        ] as $lineTable) {
            Schema::table($lineTable, function (Blueprint $table) {
                $table->dropColumn([
                    'vat_amount',
                    'excise_amount',
                    'wht_amount',
                    'net_amount',
                    'base_amount_etb',
                    'vat_amount_etb',
                    'excise_amount_etb',
                    'wht_amount_etb',
                    'net_amount_etb',
                ]);
            });
        }

        foreach ([
            'payment_vouchers',
            'cash_payment_vouchers',
            'cash_receipt_vouchers',
            'cash_sales_invoices',
            'petty_cash_payment_vouchers',
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $cols = [
                    'currency_code',
                    'exchange_rate',
                    'subtotal_amount',
                    'vat_amount',
                    'excise_amount',
                    'wht_amount',
                    'total_amount',
                    'subtotal_etb',
                    'vat_etb',
                    'excise_etb',
                    'wht_etb',
                    'total_etb',
                ];
                if (in_array($tableName, ['payment_vouchers', 'cash_payment_vouchers'], true)) {
                    $cols[] = 'payment_type';
                }
                $table->dropColumn($cols);
            });
        }

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropColumn(['currency_code', 'exchange_rate']);
        });
    }
};
