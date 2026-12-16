<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();

            // Account identification
            $table->string('code', 30)->unique();
            $table->string('name', 150);

            // Accounting classification
            $table->enum('type', [
                'asset',
                'liability',
                'equity',
                'revenue',
                'expense',
            ]);

            $table->text('description')->nullable();

            // Account hierarchy
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('accounts')
                ->restrictOnDelete();

            // Group or ledger account
            $table->boolean('is_group')->default(true);

            // Account status
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Useful for hierarchical account queries
            $table->index('parent_id');
            $table->index(['type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
