<?php

namespace App\Services;

use DateTimeInterface;

class UsageRights
{
    public static function isExpired(?DateTimeInterface $expiresAt, DateTimeInterface $moment): bool
    {
        return $expiresAt !== null && $expiresAt <= $moment;
    }
}
