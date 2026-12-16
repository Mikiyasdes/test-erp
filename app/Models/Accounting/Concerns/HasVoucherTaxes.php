<?php

namespace App\Models\Accounting\Concerns;

use App\Models\Accounting\VoucherLineTax;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasVoucherTaxes
{
    public function taxes(): MorphMany
    {
        return $this->morphMany(VoucherLineTax::class, 'taxable')
            ->orderBy('id');
    }
}
