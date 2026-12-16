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
        Schema::table('journal_entries', function (Blueprint $table) {
                    $table->foreignId('reverses_entry_id')
            ->nullable()
            ->unique()
            ->constrained('journal_entries')
            ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
                    $table->dropForeign(['reverses_entry_id']);
        $table->dropUnique(['reverses_entry_id']);
        $table->dropColumn('reverses_entry_id');
        });
    }
};
