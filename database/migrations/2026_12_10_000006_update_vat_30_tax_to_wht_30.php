<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $vat30 = DB::table('taxes')->where('code', 'vat_30')->first();
        if (! $vat30) {
            return;
        }

        $whtPayableId = DB::table('accounts')
            ->whereRaw('LOWER(name) = ?', ['wht payable'])
            ->where('is_group', false)
            ->value('id');

        $whtReceivableId = DB::table('accounts')
            ->whereRaw('LOWER(name) = ?', ['wht receivable'])
            ->where('is_group', false)
            ->value('id');

        $targetCode = DB::table('taxes')->where('code', 'wht_30')->exists()
            ? $vat30->code
            : 'wht_30';

        DB::table('taxes')
            ->where('id', $vat30->id)
            ->update([
                'code' => $targetCode,
                'name' => 'WHT (30%)',
                'tax_category' => 'wht',
                'direction' => 'deduct',
                'rate' => '30.0000',
                'input_account_id' => $whtPayableId ?: $vat30->input_account_id,
                'output_account_id' => $whtReceivableId ?: $vat30->output_account_id,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        $wht30 = DB::table('taxes')->where('code', 'wht_30')->first();
        if (! $wht30) {
            return;
        }

        $inputVatId = DB::table('accounts')
            ->whereRaw('LOWER(name) = ?', ['input vat'])
            ->where('is_group', false)
            ->value('id');

        $outputVatId = DB::table('accounts')
            ->whereRaw('LOWER(name) = ?', ['output vat'])
            ->where('is_group', false)
            ->value('id');

        DB::table('taxes')
            ->where('id', $wht30->id)
            ->update([
                'code' => 'vat_30',
                'name' => '30% VAT',
                'tax_category' => 'vat',
                'direction' => 'add',
                'rate' => '30.0000',
                'input_account_id' => $inputVatId ?: null,
                'output_account_id' => $outputVatId ?: null,
                'updated_at' => now(),
            ]);
    }
};
