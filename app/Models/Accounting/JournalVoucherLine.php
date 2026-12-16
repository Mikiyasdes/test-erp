<?php

namespace App\Models\Accounting;

use App\Models\Accounting\Concerns\HasVoucherTaxes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalVoucherLine extends Model
{
    use HasVoucherTaxes;

    protected $fillable = [
    'journal_voucher_id',
    'line_number',
    'account_id',
    'description',
    'debit_currency',
    'credit_currency',
    'debit',
    'credit',
    'cash_flow_activity',
    ];

    protected function casts(): array
    {
        return [
            'debit_currency' => 'decimal:2',
            'credit_currency' => 'decimal:2',
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    public function journalVoucher(): BelongsTo
    {
        return $this->belongsTo(JournalVoucher::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
