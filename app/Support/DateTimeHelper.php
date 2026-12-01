<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;

final class DateTimeHelper
{
    public const STORAGE_TIMEZONE = 'UTC';

    public const DEFAULT_DISPLAY_TIMEZONE = 'Asia/Jakarta';

    /**
     * Zona waktu tampilan pengguna (default WIB / Asia/Jakarta).
     */
    public static function displayTimezone(): string
    {
        return (string) config('teammatch.display_timezone', self::DEFAULT_DISPLAY_TIMEZONE);
    }

    /**
     * Parsing input tanggal/waktu dari form (WIB) menjadi CarbonImmutable UTC untuk penyimpanan DB.
     */
    public static function parseInputToUtc(string|DateTimeInterface $value, ?string $sourceTimezone = null): CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->utc();
        }

        $timezone = $sourceTimezone ?? self::displayTimezone();

        return CarbonImmutable::parse($value, $timezone)->utc();
    }

    /**
     * Konversi nilai UTC dari database ke zona waktu tampilan (WIB).
     */
    public static function toDisplay(string|DateTimeInterface $value, ?string $displayTimezone = null): CarbonImmutable
    {
        $timezone = $displayTimezone ?? self::displayTimezone();

        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->setTimezone($timezone);
        }

        return CarbonImmutable::parse($value, self::STORAGE_TIMEZONE)->setTimezone($timezone);
    }

    /**
     * Format tanggal lengkap Indonesia + WIB (mis. "30 Nov 2026, 23:59 WIB").
     */
    public static function formatDateTimeWib(string|DateTimeInterface $value): string
    {
        return self::toDisplay($value)->locale('id')->translatedFormat('d M Y, H:i').' WIB';
    }

    /**
     * Format tanggal ringkas Indonesia (mis. "30 Nov 2026").
     */
    public static function formatDateWib(string|DateTimeInterface $value): string
    {
        return self::toDisplay($value)->locale('id')->translatedFormat('d M Y');
    }

    /**
     * Format jam untuk balon pesan chat (mis. "21:05 WIB").
     */
    public static function formatTimeWib(string|DateTimeInterface $value): string
    {
        return self::toDisplay($value)->format('H:i').' WIB';
    }

    /**
     * Format input HTML <input type="datetime-local"> dalam zona waktu WIB.
     */
    public static function formatForInput(string|DateTimeInterface $value): string
    {
        return self::toDisplay($value)->format('Y-m-d\TH:i');
    }

    /**
     * Cek apakah batas akhir pendaftaran tinggal <= $thresholdDays hari (dan belum lewat).
     */
    public static function isDeadlineUrgent(
        string|DateTimeInterface $deadline,
        int $thresholdDays = 3,
        ?CarbonInterface $now = null,
    ): bool {
        $reference = $now ? CarbonImmutable::instance($now)->utc() : CarbonImmutable::now(self::STORAGE_TIMEZONE);
        $target = self::parseInputToUtc($deadline, self::STORAGE_TIMEZONE);

        if ($target->lessThanOrEqualTo($reference)) {
            return false;
        }

        return $reference->diffInSeconds($target, false) <= ($thresholdDays * 86400);
    }
}
