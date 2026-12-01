<?php

namespace Tests\Unit\Support;

use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class DateTimeHelperTest extends TestCase
{
    public function test_parse_input_wib_converts_to_utc_correctly(): void
    {
        $utc = DateTimeHelper::parseInputToUtc('2026-12-15T23:59');

        $this->assertSame('UTC', $utc->timezoneName);
        $this->assertSame('2026-12-15 16:59:00', $utc->format('Y-m-d H:i:s'));
    }

    public function test_to_display_converts_utc_to_wib_formats(): void
    {
        $utc = CarbonImmutable::parse('2026-11-30 14:05:00', 'UTC');

        $this->assertSame('21:05 WIB', DateTimeHelper::formatTimeWib($utc));
        $this->assertSame('30 Nov 2026, 21:05 WIB', DateTimeHelper::formatDateTimeWib($utc));
        $this->assertSame('2026-11-30T21:05', DateTimeHelper::formatForInput($utc));
    }

    public function test_is_deadline_urgent_flags_within_three_days(): void
    {
        $now = CarbonImmutable::parse('2026-11-30 12:00:00', 'UTC');

        $this->assertTrue(DateTimeHelper::isDeadlineUrgent($now->addDays(2), 3, $now));
        $this->assertTrue(DateTimeHelper::isDeadlineUrgent($now->addDays(3), 3, $now));
        $this->assertFalse(DateTimeHelper::isDeadlineUrgent($now->addDays(4), 3, $now));
        $this->assertFalse(DateTimeHelper::isDeadlineUrgent($now->subHour(), 3, $now));
    }
}
