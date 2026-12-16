<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('petty_cash_payment_voucher_lines')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('petty_cash_payment_voucher_lines'));
        $hasUniqueLineIndex = $indexes->contains(function (array $index): bool {
            return $index['unique'] === true
                && $index['columns'] === ['petty_cash_payment_voucher_id', 'line_number'];
        });

        $hasAccountIndex = $indexes->contains(function (array $index): bool {
            return ($index['columns'][0] ?? null) === 'account_id';
        });

        $foreignKeys = collect(Schema::getForeignKeys('petty_cash_payment_voucher_lines'));
        $hasVoucherFk = $foreignKeys->contains(function (array $fk): bool {
            return $fk['columns'] === ['petty_cash_payment_voucher_id'];
        });
        $hasAccountFk = $foreignKeys->contains(function (array $fk): bool {
            return $fk['columns'] === ['account_id'];
        });

        Schema::table('petty_cash_payment_voucher_lines', function (Blueprint $table) use (
            $hasUniqueLineIndex,
            $hasAccountIndex,
            $hasVoucherFk,
            $hasAccountFk
        ) {
            if (! $hasUniqueLineIndex) {
                $table->unique(
                    ['petty_cash_payment_voucher_id', 'line_number'],
                    'pcpv_lines_voucher_line_unique'
                );
            }

            if (! $hasAccountIndex) {
                $table->index('account_id', 'pcpv_lines_account_id_index');
            }

            if (! $hasVoucherFk) {
                $table->foreign('petty_cash_payment_voucher_id', 'pcpv_lines_voucher_id_fk')
                    ->references('id')
                    ->on('petty_cash_payment_vouchers')
                    ->cascadeOnDelete();
            }

            if (! $hasAccountFk) {
                $table->foreign('account_id', 'pcpv_lines_account_id_fk')
                    ->references('id')
                    ->on('accounts')
                    ->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        // Deliberately non-destructive: leaves pre-existing constraints intact.
    }
};
