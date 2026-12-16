<?php

namespace App\Models\Accounting;

use App\Models\Accounting\Concerns\HasVoucherTaxes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PettyCashPaymentVoucherLine extends Model
{
    use HasVoucherTaxes;

    protected $fillable = [
        'petty_cash_payment_voucher_id',
        'line_number',
        'account_id',
        'description',
        'amount',
        'vat_amount',
        'excise_amount',
        'wht_amount',
        'net_amount',
        'base_amount_etb',
        'vat_amount_etb',
        'excise_amount_etb',
        'wht_amount_etb',
        'net_amount_etb',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'excise_amount' => 'decimal:2',
            'wht_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'base_amount_etb' => 'decimal:2',
            'vat_amount_etb' => 'decimal:2',
            'excise_amount_etb' => 'decimal:2',
            'wht_amount_etb' => 'decimal:2',
            'net_amount_etb' => 'decimal:2',
        ];
    }

    public function pettyCashPaymentVoucher(): BelongsTo
    {
        return $this->belongsTo(PettyCashPaymentVoucher::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}