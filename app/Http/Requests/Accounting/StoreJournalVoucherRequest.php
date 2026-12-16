<?php

namespace App\Http\Requests\Accounting;

use App\Http\Requests\Accounting\Concerns\HasCurrencyAndTaxRules;
use App\Support\Accounting\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreJournalVoucherRequest extends FormRequest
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

            'lines.*.cash_flow_activity' => [
                'nullable',
                'in:operating,investing,financing',
            ],

            'reference_number' => [
                'nullable',
                'string',
                'max:50',
            ],

            ...$this->currencyRules(),
            ...$this->lineTaxRules(),

            'narration' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'lines' => [
                'required',
                'array',
                'min:2',
            ],

            'lines.*.account_id' => [
                'required',
                'integer',
                'exists:accounts,id',
            ],

            'lines.*.description' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'lines.*.debit' => [
                'nullable',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],

            'lines.*.credit' => [
                'nullable',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validateCurrencyExchangeRate($validator);
            $lines = $this->input('lines', []);

            if (! is_array($lines)) {
                return;
            }

            foreach ($lines as $index => $line) {
                if (! is_array($line)) {
                    continue;
                }

                $debit = Money::round($line['debit'] ?? 0, 2);
                $credit = Money::round($line['credit'] ?? 0, 2);

                if (Money::comp($debit, '0.00', 2) > 0 && Money::comp($credit, '0.00', 2) > 0) {
                    $validator->errors()->add(
                        "lines.{$index}.debit",
                        'A line cannot contain both a debit and a credit.'
                    );
                }

                if (Money::comp($debit, '0.00', 2) <= 0 && Money::comp($credit, '0.00', 2) <= 0) {
                    $validator->errors()->add(
                        "lines.{$index}.debit",
                        'Each line must have either a debit or a credit amount greater than zero.'
                    );
                }
            }
        });
    }
}
