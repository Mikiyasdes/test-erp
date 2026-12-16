<?php

namespace App\Http\Requests\Accounting;

use App\Support\Accounting\Money;
use Illuminate\Foundation\Http\FormRequest;

class UpdateJournalEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'entry_date' => [
                'required',
                'date',
            ],

            'reference' => [
                'nullable',
                'string',
                'max:100',
            ],

            'reference_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'description' => [
                'nullable',
                'string',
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

            'lines.*.tax_id' => [
                'nullable',
                'integer',
                'exists:taxes,id',
            ],

            'lines.*.description' => [
                'nullable',
                'string',
            ],
            'lines.*.cash_flow_activity' => [
    'nullable',
    'in:operating,investing,financing',
],

            'lines.*.debit' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'lines.*.credit' => [
                'nullable',
                'numeric',
                'min:0',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $lines = $this->input('lines', []);

            $totalDebit = '0.00';
            $totalCredit = '0.00';

            foreach ($lines as $index => $line) {
                $debit = Money::round($line['debit'] ?? 0, 2);
                $credit = Money::round($line['credit'] ?? 0, 2);

                if (Money::comp($debit, '0.00', 2) > 0 && Money::comp($credit, '0.00', 2) > 0) {
                    $validator->errors()->add(
                        "lines.$index",
                        'A journal line cannot have both debit and credit amounts.'
                    );
                }

                if (Money::comp($debit, '0.00', 2) <= 0 && Money::comp($credit, '0.00', 2) <= 0) {
                    $validator->errors()->add(
                        "lines.$index",
                        'Each line must have either a debit or credit amount greater than zero.'
                    );
                }

                $totalDebit = Money::add($totalDebit, $debit, 2);
                $totalCredit = Money::add($totalCredit, $credit, 2);
            }

            if (Money::comp($totalDebit, $totalCredit, 2) !== 0) {
                $validator->errors()->add(
                    'lines',
                    'Total debit must equal total credit.'
                );
            }
        });
    }
}
