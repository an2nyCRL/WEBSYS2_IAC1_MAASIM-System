<?php

namespace Tests\Unit;

use App\Services\UsageRights;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UsageRightsTest extends TestCase
{
    #[DataProvider('expiryCases')]
    public function test_expiry_is_evaluated_at_the_exact_instant(?string $expiresAt, string $moment, bool $expected): void
    {
        $expiry = $expiresAt === null ? null : new DateTimeImmutable($expiresAt);

        $this->assertSame($expected, UsageRights::isExpired($expiry, new DateTimeImmutable($moment)));
    }

    public static function expiryCases(): array
    {
        return [
            'no expiry remains valid' => [null, '2026-11-10T12:00:00+00:00', false],
            'future expiry remains valid' => ['2026-11-10T12:00:01+00:00', '2026-11-10T12:00:00+00:00', false],
            'exact boundary is expired' => ['2026-11-10T12:00:00+00:00', '2026-11-10T12:00:00+00:00', true],
            'past expiry is expired' => ['2026-11-10T11:59:59+00:00', '2026-11-10T12:00:00+00:00', true],
            'time zones represent the same instant' => ['2026-11-10T20:00:00+08:00', '2026-11-10T12:00:00+00:00', true],
        ];
    }
}
