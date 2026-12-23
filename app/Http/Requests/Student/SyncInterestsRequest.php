<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class SyncInterestsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $ids = $this->input('interest_ids');
        $normalizedIds = is_array($ids)
            ? array_values(array_filter(
                $ids,
                static fn (mixed $id): bool => $id !== null && $id !== ''
            ))
            : [];

        $customInterests = $this->input('custom_interests');
        $normalizedCustom = [];
        $seenCustom = [];

        if (is_array($customInterests)) {
            foreach ($customInterests as $name) {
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
            'interest_ids' => $normalizedIds,
            'custom_interests' => $normalizedCustom,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'interest_ids' => ['nullable', 'array'],
            'interest_ids.*' => ['integer', 'distinct', 'exists:interests,id'],
            'custom_interests' => ['nullable', 'array', 'max:20'],
            'custom_interests.*' => ['required', 'string', 'min:2', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'interest_ids.*.exists' => 'Bidang minat yang dipilih tidak valid.',
            'interest_ids.*.distinct' => 'Bidang minat yang sama tidak boleh dipilih ganda.',
            'custom_interests.max' => 'Maksimal 20 bidang minat tambahan dalam satu kali penyimpanan.',
            'custom_interests.*.min' => 'Nama bidang minat tambahan minimal 2 karakter.',
            'custom_interests.*.max' => 'Nama bidang minat tambahan maksimal 80 karakter.',
        ];
    }
}
