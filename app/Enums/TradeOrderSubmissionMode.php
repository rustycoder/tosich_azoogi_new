<?php

namespace App\Enums;

enum TradeOrderSubmissionMode: string
{
    case PoOrder = 'po_order';
    case SalesEmail = 'sales_email';

    public function label(): string
    {
        return match ($this) {
            self::PoOrder => 'PO Order',
            self::SalesEmail => 'Emailed to Sales',
        };
    }
}
