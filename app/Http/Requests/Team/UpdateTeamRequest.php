<?php

namespace App\Http\Requests\Team;

use App\Enums\DayOfWeek;
use App\Enums\RequestStatus;
use App\Models\Team;
use App\Rules\NoOverlappingAvailabilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        if (! $team instanceof Team) {
            return false;
        }

        return ($this->user()?->isStudent() ?? false)
            && ($this->user()?->can('update', $team) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $payload = [
            'name' => $this->normalizeWhitespace($this->input('name')),
            'description' => trim((string) ($this->input('description') ?? '')),
        ];

        if ($this->has('interest_ids') && is_array($this->input('interest_ids'))) {
            $payload['interest_ids'] = array_values(array_filter(
                $this->input('interest_ids'),
                static fn (mixed $id): bool => $id !== null && $id !== ''
            ));
        }

        if ($this->has('availabilities') && is_array($this->input('availabilities'))) {
            $normalized = [];
            foreach ($this->input('availabilities') as $slot) {
                if (! is_array($slot)) {
                    continue;
                }

                $day = strtoupper(trim((string) ($slot['day'] ?? '')));
                $start = trim((string) ($slot['start_time'] ?? ''));
                $end = trim((string) ($slot['end_time'] ?? ''));

                if ($day === '' && $start === '' && $end === '') {
                    continue;
                }

                $normalized[] = [
                    'day' => $day,
                    'start_time' => $start,
                    'end_time' => $end,
                ];
            }
            $payload['availabilities'] = $normalized;
        }

        $this->merge($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'min:10'],
            'min_members' => ['required', 'integer', 'min:2'],
            'max_members' => ['required', 'integer', 'gte:min_members', 'max:20'],

            'interest_ids' => ['nullable', 'array'],
            'interest_ids.*' => ['integer', 'distinct', 'exists:interests,id'],

            'availabilities' => ['nullable', 'array', new NoOverlappingAvailabilities],
            'availabilities.*.day' => ['required', Rule::enum(DayOfWeek::class)],
            'availabilities.*.start_time' => ['required', 'date_format:H:i'],
            'availabilities.*.end_time' => ['required', 'date_format:H:i', 'after:availabilities.*.start_time'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $team = $this->route('team');

            if (! $team instanceof Team) {
                return;
            }

            $minMembers = (int) $this->input('min_members');
            $maxMembers = (int) $this->input('max_members');

            $activeCount = $team->activeMembers()->count();
            $totalRequirementQuota = (int) $team->requirements()->sum('quota');

            // DEC-15: max_members >= active_members_count
            if ($maxMembers < $activeCount) {
                $validator->errors()->add(
                    'max_members',
                    "Jumlah anggota maksimal ({$maxMembers}) tidak boleh kurang dari jumlah anggota aktif saat ini ({$activeCount})."
                );
            }

            // DEC-15: max_members - 1 >= SUM(requirements.quota)
            if (($maxMembers - 1) < $totalRequirementQuota) {
                $minRequiredMax = $totalRequirementQuota + 1;
                $validator->errors()->add(
                    'max_members',
                    "Jumlah anggota maksimal terlalu kecil untuk total kuota posisi saat ini ({$totalRequirementQuota} slot non-ketua). Minimal diperlukan {$minRequiredMax} anggota maksimal."
                );
            }

            // DEC-15: jika sudah punya dosen aktif atau pengajuan dosen PENDING, min_members <= active_members_count
            $hasAdvisorOrPendingRequest = $team->advisor_id !== null
                || $team->advisorRequests()
                    ->where('status', RequestStatus::PENDING->value)
                    ->exists();

            if ($hasAdvisorOrPendingRequest && $minMembers > $activeCount) {
                $validator->errors()->add(
                    'min_members',
                    "Jumlah anggota minimal tidak boleh melebihi anggota aktif saat ini ({$activeCount}) karena tim sudah memiliki Dosen Pembimbing atau pengajuan dosen yang sedang menunggu."
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama tim wajib diisi.',
            'name.min' => 'Nama tim minimal 3 karakter.',
            'description.required' => 'Deskripsi tim wajib diisi.',
            'description.min' => 'Deskripsi tim minimal 10 karakter.',
            'min_members.required' => 'Jumlah anggota minimal wajib diisi.',
            'min_members.min' => 'Jumlah anggota minimal adalah 2 orang.',
            'max_members.required' => 'Jumlah anggota maksimal wajib diisi.',
            'max_members.gte' => 'Jumlah anggota maksimal tidak boleh lebih kecil dari jumlah minimal.',
            'availabilities.*.end_time.after' => 'Jam selesai jadwal tim harus lebih besar dari jam mulai.',
        ];
    }

    private function normalizeWhitespace(mixed $value): string
    {
        return (string) preg_replace('/\s+/', ' ', trim((string) ($value ?? '')));
    }
}
