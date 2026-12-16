<?php

namespace App\Http\Requests\Accounting;

use App\Http\Requests\Accounting\Concerns\HasCurrencyAndTaxRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCashPaymentVoucherRequest extends FormRequest
{
    use HasCurrencyAndTaxRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'voucher_date' => ['required', 'date'],

            'payee_name' => [
                'required',
                'string',
                'max:150',
            ],

            'reference_number' => [
                'nullable',
                'string',
                'max:50',
            ],

            'cash_account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(function ($query) {
                    $query->where('is_active', true)
                        ->where('is_group', false)
                        ->where('type', 'asset');
                }),
            ],

            'payment_method' => [
                'required',
                Rule::in(['cash', 'other']),
            ],

            'payment_type' => [
                'sometimes',
                Rule::in(['direct_expense', 'payable_settlement']),
            ],

            ...$this->currencyRules(),

            'narration' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'lines' => [
                'required',
                'array',
                'min:1',
            ],

            'lines.*.account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(function ($query) {
                    $query->where('is_active', true)
                        ->where('is_group', false);
                }),
            ],

            'lines.*.description' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'lines.*.amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
            ],

            ...$this->lineTaxRules(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateCurrencyExchangeRate($validator);
            $cashAccountId = $this->input('cash_account_id');
            $lines = $this->input('lines', []);

            foreach ($lines as $index => $line) {
                if (
                    isset($line['account_id']) &&
                    (int) $line['account_id'] === (int) $cashAccountId
                ) {
                    $validator->errors()->add(
                        "lines.{$index}.account_id",
                        'The cash account cannot also be used as a payment allocation account.'
                    );
                }
            }
        });
    }
}