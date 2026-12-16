<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_receipt_vouchers', function (Blueprint $table) {
            $table->id();

            $table->string('voucher_number', 30)->unique();
            $table->date('voucher_date');

            $table->string('received_from', 150);
            $table->string('reference_number', 50)->nullable();

            $table->foreignId('receiving_account_id')
                ->constrained('accounts')
                ->restrictOnDelete();

            $table->string('payment_method', 30)->default('cash');
            $table->text('narration')->nullable();

            $table->string('status', 20)->default('draft')->index();

            $table->foreignId('journal_entry_id')
                ->nullable()
                ->unique()
                ->constrained('journal_entries')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('posted_at')->nullable();

            $table->timestamps();

            $table->index(['voucher_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_receipt_vouchers');
    }
};
