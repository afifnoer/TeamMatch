<?php

namespace App\Http\Requests\Team;

use App\Enums\DayOfWeek;
use App\Enums\TeamStatus;
use App\Rules\NoOverlappingAvailabilities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rawDescription = $this->input('description');
        $rawInitialStatus = $this->input('initial_status');
        $initialStatus = is_string($rawInitialStatus) && trim($rawInitialStatus) !== ''
            ? strtoupper(trim($rawInitialStatus))
            : TeamStatus::OPEN->value;

        $payload = [
            'name' => is_string($this->input('name')) ? $this->normalizeWhitespace($this->input('name')) : $this->input('name'),
            'description' => is_string($rawDescription) ? trim($rawDescription) : $rawDescription,
            'initial_status' => $initialStatus,
        ];

        if (! $this->filled('min_members')) {
            $payload['min_members'] = 2;
        }

        if ($this->has('interest_ids') && is_array($this->input('interest_ids'))) {
            $payload['interest_ids'] = array_values(array_filter(
                $this->input('interest_ids'),
                static fn (mixed $id): bool => $id !== null && $id !== ''
            ));
        }

        if ($this->has('custom_interests') && is_array($this->input('custom_interests'))) {
            $payload['custom_interests'] = $this->normalizeCustomInterests($this->input('custom_interests'));
        }

        if ($this->has('availabilities') && is_array($this->input('availabilities'))) {
            $payload['availabilities'] = $this->normalizeAvailabilities($this->input('availabilities'));
        }

        if ($this->has('requirements') && is_array($this->input('requirements'))) {
            $payload['requirements'] = $this->normalizeRequirements($this->input('requirements'));
        }

        $this->merge($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'competition_id' => ['required', 'integer', 'exists:competitions,id'],
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'min:10'],
            'min_members' => ['required', 'integer', 'min:2'],
            'max_members' => ['required', 'integer', 'min:2', 'gte:min_members', 'max:20'],
            'initial_status' => ['required', Rule::in([TeamStatus::OPEN->value, TeamStatus::CLOSED->value])],

            'interest_ids' => ['nullable', 'array'],
            'interest_ids.*' => ['integer', 'distinct', 'exists:interests,id'],
            'custom_interests' => ['nullable', 'array', 'max:20'],
            'custom_interests.*' => ['required', 'string', 'min:2', 'max:80'],

            'availabilities' => ['nullable', 'array', new NoOverlappingAvailabilities],
            'availabilities.*.day' => ['required', Rule::enum(DayOfWeek::class)],
            'availabilities.*.start_time' => ['required', 'date_format:H:i'],
            'availabilities.*.end_time' => ['required', 'date_format:H:i', 'after:availabilities.*.start_time'],

            'requirements' => ['nullable', 'array'],
            'requirements.*.role_name' => ['required', 'string', 'max:100'],
            'requirements.*.description' => ['nullable', 'string', 'max:500'],
            'requirements.*.quota' => ['required', 'integer', 'min:1'],
            'requirements.*.skill_ids' => ['nullable', 'array'],
            'requirements.*.skill_ids.*' => ['integer', 'distinct', 'exists:skills,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $maxMembers = (int) $this->input('max_members', 0);
            $requirements = $this->input('requirements', []);

            if (! is_array($requirements) || $requirements === []) {
                return;
            }

            $totalQuota = array_reduce(
                $requirements,
                static fn (int $carry, array $item): int => $carry + (int) ($item['quota'] ?? 0),
                0
            );

            $maxAllowedQuota = max(0, $maxMembers - 1);

            // DEC-13 & AC-05.4: total kuota posisi harus tepat memenuhi slot non-ketua (max_members - 1) jika posisi diisi
            if ($totalQuota > $maxAllowedQuota) {
                $validator->errors()->add(
                    'requirements',
                    "Total kuota posisi ({$totalQuota}) tidak boleh melebihi batas anggota non-ketua (maksimal {$maxAllowedQuota} slot)."
                );
            } elseif ($totalQuota < $maxAllowedQuota) {
                $remaining = $maxAllowedQuota - $totalQuota;
                $validator->errors()->add(
                    'requirements',
                    "Total kuota posisi ({$totalQuota} dari {$maxAllowedQuota} slot) belum lengkap. Tambahkan {$remaining} slot lagi agar seluruh slot anggota non-ketua teralokasi, atau hapus semua posisi jika ingin membuka Anggota Umum."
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
            'competition_id.required' => 'Kompetisi wajib dipilih.',
            'competition_id.exists' => 'Kompetisi yang dipilih tidak ditemukan.',
            'name.required' => 'Nama tim wajib diisi.',
            'name.min' => 'Nama tim minimal 3 karakter.',
            'description.required' => 'Deskripsi ide tim wajib diisi.',
            'description.min' => 'Deskripsi ide tim minimal 10 karakter.',
            'min_members.required' => 'Jumlah anggota minimal wajib diisi.',
            'min_members.min' => 'Jumlah anggota minimal adalah 2 orang.',
            'max_members.required' => 'Jumlah anggota wajib diisi.',
            'max_members.min' => 'Jumlah anggota minimal adalah 2 orang.',
            'max_members.max' => 'Jumlah anggota maksimal adalah 20 orang.',
            'max_members.gte' => 'Jumlah anggota tidak boleh lebih kecil dari jumlah minimal.',
            'initial_status.in' => 'Status awal tim hanya boleh OPEN atau CLOSED.',
            'custom_interests.max' => 'Maksimal 20 bidang minat tambahan dalam satu kali penyimpanan.',
            'custom_interests.*.min' => 'Nama bidang minat tambahan minimal 2 karakter.',
            'custom_interests.*.max' => 'Nama bidang minat tambahan maksimal 80 karakter.',
            'availabilities.*.end_time.after' => 'Jam selesai jadwal tim harus lebih besar dari jam mulai.',
            'requirements.*.role_name.required' => 'Nama posisi wajib diisi.',
            'requirements.*.quota.min' => 'Kuota setiap posisi minimal 1 orang.',
        ];
    }

    private function normalizeWhitespace(mixed $value): string
    {
        return (string) preg_replace('/\s+/', ' ', trim((string) ($value ?? '')));
    }

    /**
     * @param  array<mixed>  $customInterests
     * @return list<string>
     */
    private function normalizeCustomInterests(array $customInterests): array
    {
        $normalized = [];
        $seen = [];

        foreach ($customInterests as $name) {
            if (! is_string($name)) {
                continue;
            }

            $clean = $this->normalizeWhitespace($name);
            if ($clean === '') {
                continue;
            }

            $lower = mb_strtolower($clean);
            if (isset($seen[$lower])) {
                continue;
            }

            $seen[$lower] = true;
            $normalized[] = $clean;
        }

        return $normalized;
    }

    /**
     * @param  array<mixed>  $slots
     * @return list<array{day: string, start_time: string, end_time: string}>
     */
    private function normalizeAvailabilities(array $slots): array
    {
        $normalized = [];

        foreach ($slots as $slot) {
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

        return $normalized;
    }

    /**
     * @param  array<mixed>  $requirements
     * @return list<array<string, mixed>>
     */
    private function normalizeRequirements(array $requirements): array
    {
        $normalized = [];

        foreach ($requirements as $item) {
            if (! is_array($item)) {
                continue;
            }

            $roleName = $this->normalizeWhitespace($item['role_name'] ?? '');
            $description = trim((string) ($item['description'] ?? ''));
            $quota = $item['quota'] ?? null;
            $skillIds = is_array($item['skill_ids'] ?? null)
                ? array_values(array_filter($item['skill_ids'], static fn (mixed $id): bool => $id !== null && $id !== ''))
                : [];

            if ($roleName === '' && $description === '' && ($quota === null || $quota === '') && $skillIds === []) {
                continue;
            }

            $normalized[] = [
                'role_name' => $roleName,
                'description' => $description === '' ? null : $description,
                'quota' => $quota,
                'skill_ids' => $skillIds,
            ];
        }

        return $normalized;
    }
}
