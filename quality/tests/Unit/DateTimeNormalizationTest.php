<?php
use PHPUnit\Framework\TestCase;

final class DateTimeNormalizationTest extends TestCase
{
    public function testRequestDateTimeIsConvertedFromUserTimezoneToUtc(): void
    {
        $timezone = new DateTimeZone('Asia/Jakarta');

        self::assertSame(
            '2026-12-04 03:00:00',
            normalizeApiRequestDateTimes('2026-12-04 10:00:00', $timezone)
        );
    }

    public function testRequestDateTimeWithExplicitOffsetIsConvertedToUtc(): void
    {
        self::assertSame(
            '2026-12-04 03:00:00',
            normalizeApiRequestDateTimes('2026-12-04T10:00:00+07:00', new DateTimeZone('UTC'))
        );
    }

    public function testDateOnlyValueIsNotShifted(): void
    {
        self::assertSame(
            '2026-12-04',
            normalizeApiRequestDateTimes('2026-12-04', new DateTimeZone('Asia/Jakarta'))
        );
    }

    public function testResponseDateTimeUsesUserTimezoneAndRequiredFormat(): void
    {
        $GLOBALS['API_USER_TIMEZONE'] = new DateTimeZone('Asia/Jakarta');

        self::assertSame(
            '2026-12-04 10:00:00 WIB',
            formatApiResponseDateTimes('2026-12-04 03:00:00')
        );
    }
}
