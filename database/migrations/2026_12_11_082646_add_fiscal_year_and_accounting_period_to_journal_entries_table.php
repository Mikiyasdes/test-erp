
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->foreignId('fiscal_year_id')
                ->nullable()
                ->after('entry_date')
                ->constrained('fiscal_years')
                ->restrictOnDelete();

            $table->foreignId('accounting_period_id')
                ->nullable()
                ->after('fiscal_year_id')
                ->constrained('accounting_periods')
                ->restrictOnDelete();

            $table->index(
                ['fiscal_year_id', 'accounting_period_id'],
                'journal_entries_fiscal_period_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropIndex('journal_entries_fiscal_period_index');
            $table->dropConstrainedForeignId('accounting_period_id');
            $table->dropConstrainedForeignId('fiscal_year_id');
        });
    }
};
