<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class VoucherLineTax extends Model
{
    protected $fillable = [
        'taxable_type',
        'taxable_id',
        'tax_id',
        'tax_code',
        'tax_name',
        'tax_category',
        'calculation_type',
        'direction',
        'rate',
        'base_amount',
        'tax_amount',
        'base_amount_etb',
        'tax_amount_etb',
        'posted_account_id',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:4',
            'base_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'base_amount_etb' => 'decimal:2',
            'tax_amount_etb' => 'decimal:2',
        ];
    }

    public function taxable(): MorphTo
    {
        return $this->morphTo();
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }

    public function postedAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'posted_account_id');
    }
}
