<?php

namespace App\Http\Requests\Competition;

use App\Enums\CompetitionStatus;
use App\Models\Competition;
use App\Support\DateTimeHelper;
use Closure;
use Throwable;

class UpdateCompetitionRequest extends StoreCompetitionRequest
{
    /**
     * Izinkan Admin memperbarui metadata kompetisi CLOSED tanpa wajib mengubah registration_end
     * selama nilainya tetap sama dengan jadwal yang tersimpan.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['registration_end'] = [
            'required',
            'date',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value)) {
                    $fail('Format batas akhir pendaftaran tidak valid.');

                    return;
                }

                try {
                    $deadlineUtc = DateTimeHelper::parseInputToUtc($value);
                } catch (Throwable) {
                    $fail('Format batas akhir pendaftaran tidak valid.');

                    return;
                }

                /** @var Competition|null $competition */
                $competition = $this->route('competition');

                if (
                    $competition instanceof Competition
                    && $competition->status === CompetitionStatus::CLOSED
                    && $competition->registration_end !== null
                ) {
                    $existingFormatted = DateTimeHelper::formatForInput($competition->registration_end);
                    $incomingFormatted = DateTimeHelper::formatForInput($deadlineUtc);

                    if ($existingFormatted === $incomingFormatted) {
                        return;
                    }
                }

                if ($deadlineUtc->lessThanOrEqualTo(now('UTC'))) {
                    $fail('Batas akhir pendaftaran harus berada di waktu mendatang (WIB).');
                }
            },
        ];

        return $rules;
    }
}
