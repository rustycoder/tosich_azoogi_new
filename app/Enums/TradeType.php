<?php

namespace App\Enums;

enum TradeType: string
{
    case ElectricianBuilder = 'electrician_builder';
    case ArchitectDesigner = 'architect_designer';
    case Wholesaler = 'wholesaler';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::ElectricianBuilder => 'Electrician / Builder',
            self::ArchitectDesigner => 'Architect / Designer',
            self::Wholesaler => 'Wholesaler',
            self::Other => 'Other Trade',
        };
    }
}
