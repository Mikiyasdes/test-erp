<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_voucher_lines', function (Blueprint $table) {
            $table->enum('cash_flow_activity', [
                'operating',
                'investing',
                'financing',
            ])->nullable()->after('credit');

            $table->index('cash_flow_activity');
        });
    }

    public function down(): void
    {
        Schema::table('journal_voucher_lines', function (Blueprint $table) {
            $table->dropIndex(['cash_flow_activity']);
            $table->dropColumn('cash_flow_activity');
        });
    }
};