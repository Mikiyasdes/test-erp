
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_vouchers', function (Blueprint $table) {
            $table->string('voucher_number', 30)->unique();
            $table->date('voucher_date');
            $table->string('payee_name', 150);
            $table->string('reference_number', 50)->nullable();

            $table->foreignId('bank_account_id')
                ->constrained('accounts')
                ->restrictOnDelete();

            $table->string('payment_method', 30)->default('bank_transfer');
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

            $table->index(['voucher_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('payment_vouchers', function (Blueprint $table) {
            $table->dropForeign(['bank_account_id']);
            $table->dropForeign(['journal_entry_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['posted_by']);

            $table->dropIndex(['status']);
            $table->dropIndex(['voucher_date', 'status']);

            $table->dropUnique(['voucher_number']);
            $table->dropUnique(['journal_entry_id']);

            $table->dropColumn([
                'voucher_number',
                'voucher_date',
                'payee_name',
                'reference_number',
                'bank_account_id',
                'payment_method',
                'narration',
                'status',
                'journal_entry_id',
                'created_by',
                'posted_by',
                'posted_at',
            ]);
        });
    }
};
