<?php

namespace Tests\Unit;

use App\Support\DateRange;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class DateRangeTest extends TestCase
{
    public function test_last_days_respects_the_reporting_lag(): void
    {
        CarbonImmutable::setTestNow('2026-06-12');

        $range = DateRange::lastDays(7, lagDays: 3);

        $this->assertSame('2026-06-09', $range->to->toDateString());   // today - 3
        $this->assertSame('2026-06-03', $range->from->toDateString()); // 7 days inclusive
        $this->assertSame(7, $range->days());

        CarbonImmutable::setTestNow();
    }

    public function test_previous_window_is_equal_length_and_immediately_before(): void
    {
        $range = DateRange::make('2026-01-08', '2026-01-14'); // 7 days
        $previous = $range->previous();

        $this->assertSame('2026-01-01', $previous->from->toDateString());
        $this->assertSame('2026-01-07', $previous->to->toDateString());
        $this->assertSame($range->days(), $previous->days());
    }
}
