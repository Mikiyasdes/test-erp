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
    Schema::create('journal_entries', function (Blueprint $table) {
        $table->id();

        $table->string('entry_number', 30)->unique();
        $table->date('entry_date');
        $table->string('reference', 100)->nullable();
        $table->text('description')->nullable();

        $table->string('status', 20)->default('draft')->index();

        $table->decimal('total_debit', 20, 2)->default(0);
        $table->decimal('total_credit', 20, 2)->default(0);

        $table->foreignId('created_by')
            ->constrained('users')
            ->restrictOnDelete();

        $table->foreignId('posted_by')
            ->nullable()
            ->constrained('users')
            ->restrictOnDelete();

        $table->timestamp('posted_at')->nullable();

        $table->timestamps();

        $table->index(['entry_date', 'status']);
    });
}

public function down(): void
{
    Schema::dropIfExists('journal_entries');
}

};
