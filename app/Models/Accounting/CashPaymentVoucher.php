<?php

namespace App\Models\Accounting;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashPaymentVoucher extends Model
{
    protected $fillable = [
        'voucher_number',
        'voucher_date',
        'payee_name',
        'reference_number',
        'cash_account_id',
        'payment_method',
        'payment_type',
        'narration',
        'currency_code',
        'exchange_rate',
        'subtotal_amount',
        'vat_amount',
        'excise_amount',
        'wht_amount',
        'total_amount',
        'subtotal_etb',
        'vat_etb',
        'excise_etb',
        'wht_etb',
        'total_etb',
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
            'subtotal_amount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'excise_amount' => 'decimal:2',
            'wht_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'subtotal_etb' => 'decimal:2',
            'vat_etb' => 'decimal:2',
            'excise_etb' => 'decimal:2',
            'wht_etb' => 'decimal:2',
            'total_etb' => 'decimal:2',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(CashPaymentVoucherLine::class)
            ->orderBy('line_number');
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'cash_account_id');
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