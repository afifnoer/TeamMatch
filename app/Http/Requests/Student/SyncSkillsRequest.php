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

        if (! is_array($skills)) {
            $this->merge(['skills' => []]);

            return;
        }

        $normalized = [];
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

            $normalized[] = [
                'skill_id' => $item['skill_id'] ?? null,
                'level' => $item['level'] ?? null,
            ];
        }

        $this->merge(['skills' => $normalized]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'skills' => ['nullable', 'array'],
            'skills.*.skill_id' => ['required', 'integer', 'distinct', 'exists:skills,id'],
            'skills.*.level' => ['required', Rule::enum(SkillLevel::class)],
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
            'skills.*.level.required' => 'Tingkat kemahiran wajib dipilih.',
        ];
    }
}
