<?php

namespace Tests\Unit\Accounting;

use App\Enums\Currency as CurrencyEnum;
use App\Services\Accounting\CurrencyService;
use App\Support\Accounting\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MoneyAndCurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_money_decimal_operations_avoid_floating_point_drift(): void
    {
        $this->assertSame('0.30', Money::add('0.10', '0.20'));
        $this->assertSame('150.00', Money::percentageOf('1000.00', '15'));
        $this->assertSame('30.00', Money::percentageOf('1000.00', '3'));
        $this->assertSame('181350.00', Money::convertToBase('1170.00', '155.00'));
        $this->assertSame('15.50', Money::round('15.495', 2));
    }

    public function test_currency_service_resolves_base_and_foreign_currencies(): void
    {
        $service = app(CurrencyService::class);

        $this->assertEquals(
            ['ETB', 'USD', 'EUR', 'GBP'],
            $service->getActiveCurrencies()->pluck('code')->all()
        );

        $etb = $service->resolveCurrencyAndRate('ETB', 999);
        $this->assertSame(CurrencyEnum::ETB, $etb['currency']);
        $this->assertSame('ETB', $etb['currency_code']);
        $this->assertSame('1.000000', $etb['exchange_rate']);

        $usd = $service->resolveCurrencyAndRate('usd', '155');
        $this->assertSame(CurrencyEnum::USD, $usd['currency']);
        $this->assertSame('USD', $usd['currency_code']);
        $this->assertSame('155.000000', $usd['exchange_rate']);
    }

    public function test_currency_enum_exposes_supported_cases_and_helpers(): void
    {
        $this->assertSame(['ETB', 'USD', 'EUR', 'GBP'], CurrencyEnum::codes());
        $this->assertTrue(CurrencyEnum::ETB->isBase());
        $this->assertFalse(CurrencyEnum::USD->isBase());
        $this->assertSame('$', CurrencyEnum::USD->symbol());
        $this->assertSame('Ethiopian Birr', CurrencyEnum::ETB->label());
        $this->assertSame(CurrencyEnum::EUR, CurrencyEnum::tryFromNormalized(' eur '));
        $this->assertNull(CurrencyEnum::tryFromNormalized('XYZ'));
    }

    public function test_currency_service_rejects_invalid_currency_or_non_positive_rate(): void
    {
        $service = app(CurrencyService::class);

        try {
            $service->resolveCurrencyAndRate('USD', 0);
            $this->fail('Expected ValidationException for zero exchange rate.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('exchange_rate', $e->errors());
        }

        try {
            $service->resolveCurrencyAndRate('USD', -5);
            $this->fail('Expected ValidationException for negative exchange rate.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('exchange_rate', $e->errors());
        }

        try {
            $service->resolveCurrencyAndRate('XYZ', 100);
            $this->fail('Expected ValidationException for unsupported currency.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('currency_code', $e->errors());
        }
    }
}
