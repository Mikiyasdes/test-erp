<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('petty_cash_payment_vouchers', function (Blueprint $table) {
            $table->id();

            $table->string('voucher_number', 30)->unique();
            $table->date('voucher_date');
            $table->string('payee_name', 150);
            $table->string('reference_number', 50)->nullable();

            $table->foreignId('petty_cash_account_id')
                ->constrained('accounts')
                ->restrictOnDelete();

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
        Schema::dropIfExists('petty_cash_payment_vouchers');
    }
};