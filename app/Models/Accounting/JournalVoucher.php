<?php

namespace App\Models\Accounting;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalVoucher extends Model
{
    protected $fillable = [
        'voucher_number',
        'voucher_date',
        'reference_number',
        'narration',
        'currency_code',
        'exchange_rate',
        'total_debit_currency',
        'total_credit_currency',
        'total_debit_etb',
        'total_credit_etb',
        'status',
        'journal_entry_id',
        'created_by',
        'posted_by',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'voucher_date' => 'date',
            'posted_at' => 'datetime',
            'exchange_rate' => 'decimal:6',
            'total_debit_currency' => 'decimal:2',
            'total_credit_currency' => 'decimal:2',
            'total_debit_etb' => 'decimal:2',
            'total_credit_etb' => 'decimal:2',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalVoucherLine::class)
            ->orderBy('line_number');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}
