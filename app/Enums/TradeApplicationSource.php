<?php

namespace App\Enums;

enum TradeApplicationSource: string
{
    case Invite = 'invite';
    case SelfSignup = 'self_signup';

    public function label(): string
    {
        return match ($this) {
            self::Invite => 'Invited',
            self::SelfSignup => 'Self-Signup',
        };
    }
}
