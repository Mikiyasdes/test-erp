<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->string('tax_category', 20); // vat, wht, excise
            $table->string('calculation_type', 20); // percentage, manual_amount
            $table->decimal('rate', 8, 4)->nullable();
            $table->string('direction', 10)->default('add'); // add, deduct
            $table->foreignId('output_account_id')
                ->nullable()
                ->constrained('accounts')
                ->nullOnDelete();
            $table->foreignId('input_account_id')
                ->nullable()
                ->constrained('accounts')
                ->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();

        DB::table('taxes')->insertOrIgnore([
            [
                'code' => 'vat_0',
                'name' => '0% VAT',
                'tax_category' => 'vat',
                'calculation_type' => 'percentage',
                'rate' => '0.0000',
                'direction' => 'add',
                'output_account_id' => null,
                'input_account_id' => null,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'vat_15',
                'name' => '15% VAT',
                'tax_category' => 'vat',
                'calculation_type' => 'percentage',
                'rate' => '15.0000',
                'direction' => 'add',
                'output_account_id' => null,
                'input_account_id' => null,
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'wht_3',
                'name' => 'WHT (3%)',
                'tax_category' => 'wht',
                'calculation_type' => 'percentage',
                'rate' => '3.0000',
                'direction' => 'deduct',
                'output_account_id' => null,
                'input_account_id' => null,
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'vat_30',
                'name' => '30% VAT',
                'tax_category' => 'vat',
                'calculation_type' => 'percentage',
                'rate' => '30.0000',
                'direction' => 'add',
                'output_account_id' => null,
                'input_account_id' => null,
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'excise',
                'name' => 'Excise',
                'tax_category' => 'excise',
                'calculation_type' => 'manual_amount',
                'rate' => null,
                'direction' => 'add',
                'output_account_id' => null,
                'input_account_id' => null,
                'is_active' => true,
                'sort_order' => 5,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        Schema::create('voucher_line_taxes', function (Blueprint $table) {
            $table->id();
            $table->string('taxable_type', 150);
            $table->unsignedBigInteger('taxable_id');
            $table->foreignId('tax_id')
                ->constrained('taxes')
                ->restrictOnDelete();
            $table->string('tax_code', 30);
            $table->string('tax_name', 100);
            $table->string('tax_category', 20);
            $table->string('calculation_type', 20);
            $table->string('direction', 10);
            $table->decimal('rate', 8, 4)->nullable();
            $table->decimal('base_amount', 20, 2);
            $table->decimal('tax_amount', 20, 2);
            $table->decimal('base_amount_etb', 20, 2);
            $table->decimal('tax_amount_etb', 20, 2);
            $table->foreignId('posted_account_id')
                ->nullable()
                ->constrained('accounts')
                ->restrictOnDelete();
            $table->timestamps();

            $table->index(['taxable_type', 'taxable_id'], 'vlt_taxable_idx');
            $table->unique(['taxable_type', 'taxable_id', 'tax_id'], 'vlt_taxable_tax_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_line_taxes');
        Schema::dropIfExists('taxes');
    }
};
