<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_payment_voucher_lines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cash_payment_voucher_id')
                ->constrained('cash_payment_vouchers')
                ->cascadeOnDelete();

            $table->unsignedInteger('line_number');

            $table->foreignId('account_id')
                ->constrained('accounts')
                ->restrictOnDelete();

            $table->text('description')->nullable();

            $table->decimal('amount', 20, 2);

            $table->timestamps();

$table->unique(
    ['cash_payment_voucher_id', 'line_number'],
    'cpv_lines_voucher_line_unique'
);

            $table->index('account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_payment_voucher_lines');
    }
};