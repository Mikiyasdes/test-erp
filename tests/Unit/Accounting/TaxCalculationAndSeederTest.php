<?php

namespace Tests\Unit\Accounting;

use App\Models\Accounting\Account;
use App\Models\Accounting\Tax;
use App\Models\User;
use App\Services\Accounting\TaxAccountResolver;
use App\Services\Accounting\TaxCalculationService;
use Database\Seeders\TaxAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TaxCalculationAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_tax_account_seeder_is_idempotent_and_maps_all_default_accounts(): void
    {
        $this->seed(TaxAccountSeeder::class);
        $countAfterFirst = Account::count();

        $this->seed(TaxAccountSeeder::class);
        $this->assertSame($countAfterFirst, Account::count());

        foreach ([
            'Input VAT',
            'Output VAT',
            'WHT Receivable',
            'WHT Payable',
            'Excise Tax Payable',
            'Excise Tax Expense',
        ] as $name) {
            $this->assertDatabaseHas('accounts', [
                'name' => $name,
                'is_group' => false,
                'is_active' => true,
            ]);
        }

        $resolver = app(TaxAccountResolver::class);
        $vat15 = Tax::where('code', 'vat_15')->firstOrFail();
        $wht3 = Tax::where('code', 'wht_3')->firstOrFail();
        $excise = Tax::where('code', 'excise')->firstOrFail();

        $this->assertSame('Input VAT', $resolver->resolveAccountForTax($vat15, 'purchase')->name);
        $this->assertSame('Output VAT', $resolver->resolveAccountForTax($vat15, 'sale')->name);
        $this->assertSame('WHT Payable', $resolver->resolveAccountForTax($wht3, 'purchase')->name);
        $this->assertSame('WHT Receivable', $resolver->resolveAccountForTax($wht3, 'sale')->name);
        $this->assertSame('Excise Tax Expense', $resolver->resolveAccountForTax($excise, 'purchase')->name);
        $this->assertSame('Excise Tax Payable', $resolver->resolveAccountForTax($excise, 'sale')->name);
    }

    public function test_tax_calculation_matches_section_8_multi_currency_multi_tax_example(): void
    {
        $service = app(TaxCalculationService::class);

        $result = $service->calculateLine(
            baseAmount: '1000.00',
            exchangeRate: '155.000000',
            selectedTaxes: [
                ['tax_code' => 'vat_15'],
                ['tax_code' => 'wht_3'],
                ['tax_code' => 'excise', 'manual_amount' => '50.00'],
            ]
        );

        $this->assertSame('1000.00', $result['base_amount']);
        $this->assertSame('150.00', $result['vat_amount']);
        $this->assertSame('50.00', $result['excise_amount']);
        $this->assertSame('30.00', $result['wht_amount']);
        $this->assertSame('1170.00', $result['net_amount']);

        $this->assertSame('155000.00', $result['base_amount_etb']);
        $this->assertSame('23250.00', $result['vat_amount_etb']);
        $this->assertSame('7750.00', $result['excise_amount_etb']);
        $this->assertSame('4650.00', $result['wht_amount_etb']);
        $this->assertSame('181350.00', $result['net_amount_etb']);
    }

    public function test_tax_calculation_supports_vat_0_and_wht_30_and_blocks_duplicates_negative_excise_and_payable_vat(): void
    {
        $service = app(TaxCalculationService::class);

        $res = $service->calculateLine('500.00', '1.000000', [
            ['tax_code' => 'vat_0'],
            ['tax_code' => 'wht_30'],
        ]);
        $this->assertSame('0.00', $res['vat_amount']);
        $this->assertSame('150.00', $res['wht_amount']);
        $this->assertSame('350.00', $res['net_amount']);
        $this->assertCount(2, $res['applied_taxes']);

        // Duplicate rejection
        try {
            $service->calculateLine('100.00', '1', [
                ['tax_code' => 'vat_15'],
                ['tax_code' => 'vat_15'],
            ]);
            $this->fail('Expected ValidationException for duplicate tax.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lines.0.taxes', $e->errors());
        }

        // Negative excise rejection
        try {
            $service->calculateLine('100.00', '1', [
                ['tax_code' => 'excise', 'manual_amount' => '-10'],
            ]);
            $this->fail('Expected ValidationException for negative excise.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lines.0.taxes', $e->errors());
        }

        // Payable settlement blocks Input VAT & Excise, allows WHT
        try {
            $service->calculateLine('100.00', '1', [
                ['tax_code' => 'vat_15'],
            ], 0, false);
            $this->fail('Expected ValidationException for Input VAT on payable settlement.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lines.0.taxes', $e->errors());
        }

        $whtOnPayable = $service->calculateLine('1000.00', '1', [
            ['tax_code' => 'wht_3'],
        ], 0, false);
        $this->assertSame('30.00', $whtOnPayable['wht_amount']);
        $this->assertSame('970.00', $whtOnPayable['net_amount']);
    }

    public function test_administrator_can_update_tax_account_mapping(): void
    {
        $this->seed(TaxAccountSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user);

        $customLiability = Account::create([
            'code' => '2199',
            'name' => 'Custom VAT Account',
            'type' => 'liability',
            'is_group' => false,
            'is_active' => true,
        ]);

        $vat15 = Tax::where('code', 'vat_15')->firstOrFail();

        $this->get(route('taxes.index'))->assertOk();

        $this->patch(route('taxes.update', $vat15), [
            'input_account_id' => $vat15->input_account_id,
            'output_account_id' => $customLiability->id,
            'is_active' => true,
        ])->assertRedirect(route('taxes.index'));

        $this->assertSame($customLiability->id, $vat15->fresh()->output_account_id);
    }

    public function test_administrator_can_change_tax_category_rate_name_and_accounts(): void
    {
        $this->seed(TaxAccountSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user);

        $whtPayable = Account::whereRaw('LOWER(name) = ?', ['wht payable'])->firstOrFail();
        $whtReceivable = Account::whereRaw('LOWER(name) = ?', ['wht receivable'])->firstOrFail();

        $vat15 = Tax::where('code', 'vat_15')->firstOrFail();

        $this->patch(route('taxes.update', $vat15), [
            'name' => 'Custom WHT (10%)',
            'tax_category' => 'wht',
            'rate' => '10',
            'input_account_id' => $whtPayable->id,
            'output_account_id' => $whtReceivable->id,
            'is_active' => true,
        ])->assertRedirect(route('taxes.index'));

        $vat15->refresh();
        $this->assertSame('Custom WHT (10%)', $vat15->name);
        $this->assertSame('wht', $vat15->tax_category);
        $this->assertSame('deduct', $vat15->direction);
        $this->assertSame('10.0000', $vat15->rate);
        $this->assertSame($whtPayable->id, $vat15->input_account_id);
        $this->assertSame($whtReceivable->id, $vat15->output_account_id);
    }

    public function test_administrator_can_create_tax_and_setup_default_tax_accounts(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // One-click setup creates default tax accounts idempotently
        $this->post(route('taxes.setup-defaults'))
            ->assertRedirect(route('taxes.index'));

        $inputVat = Account::whereRaw('LOWER(name) = ?', ['input vat'])->firstOrFail();
        $outputVat = Account::whereRaw('LOWER(name) = ?', ['output vat'])->firstOrFail();

        // Create a brand new percentage tax
        $this->post(route('taxes.store'), [
            'name' => 'VAT (10%)',
            'code' => 'vat_10',
            'tax_category' => 'vat',
            'calculation_type' => 'percentage',
            'rate' => '10',
            'input_account_id' => $inputVat->id,
            'output_account_id' => $outputVat->id,
            'is_active' => true,
        ])->assertRedirect(route('taxes.index'));

        $created = Tax::where('code', 'vat_10')->firstOrFail();
        $this->assertSame('VAT (10%)', $created->name);
        $this->assertSame('vat', $created->tax_category);
        $this->assertSame('add', $created->direction);
        $this->assertSame('10.0000', $created->rate);

        // Duplicate code is rejected
        $this->post(route('taxes.store'), [
            'name' => 'Duplicate VAT',
            'code' => 'vat_10',
            'tax_category' => 'vat',
            'calculation_type' => 'percentage',
            'rate' => '10',
        ])->assertSessionHasErrors('code');

        // Create a manual-amount tax
        $this->post(route('taxes.store'), [
            'name' => 'Municipal Levy',
            'code' => 'municipal_levy',
            'tax_category' => 'wht',
            'calculation_type' => 'manual_amount',
            'is_active' => true,
        ])->assertRedirect(route('taxes.index'));

        $levy = Tax::where('code', 'municipal_levy')->firstOrFail();
        $this->assertSame('deduct', $levy->direction);
        $this->assertNull($levy->rate);
    }
}
