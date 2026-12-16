
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->boolean('is_cash_equivalent')
                ->default(false)
                ->after('is_active');

            $table->enum('cash_flow_category', [
                'operating',
                'investing',
                'financing',
            ])
                ->nullable()
                ->after('is_cash_equivalent');

            $table->enum('cash_flow_adjustment', [
                'add_back',
                'deduct',
            ])
                ->nullable()
                ->after('cash_flow_category');

            $table->index(
                ['cash_flow_category', 'type'],
                'accounts_cash_flow_category_type_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropIndex('accounts_cash_flow_category_type_index');

            $table->dropColumn([
                'is_cash_equivalent',
                'cash_flow_category',
                'cash_flow_adjustment',
            ]);
        });
    }
};
