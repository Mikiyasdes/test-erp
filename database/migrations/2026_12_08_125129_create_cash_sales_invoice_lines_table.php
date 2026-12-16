<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('cash_sales_invoice_lines', function (Blueprint $table) {
        $table->id();

        $table->foreignId('cash_sales_invoice_id')
            ->constrained('cash_sales_invoices')
            ->cascadeOnDelete();

        $table->unsignedInteger('line_number');

        $table->foreignId('account_id')
            ->constrained('accounts')
            ->restrictOnDelete();

        $table->text('description')->nullable();

        $table->decimal('amount', 20, 2);

        $table->timestamps();

        $table->unique(
            ['cash_sales_invoice_id', 'line_number'],
            'csi_lines_invoice_line_unique'
        );

        $table->index('account_id');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
{
    Schema::dropIfExists('cash_sales_invoice_lines');
}
};
