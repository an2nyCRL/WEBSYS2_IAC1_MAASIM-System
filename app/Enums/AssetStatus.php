<?php

namespace App\Enums;

enum AssetStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Pending => 'Awaiting approval',
            self::Approved => 'Approved',
            self::Rejected => 'Changes requested',
        };
    }
}
