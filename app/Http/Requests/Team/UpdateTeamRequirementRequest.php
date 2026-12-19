<?php

namespace App\Http\Requests\Team;

use App\Models\Team;
use App\Models\TeamRequirement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateTeamRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');
        $requirement = $this->route('requirement');

        if (! $team instanceof Team || ! $requirement instanceof TeamRequirement) {
            return false;
        }

        if ($requirement->team_id !== $team->id) {
            return false;
        }

        return ($this->user()?->isStudent() ?? false)
            && ($this->user()?->can('manage', $team) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $roleName = (string) preg_replace('/\s+/', ' ', trim((string) ($this->input('role_name') ?? '')));
        $description = trim((string) ($this->input('description') ?? ''));

        $payload = [
            'role_name' => $roleName,
            'description' => $description === '' ? null : $description,
        ];

        if ($this->has('skill_ids') && is_array($this->input('skill_ids'))) {
            $payload['skill_ids'] = array_values(array_filter(
                $this->input('skill_ids'),
                static fn (mixed $id): bool => $id !== null && $id !== ''
            ));
        }

        $this->merge($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role_name' => ['required', 'string', 'min:2', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'quota' => ['required', 'integer', 'min:1', 'max:19'],
            'skill_ids' => ['nullable', 'array'],
            'skill_ids.*' => ['integer', 'distinct', 'exists:skills,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $team = $this->route('team');
            $requirement = $this->route('requirement');

            if (! $team instanceof Team || ! $requirement instanceof TeamRequirement) {
                return;
            }

            $newQuota = (int) $this->input('quota', 0);
            $filledCount = $requirement->activeMembers()->count();

            // AUD-11: Cegah menurunkan quota di bawah jumlah anggota aktif yang saat ini mengisi posisi tersebut
            if ($newQuota < $filledCount) {
                $validator->errors()->add(
                    'quota',
                    "Kuota posisi tidak boleh lebih kecil dari jumlah anggota aktif yang saat ini mengisi posisi ini ({$filledCount} orang)."
                );

                return;
            }

            $otherRequirementsQuota = (int) $team->requirements()
                ->whereKeyNot($requirement->id)
                ->sum('quota');
            $maxAllowedQuota = max(0, $team->max_members - 1);

            // DEC-13: SUM(team_requirements.quota) <= max_members - 1
            if (($otherRequirementsQuota + $newQuota) > $maxAllowedQuota) {
                $maxForThisRequirement = max(0, $maxAllowedQuota - $otherRequirementsQuota);
                $validator->errors()->add(
                    'quota',
                    "Total kuota seluruh posisi melebihi batas anggota non-ketua (maksimal kuota untuk posisi ini adalah {$maxForThisRequirement})."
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
            'role_name.required' => 'Nama posisi wajib diisi.',
            'role_name.min' => 'Nama posisi minimal 2 karakter.',
            'role_name.max' => 'Nama posisi maksimal 100 karakter.',
            'quota.required' => 'Kuota posisi wajib diisi.',
            'quota.min' => 'Kuota posisi minimal 1 orang.',
            'skill_ids.*.exists' => 'Salah satu keahlian yang dipilih tidak valid.',
        ];
    }
}
