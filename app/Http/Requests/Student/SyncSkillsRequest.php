<?php

namespace App\Http\Requests\Student;

use App\Enums\SkillLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncSkillsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $skills = $this->input('skills');
        $normalized = [];

        if (is_array($skills)) {
            foreach ($skills as $item) {
                if (! is_array($item)) {
                    continue;
                }

                if (empty($item['skill_id']) && ! isset($item['selected'])) {
                    continue;
                }

                if (array_key_exists('selected', $item) && ! filter_var($item['selected'], FILTER_VALIDATE_BOOLEAN)) {
                    continue;
                }

                $rawLevel = $item['level'] ?? null;

                $normalized[] = [
                    'skill_id' => $item['skill_id'] ?? null,
                    'level' => ($rawLevel === null || $rawLevel === '') ? null : $rawLevel,
                ];
            }
        }

        $customSkills = $this->input('custom_skills');
        $normalizedCustom = [];
        $seenCustom = [];

        if (is_array($customSkills)) {
            foreach ($customSkills as $name) {
                if (! is_string($name)) {
                    continue;
                }

                $clean = (string) preg_replace('/\s+/', ' ', trim($name));
                if ($clean === '') {
                    continue;
                }

                $lower = mb_strtolower($clean);
                if (isset($seenCustom[$lower])) {
                    continue;
                }

                $seenCustom[$lower] = true;
                $normalizedCustom[] = $clean;
            }
        }

        $this->merge([
            'skills' => $normalized,
            'custom_skills' => $normalizedCustom,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'skills' => ['nullable', 'array'],
            'skills.*.skill_id' => ['required', 'integer', 'distinct', 'exists:skills,id'],
            'skills.*.level' => ['nullable', Rule::enum(SkillLevel::class)],
            'custom_skills' => ['nullable', 'array', 'max:20'],
            'custom_skills.*' => ['required', 'string', 'min:2', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'skills.*.skill_id.required' => 'Keahlian wajib dipilih.',
            'skills.*.skill_id.distinct' => 'Keahlian yang sama tidak boleh dipilih lebih dari sekali.',
            'skills.*.skill_id.exists' => 'Keahlian yang dipilih tidak valid.',
            'skills.*.level' => 'Tingkat kemahiran tidak valid.',
            'custom_skills.max' => 'Maksimal 20 keahlian tambahan dalam satu kali penyimpanan.',
            'custom_skills.*.min' => 'Nama keahlian tambahan minimal 2 karakter.',
            'custom_skills.*.max' => 'Nama keahlian tambahan maksimal 80 karakter.',
        ];
    }
}
