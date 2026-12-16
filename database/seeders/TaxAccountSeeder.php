<?php

namespace Database\Seeders;

use App\Models\Accounting\Account;
use App\Models\Accounting\Tax;
use Illuminate\Database\Seeder;

class TaxAccountSeeder extends Seeder
{
    public function run(): void
    {
        $assetsGroup = $this->findOrCreateGroupAccount(
            code: '1000',
            name: 'Assets',
            type: 'asset'
        );

        $currentAssetsGroup = $this->findOrCreateGroupAccount(
            code: '1100',
            name: 'Current Assets',
            type: 'asset',
            parentId: $assetsGroup->id
        );

        $liabilitiesGroup = $this->findOrCreateGroupAccount(
            code: '2000',
            name: 'Liabilities',
            type: 'liability'
        );

        $currentLiabilitiesGroup = $this->findOrCreateGroupAccount(
            code: '2100',
            name: 'Current Liabilities',
            type: 'liability',
            parentId: $liabilitiesGroup->id
        );

        $expensesGroup = $this->findOrCreateGroupAccount(
            code: '5000',
            name: 'Expenses',
            type: 'expense'
        );

        $inputVat = $this->findOrCreateLedgerAccount(
            preferredCode: '1140',
            name: 'Input VAT',
            type: 'asset',
            parentId: $currentAssetsGroup->id,
            description: 'Recoverable VAT paid on purchases and expenses.'
        );

        $whtReceivable = $this->findOrCreateLedgerAccount(
            preferredCode: '1150',
            name: 'WHT Receivable',
            type: 'asset',
            parentId: $currentAssetsGroup->id,
            description: 'Withholding tax deducted by customers on sales and receipts.'
        );

        $outputVat = $this->findOrCreateLedgerAccount(
            preferredCode: '2110',
            name: 'Output VAT',
            type: 'liability',
            parentId: $currentLiabilitiesGroup->id,
            description: 'VAT collected on sales and taxable receipts.'
        );

        $whtPayable = $this->findOrCreateLedgerAccount(
            preferredCode: '2120',
            name: 'WHT Payable',
            type: 'liability',
            parentId: $currentLiabilitiesGroup->id,
            description: 'Withholding tax deducted from supplier/vendor payments.'
        );

        $excisePayable = $this->findOrCreateLedgerAccount(
            preferredCode: '2130',
            name: 'Excise Tax Payable',
            type: 'liability',
            parentId: $currentLiabilitiesGroup->id,
            description: 'Excise tax collected on taxable sales.'
        );

        $exciseExpense = $this->findOrCreateLedgerAccount(
            preferredCode: '5210',
            name: 'Excise Tax Expense',
            type: 'expense',
            parentId: $expensesGroup->id,
            description: 'Excise tax incurred on purchases and expense vouchers.'
        );

        $this->ensureTaxMapped('vat_0', null, null);
        $this->ensureTaxMapped('vat_15', $inputVat->id, $outputVat->id);
        $this->ensureTaxMapped('wht_3', $whtPayable->id, $whtReceivable->id);
        $this->ensureTaxMapped('wht_30', $whtPayable->id, $whtReceivable->id);
        $this->ensureTaxMapped('vat_30', $whtPayable->id, $whtReceivable->id);
        $this->ensureTaxMapped('excise', $exciseExpense->id, $excisePayable->id);
    }

    private function findOrCreateGroupAccount(
        string $code,
        string $name,
        string $type,
        ?int $parentId = null
    ): Account {
        $existing = Account::query()
            ->where('code', $code)
            ->orWhereRaw('LOWER(name) = ?', [strtolower($name)])
            ->first();

        if ($existing) {
            return $existing;
        }

        return Account::create([
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'parent_id' => $parentId,
            'is_group' => true,
            'is_active' => true,
        ]);
    }

    private function findOrCreateLedgerAccount(
        string $preferredCode,
        string $name,
        string $type,
        ?int $parentId,
        string $description
    ): Account {
        $byName = Account::query()
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->where('type', $type)
            ->first();

        if ($byName) {
            return $byName;
        }

        $code = $this->findAvailableCode($preferredCode);

        return Account::create([
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'parent_id' => $parentId,
            'description' => $description,
            'is_group' => false,
            'is_active' => true,
        ]);
    }

    private function findAvailableCode(string $preferredCode): string
    {
        if (! Account::query()->where('code', $preferredCode)->exists()) {
            return $preferredCode;
        }

        $numeric = is_numeric($preferredCode) ? (int) $preferredCode : 2900;
        for ($i = 1; $i <= 99; $i++) {
            $candidate = (string) ($numeric + $i);
            if (! Account::query()->where('code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $preferredCode . '-TAX';
    }

    private function ensureTaxMapped(string $taxCode, ?int $inputAccountId, ?int $outputAccountId): void
    {
        $tax = Tax::query()->where('code', $taxCode)->first();
        if (! $tax) {
            return;
        }

        $updates = [];
        if ($tax->input_account_id === null && $inputAccountId !== null) {
            $updates['input_account_id'] = $inputAccountId;
        }
        if ($tax->output_account_id === null && $outputAccountId !== null) {
            $updates['output_account_id'] = $outputAccountId;
        }

        if ($updates !== []) {
            $tax->update($updates);
        }
    }
}
