<?php

namespace App\Http\Requests\Accounting;

use App\Http\Requests\Accounting\Concerns\HasCurrencyAndTaxRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCashSalesInvoiceRequest extends FormRequest
{
    use HasCurrencyAndTaxRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'invoice_date' => [
                'required',
                'date',
            ],

            'customer_name' => [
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
                Rule::exists('accounts', 'id')->where(
                    fn ($query) => $query
                        ->where('type', 'asset')
                        ->where('is_group', false)
                        ->where('is_active', true)
                ),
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
                Rule::exists('accounts', 'id')->where(
                    fn ($query) => $query
                        ->where('is_group', false)
                        ->where('is_active', true)
                        ->where('type', 'revenue')
                ),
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
            $receivingAccountId = $this->input('receiving_account_id');
            $lines = $this->input('lines', []);

            foreach ($lines as $index => $line) {
                if (
                    isset($line['account_id']) &&
                    (string) $line['account_id'] === (string) $receivingAccountId
                ) {
                    $validator->errors()->add(
                        "lines.{$index}.account_id",
                        'The receiving account cannot also be used as a sales revenue account.'
                    );
                }
            }
        });
    }
}