<?php

namespace App\Http\Requests\Accounting;

use App\Http\Requests\Accounting\Concerns\HasCurrencyAndTaxRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCashReceiptVoucherRequest extends FormRequest
{
    use HasCurrencyAndTaxRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'voucher_date' => [
                'required',
                'date',
            ],

            'received_from' => [
                'required',
                'string',
                'max:150',
            ],

            'reference_number' => [
                'nullable',
                'string',
                'max:50',
            ],

            'receiving_account_id' => [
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
                Rule::in(['cash', 'bank_transfer', 'cheque', 'other']),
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
            $lines = $this->input('lines', []);
            $receivingAccountId = $this->input('receiving_account_id');

            if (!is_array($lines)) {
                return;
            }

            foreach ($lines as $index => $line) {
                if (
                    isset($line['account_id']) &&
                    (string) $line['account_id'] === (string) $receivingAccountId
                ) {
                    $validator->errors()->add(
                        "lines.{$index}.account_id",
                        'The receiving cash or bank account cannot also be an allocation account.'
                    );
                }
            }
        });
    }
}
