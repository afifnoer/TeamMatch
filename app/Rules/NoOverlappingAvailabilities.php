<?php

namespace App\Rules;

use App\Enums\DayOfWeek;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class NoOverlappingAvailabilities implements ValidationRule
{
    /**
     * Memastikan tidak ada dua slot jadwal yang saling tumpang tindih pada hari yang sama.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value) || count($value) < 2) {
            return;
        }

        $groupedByDay = [];

        foreach ($value as $slot) {
            if (! is_array($slot)) {
                continue;
            }

            $day = (string) ($slot['day'] ?? '');
            $start = (string) ($slot['start_time'] ?? '');
            $end = (string) ($slot['end_time'] ?? '');

            if (
                $day === ''
                || ! preg_match('/^\d{2}:\d{2}$/', $start)
                || ! preg_match('/^\d{2}:\d{2}$/', $end)
                || $end <= $start
            ) {
                continue;
            }

            $groupedByDay[$day][] = [
                'start' => $start,
                'end' => $end,
            ];
        }

        foreach ($groupedByDay as $dayValue => $slots) {
            if (count($slots) < 2) {
                continue;
            }

            usort(
                $slots,
                static fn (array $a, array $b): int => [$a['start'], $a['end']] <=> [$b['start'], $b['end']]
            );

            for ($i = 1, $count = count($slots); $i < $count; $i++) {
                $previous = $slots[$i - 1];
                $current = $slots[$i];

                if ($current['start'] < $previous['end']) {
                    $dayEnum = DayOfWeek::tryFrom($dayValue);
                    $dayLabel = $dayEnum ? $dayEnum->label() : $dayValue;

                    $fail("Terdapat jadwal tumpang tindih pada hari {$dayLabel} ({$previous['start']}–{$previous['end']} dan {$current['start']}–{$current['end']}).");

                    return;
                }
            }
        }
    }
}
