<?php

namespace App\Http\Requests\Student;

use App\Enums\DayOfWeek;
use App\Rules\NoOverlappingAvailabilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncAvailabilitiesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $slots = $this->input('availabilities');

        if (! is_array($slots)) {
            $this->merge(['availabilities' => []]);

            return;
        }

        $filtered = [];
        foreach ($slots as $slot) {
            if (! is_array($slot)) {
                continue;
            }

            $day = trim((string) ($slot['day'] ?? ''));
            $start = trim((string) ($slot['start_time'] ?? ''));
            $end = trim((string) ($slot['end_time'] ?? ''));

            // Abaikan baris kosong sepenuhnya agar pengguna mudah menghapus semua slot
            if ($day === '' && $start === '' && $end === '') {
                continue;
            }

            $filtered[] = [
                'day' => strtoupper($day),
                'start_time' => $start,
                'end_time' => $end,
            ];
        }

        $this->merge(['availabilities' => $filtered]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'availabilities' => ['nullable', 'array', new NoOverlappingAvailabilities],
            'availabilities.*.day' => ['required', Rule::enum(DayOfWeek::class)],
            'availabilities.*.start_time' => ['required', 'date_format:H:i'],
            'availabilities.*.end_time' => ['required', 'date_format:H:i', 'after:availabilities.*.start_time'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'availabilities.*.day.required' => 'Hari wajib dipilih pada setiap slot jadwal.',
            'availabilities.*.start_time.required' => 'Jam mulai wajib diisi.',
            'availabilities.*.start_time.date_format' => 'Format jam mulai harus HH:MM (mis. 18:00).',
            'availabilities.*.end_time.required' => 'Jam selesai wajib diisi.',
            'availabilities.*.end_time.date_format' => 'Format jam selesai harus HH:MM (mis. 20:00).',
            'availabilities.*.end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
        ];
    }
}
