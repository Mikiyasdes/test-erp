<?php

namespace App\Services\Accounting;

use App\Enums\Currency as CurrencyEnum;
use App\Models\Accounting\Currency;
use App\Support\Accounting\Money;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CurrencyService
{
    /**
     * Return active currencies ordered for selectors, synced with the Currency Enum.
     *
     * @return Collection<int, array<string, mixed>|Currency>
     */
    public function getActiveCurrencies(): Collection
    {
        $dbCurrencies = Currency::query()
            ->whereIn('code', CurrencyEnum::codes())
            ->active()
            ->ordered()
            ->get(['id', 'code', 'name', 'symbol', 'decimal_places', 'is_base']);

        if ($dbCurrencies->isNotEmpty()) {
            return $dbCurrencies;
        }

        return collect(CurrencyEnum::options());
    }

    /**
     * Resolve and validate transaction currency and exchange rate (1 CCY = X ETB).
     *
     * @return array{currency: CurrencyEnum, currency_code: string, exchange_rate: string}
     */
    public function resolveCurrencyAndRate(?string $currencyCode, string|int|float|null $exchangeRate): array
    {
        $rawCode = strtoupper(trim($currencyCode ?: CurrencyEnum::ETB->value));
        $currencyEnum = CurrencyEnum::tryFromNormalized($rawCode);

        if (! $currencyEnum) {
            throw ValidationException::withMessages([
                'currency_code' => "Unsupported or inactive currency [{$rawCode}].",
            ]);
        }

        $dbCurrency = Currency::query()
            ->where('code', $currencyEnum->value)
            ->first();

        if ($dbCurrency && ! $dbCurrency->is_active) {
            throw ValidationException::withMessages([
                'currency_code' => "Unsupported or inactive currency [{$currencyEnum->value}].",
            ]);
        }

        if ($currencyEnum->isBase()) {
            return [
                'currency' => $currencyEnum,
                'currency_code' => $currencyEnum->value,
                'exchange_rate' => '1.000000',
            ];
        }

        if ($exchangeRate === null || $exchangeRate === '') {
            throw ValidationException::withMessages([
                'exchange_rate' => "Exchange rate is required for {$currencyEnum->value}.",
            ]);
        }

        $normalizedRate = Money::normalize($exchangeRate, 6);

        if (bccomp($normalizedRate, '0.000000', 6) <= 0) {
            throw ValidationException::withMessages([
                'exchange_rate' => "Exchange rate for {$currencyEnum->value} must be greater than zero.",
            ]);
        }

        return [
            'currency' => $currencyEnum,
            'currency_code' => $currencyEnum->value,
            'exchange_rate' => $normalizedRate,
        ];
    }
}
