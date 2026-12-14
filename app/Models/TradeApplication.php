<?php

namespace App\Models;

use App\Enums\TradeApplicationSource;
use App\Enums\TradeApplicationStatus;
use App\Enums\TradeType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'trade_invitation_id',
    'source',
    'name',
    'email',
    'phone',
    'company_name',
    'abn',
    'trade_type',
    'billing_address',
    'notes',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_notes',
    'user_id',
    'setup_token_hash',
    'setup_token_expires_at',
    'password_set_at',
])]
class TradeApplication extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => TradeApplicationSource::class,
            'trade_type' => TradeType::class,
            'status' => TradeApplicationStatus::class,
            'reviewed_at' => 'datetime',
            'setup_token_expires_at' => 'datetime',
            'password_set_at' => 'datetime',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(TradeInvitation::class, 'trade_invitation_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPending(): bool
    {
        return $this->status === TradeApplicationStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === TradeApplicationStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->status === TradeApplicationStatus::Rejected;
    }

    public function hasValidSetupToken(): bool
    {
        return $this->isApproved()
            && $this->setup_token_hash !== null
            && $this->password_set_at === null
            && $this->setup_token_expires_at?->isFuture();
    }
}
