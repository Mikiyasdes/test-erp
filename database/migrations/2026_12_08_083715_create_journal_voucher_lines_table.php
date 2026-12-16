
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_voucher_lines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('journal_voucher_id')
                ->constrained('journal_vouchers')
                ->cascadeOnDelete();

            $table->unsignedInteger('line_number');

            $table->foreignId('account_id')
                ->constrained('accounts')
                ->restrictOnDelete();

            $table->text('description')->nullable();

            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('credit', 20, 2)->default(0);

            $table->timestamps();

            $table->unique(
                ['journal_voucher_id', 'line_number'],
                'jv_lines_voucher_line_unique'
            );

            $table->index('account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_voucher_lines');
    }
};
