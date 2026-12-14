<?php

namespace App\Enums;

enum TradeOrderStatus: string
{
    case Submitted = 'submitted';
    case Processing = 'processing';
    case Dispatched = 'dispatched';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::Processing => 'Processing',
            self::Dispatched => 'Dispatched',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Submitted => 'is-pending',
            self::Processing => 'is-primary',
            self::Dispatched => 'is-active',
            self::Cancelled => 'is-inactive',
        };
    }
}
