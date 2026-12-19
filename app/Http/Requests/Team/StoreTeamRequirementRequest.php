<?php

namespace App\Http\Requests\Team;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTeamRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        if (! $team instanceof Team) {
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

            if (! $team instanceof Team) {
                return;
            }

            $newQuota = (int) $this->input('quota', 0);
            $existingQuota = (int) $team->requirements()->sum('quota');
            $maxAllowedQuota = max(0, $team->max_members - 1);

            // DEC-13: SUM(team_requirements.quota) <= max_members - 1
            if (($existingQuota + $newQuota) > $maxAllowedQuota) {
                $remainingSlot = max(0, $maxAllowedQuota - $existingQuota);
                $validator->errors()->add(
                    'quota',
                    "Total kuota posisi melebihi batas anggota non-ketua (tersisa {$remainingSlot} slot dari maksimal {$maxAllowedQuota} slot)."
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
