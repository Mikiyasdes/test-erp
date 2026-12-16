<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'payment_voucher_lines',
            'cash_payment_voucher_lines',
            'cash_receipt_voucher_lines',
        ] as $tableName) {
            $indexName = $tableName . '_cash_flow_activity_index';

            Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                $table->enum('cash_flow_activity', [
                    'operating',
                    'investing',
                    'financing',
                ])->nullable()->after('description');

                $table->index('cash_flow_activity', $indexName);
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'payment_voucher_lines',
            'cash_payment_voucher_lines',
            'cash_receipt_voucher_lines',
        ] as $tableName) {
            $indexName = $tableName . '_cash_flow_activity_index';

            Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                $table->dropIndex($indexName);
                $table->dropColumn('cash_flow_activity');
            });
        }
    }
};
