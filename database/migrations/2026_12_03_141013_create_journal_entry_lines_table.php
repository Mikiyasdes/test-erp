<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    
public function up(): void
{
    Schema::create('journal_entry_lines', function (Blueprint $table) {
        $table->id();

        $table->foreignId('journal_entry_id')
            ->constrained('journal_entries')
            ->cascadeOnDelete();

        $table->unsignedInteger('line_number');

        $table->foreignId('account_id')
            ->constrained('accounts')
            ->restrictOnDelete();

        $table->foreignId('tax_id')
            ->nullable()
            ->constrained('taxes')
            ->restrictOnDelete();

        $table->text('description')->nullable();

        $table->decimal('debit', 20, 2)->default(0);
        $table->decimal('credit', 20, 2)->default(0);

        $table->timestamps();

        $table->unique(['journal_entry_id', 'line_number']);
        $table->index('account_id');
    });

    if (DB::getDriverName() === 'mysql') {
        DB::statement("
            ALTER TABLE journal_entry_lines
            ADD CONSTRAINT chk_journal_lines_debit_nonnegative
                CHECK (debit >= 0),
            ADD CONSTRAINT chk_journal_lines_credit_nonnegative
                CHECK (credit >= 0),
            ADD CONSTRAINT chk_journal_lines_one_sided
                CHECK (
                    (debit > 0 AND credit = 0)
                    OR (credit > 0 AND debit = 0)
                ),
            ADD CONSTRAINT chk_journal_lines_positive_number
                CHECK (line_number > 0)
        ");
    }
}

public function down(): void
{
    Schema::dropIfExists('journal_entry_lines');
}

};
