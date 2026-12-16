<?php

namespace App\Models\Accounting;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JournalEntry extends Model
{
    public static bool $allowControlledEdit = false;

    protected $fillable = [
        'entry_number',
        'entry_date',
        'reference',
        'description',
        'currency_code',
        'exchange_rate',
        'status',
        'total_debit',
        'total_credit',
        'created_by',
        'posted_by',
        'posted_at',
        'reverses_entry_id',
        'reference_number',
	'fiscal_year_id',
	'accounting_period_id',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'posted_at' => 'datetime',
            'exchange_rate' => 'decimal:6',
            'total_debit' => 'decimal:2',
            'total_credit' => 'decimal:2',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class)
            ->orderBy('line_number');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function reversedEntry(): BelongsTo
{
    return $this->belongsTo(
        JournalEntry::class,
        'reverses_entry_id'
    );
}

    public function reversal(): HasOne
    {
        return $this->hasOne(
            JournalEntry::class,
            'reverses_entry_id'
        );
    }

    public function paymentVoucher(): HasOne
    {
        return $this->hasOne(PaymentVoucher::class, 'journal_entry_id');
    }

    public function cashPaymentVoucher(): HasOne
    {
        return $this->hasOne(CashPaymentVoucher::class, 'journal_entry_id');
    }

    public function journalVoucher(): HasOne
    {
        return $this->hasOne(JournalVoucher::class, 'journal_entry_id');
    }

    public function cashReceiptVoucher(): HasOne
    {
        return $this->hasOne(CashReceiptVoucher::class, 'journal_entry_id');
    }

    public function cashSalesInvoice(): HasOne
    {
        return $this->hasOne(CashSalesInvoice::class, 'journal_entry_id');
    }

    public function pettyCashPaymentVoucher(): HasOne
    {
        return $this->hasOne(PettyCashPaymentVoucher::class, 'journal_entry_id');
    }

    /**
     * Filter Journal Entries linked to vouchers (or lines) carrying the given tax ID.
     */
    public function scopeFilterByTax(Builder $query, int $taxId): Builder
    {
        return $query->where(function (Builder $q) use ($taxId) {
            $q->whereHas('lines', fn (Builder $l) => $l->where('tax_id', $taxId))
                ->orWhereHas('paymentVoucher.lines.taxes', fn (Builder $t) => $t->where('tax_id', $taxId))
                ->orWhereHas('cashPaymentVoucher.lines.taxes', fn (Builder $t) => $t->where('tax_id', $taxId))
                ->orWhereHas('journalVoucher.lines.taxes', fn (Builder $t) => $t->where('tax_id', $taxId))
                ->orWhereHas('cashReceiptVoucher.lines.taxes', fn (Builder $t) => $t->where('tax_id', $taxId))
                ->orWhereHas('cashSalesInvoice.lines.taxes', fn (Builder $t) => $t->where('tax_id', $taxId))
                ->orWhereHas('pettyCashPaymentVoucher.lines.taxes', fn (Builder $t) => $t->where('tax_id', $taxId));
        });
    }

    /**
     * Resolve the linked source voucher model (if any).
     */
    public function resolveSourceVoucher(): ?Model
    {
        return $this->paymentVoucher
            ?? $this->cashPaymentVoucher
            ?? $this->cashReceiptVoucher
            ?? $this->cashSalesInvoice
            ?? $this->pettyCashPaymentVoucher
            ?? $this->journalVoucher;
    }

public function fiscalYear(): BelongsTo
{
    return $this->belongsTo(FiscalYear::class);
}

public function accountingPeriod(): BelongsTo
{
    return $this->belongsTo(AccountingPeriod::class);
}

protected static function booted(): void
{
    static::updating(function (JournalEntry $entry) {
        if (! static::$allowControlledEdit && $entry->getOriginal('status') === 'posted') {
            throw new \RuntimeException(
                'Posted journal entries cannot be modified.'
            );
        }
    });

    static::deleting(function (JournalEntry $entry) {
        if ($entry->status === 'posted') {
            throw new \RuntimeException(
                'Posted journal entries cannot be deleted.'
            );
        }
    });
}



}
