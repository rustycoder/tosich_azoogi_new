<?php

namespace App\Models;

use App\Enums\TradeOrderStatus;
use App\Enums\TradeOrderSubmissionMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_number',
    'user_id',
    'company_name',
    'contact_name',
    'email',
    'phone',
    'billing_address',
    'delivery_address',
    'po_number',
    'po_document_path',
    'po_document_name',
    'submission_mode',
    'status',
    'subtotal',
    'currency',
    'notes',
    'reviewed_by',
    'reviewed_at',
])]
class TradeOrder extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submission_mode' => TradeOrderSubmissionMode::class,
            'status' => TradeOrderStatus::class,
            'subtotal' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TradeOrderItem::class);
    }

    public function hasPoDocument(): bool
    {
        return filled($this->po_document_path);
    }
}
