<?php

namespace App\Models;

use App\Enums\TradeType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'company_name',
    'abn',
    'phone',
    'trade_type',
    'billing_address',
    'has_trade_terms',
    'payment_terms',
    'account_code',
    'approved_by',
    'approved_at',
])]
class TradeProfile extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trade_type' => TradeType::class,
            'has_trade_terms' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
