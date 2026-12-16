<?php

namespace Tests\Feature\Accounting;

use App\Models\Accounting\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AccountImportTest extends TestCase
{
    use RefreshDatabase;

    private function csvFile(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'accounts.csv',
            $content
        );
    }

    public function test_extended_csv_imports_accounts_with_cash_flow_classifications(): void
    {
        $user = User::factory()->create();

        $csv = implode("\n", [
            'code,name,type,parent_code,is_group,is_active,description,is_cash_equivalent,cash_flow_category,cash_flow_adjustment',
            '1000,Assets,asset,,TRUE,TRUE,Assets,FALSE,,',
            '1100,Current Assets,asset,1000,TRUE,TRUE,Current assets,FALSE,,',
            '1110,Cash on Hand,asset,1100,FALSE,TRUE,Physical cash,TRUE,,',
            '1130,Accounts Receivable,asset,1100,FALSE,TRUE,Receivables,FALSE,operating,',
            '2000,Liabilities,liability,,TRUE,TRUE,Liabilities,FALSE,,',
            '2100,Accounts Payable,liability,2000,FALSE,TRUE,Payables,FALSE,operating,',
            '1500,Equipment,asset,1000,FALSE,TRUE,Fixed assets,FALSE,investing,',
            '2500,Bank Loan,liability,2000,FALSE,TRUE,Long-term loan,FALSE,financing,',
            '3000,Share Capital,equity,,FALSE,TRUE,Owner capital,FALSE,financing,',
            '5100,Depreciation Expense,expense,,FALSE,TRUE,Depreciation,FALSE,,add_back',
        ]);

        $this->actingAs($user)
            ->post(route('accounts.import'), [
                'file' => $this->csvFile($csv),
            ])
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('accounts', [
            'code' => '1110',
            'is_cash_equivalent' => true,
        ]);

        $this->assertDatabaseHas('accounts', [
            'code' => '1130',
            'cash_flow_category' => 'operating',
        ]);

        $this->assertDatabaseHas('accounts', [
            'code' => '1500',
            'cash_flow_category' => 'investing',
        ]);

        $this->assertDatabaseHas('accounts', [
            'code' => '2500',
            'cash_flow_category' => 'financing',
        ]);

        $this->assertDatabaseHas('accounts', [
            'code' => '5100',
            'cash_flow_adjustment' => 'add_back',
        ]);
    }

    public function test_legacy_seven_column_csv_remains_supported(): void
    {
        $user = User::factory()->create();

        $csv = implode("\n", [
            'code,name,type,parent_code,is_group,is_active,description',
            '1000,Assets,asset,,TRUE,TRUE,Assets',
            '1110,Cash on Hand,asset,1000,FALSE,TRUE,Physical cash',
        ]);

        $this->actingAs($user)
            ->post(route('accounts.import'), [
                'file' => $this->csvFile($csv),
            ])
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('accounts', [
            'code' => '1110',
            'is_cash_equivalent' => false,
            'cash_flow_category' => null,
            'cash_flow_adjustment' => null,
        ]);
    }

    public function test_group_accounts_cannot_be_cash_equivalents(): void
    {
        $user = User::factory()->create();

        $csv = implode("\n", [
            'code,name,type,parent_code,is_group,is_active,description,is_cash_equivalent,cash_flow_category,cash_flow_adjustment',
            '1000,Assets,asset,,TRUE,TRUE,Assets,TRUE,,',
        ]);

        $this->actingAs($user)
            ->from(route('accounts.index'))
            ->post(route('accounts.import'), [
                'file' => $this->csvFile($csv),
            ])
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('accounts', [
            'code' => '1000',
        ]);
    }

    public function test_cash_flow_adjustment_is_rejected_for_asset_accounts(): void
    {
        $user = User::factory()->create();

        $csv = implode("\n", [
            'code,name,type,parent_code,is_group,is_active,description,is_cash_equivalent,cash_flow_category,cash_flow_adjustment',
            '1110,Cash on Hand,asset,,FALSE,TRUE,Cash,FALSE,,add_back',
        ]);

        $this->actingAs($user)
            ->from(route('accounts.index'))
            ->post(route('accounts.import'), [
                'file' => $this->csvFile($csv),
            ])
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('accounts', [
            'code' => '1110',
        ]);
    }

    public function test_cash_equivalent_must_be_an_active_asset_ledger_account(): void
    {
        $user = User::factory()->create();

        $csv = implode("\n", [
            'code,name,type,parent_code,is_group,is_active,description,is_cash_equivalent,cash_flow_category,cash_flow_adjustment',
            '1110,Cash on Hand,liability,,FALSE,TRUE,Cash,FALSE,,',
            '1120,Inactive Bank,asset,,FALSE,FALSE,Bank,TRUE,,',
        ]);

        $this->actingAs($user)
            ->from(route('accounts.index'))
            ->post(route('accounts.import'), [
                'file' => $this->csvFile($csv),
            ])
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('accounts', [
            'code' => '1110',
        ]);

        $this->assertDatabaseMissing('accounts', [
            'code' => '1120',
        ]);
    }

    public function test_import_rejects_invalid_cash_flow_category(): void
    {
        $user = User::factory()->create();

        $csv = implode("\n", [
            'code,name,type,parent_code,is_group,is_active,description,is_cash_equivalent,cash_flow_category,cash_flow_adjustment',
            '1130,Accounts Receivable,asset,,FALSE,TRUE,Receivables,FALSE,unknown,',
        ]);

        $this->actingAs($user)
            ->from(route('accounts.index'))
            ->post(route('accounts.import'), [
                'file' => $this->csvFile($csv),
            ])
            ->assertRedirect(route('accounts.index'))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('accounts', [
            'code' => '1130',
        ]);
    }

    public function test_import_template_downloads_extended_csv_headers(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('accounts.import-template'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
