<?php

namespace App\Models\Accounting;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = [
    'code',
    'name',
    'type',
    'description',
    'parent_id',
    'is_group',
    'is_active',
    'is_cash_equivalent',
    'cash_flow_category',
    'cash_flow_adjustment',
    ];

    protected $attributes = [
    'is_group' => true,
    'is_active' => true,
    'is_cash_equivalent' => false,
];

    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'is_active' => 'boolean',
            'is_cash_equivalent' => 'boolean',
        ];
    }

    /**
     * Get the parent account.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(
            Account::class,
            'parent_id'
        );
    }

    /**
     * Get the child accounts.
     */
    public function children(): HasMany
    {
        return $this->hasMany(
            Account::class,
            'parent_id'
        )->orderBy('code');
    }
}