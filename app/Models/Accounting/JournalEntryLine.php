<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class JournalEntryLine extends Model
{
    protected $fillable = [
        'journal_entry_id',
        'line_number',
        'account_id',
        'tax_id',
        'description',
        'debit',
        'credit',
	'cash_flow_activity',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }


protected static function booted(): void
{
    static::creating(function (JournalEntryLine $line) {
        $line->ensureParentIsDraft();
    });

    static::updating(function (JournalEntryLine $line) {
        $line->ensureParentIsDraft();
    });

    static::deleting(function (JournalEntryLine $line) {
        $line->ensureParentIsDraft();
    });
}

protected function ensureParentIsDraft(): void
{
    if (JournalEntry::$allowControlledEdit) {
        return;
    }

    $status = JournalEntry::whereKey($this->journal_entry_id)
        ->value('status');

    if ($status !== 'draft') {
        throw new RuntimeException(
            'Lines belonging to posted journal entries cannot be modified.'
        );
    }
}

}
