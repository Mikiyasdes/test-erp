<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->id();

            $table->foreignId('fiscal_year_id')
                ->constrained('fiscal_years')
                ->cascadeOnDelete();

            $table->string('name', 100);
            $table->unsignedTinyInteger('period_number');

            $table->date('start_date');
            $table->date('end_date');

            $table->string('status', 20)
                ->default('open')
                ->index();

            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('closed_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['fiscal_year_id', 'period_number'],
                'accounting_period_year_number_unique'
            );

            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_periods');
    }
};