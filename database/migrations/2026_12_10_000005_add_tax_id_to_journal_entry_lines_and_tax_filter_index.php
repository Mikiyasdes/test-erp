<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voucher_line_taxes', function (Blueprint $table) {
            $table->index(
                ['tax_id', 'taxable_type', 'taxable_id'],
                'vlt_tax_taxable_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('voucher_line_taxes', function (Blueprint $table) {
            $table->dropIndex('vlt_tax_taxable_idx');
        });
    }
};