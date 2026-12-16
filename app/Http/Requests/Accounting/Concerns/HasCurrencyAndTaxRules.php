<?php

namespace App\Http\Requests\Accounting\Concerns;

use App\Enums\Currency as CurrencyEnum;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait HasCurrencyAndTaxRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function currencyRules(): array
    {
        return [
            'currency_code' => [
                'sometimes',
                'required',
                'string',
                'size:3',
                Rule::enum(CurrencyEnum::class),
                Rule::exists('currencies', 'code')->where('is_active', true),
            ],
            'exchange_rate' => [
                'nullable',
                'numeric',
                'gt:0',
                'decimal:0,6',
            ],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function lineTaxRules(): array
    {
        return [
            'lines.*.taxes' => [
                'sometimes',
                'nullable',
                'array',
            ],
            'lines.*.taxes.*.tax_code' => [
                'required',
                'string',
                Rule::exists('taxes', 'code')->where('is_active', true),
            ],
            'lines.*.taxes.*.manual_amount' => [
                'nullable',
                'numeric',
                'gte:0',
                'decimal:0,2',
            ],
        ];
    }

    protected function validateCurrencyExchangeRate(Validator $validator): void
    {
        $code = strtoupper((string) ($this->input('currency_code') ?: CurrencyEnum::ETB->value));
        $currency = CurrencyEnum::tryFromNormalized($code);

        if (! $currency || $currency->isBase()) {
            return;
        }

        $rate = $this->input('exchange_rate');
        if ($rate === null || $rate === '' || ! is_numeric($rate) || (float) $rate <= 0) {
            $validator->errors()->add(
                'exchange_rate',
                "A positive exchange rate is required when currency is {$code}."
            );
        }
    }
}
