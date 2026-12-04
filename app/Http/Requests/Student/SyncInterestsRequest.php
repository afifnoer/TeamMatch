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

        if (! is_array($ids)) {
            $this->merge(['interest_ids' => []]);

            return;
        }

        $this->merge([
            'interest_ids' => array_values(array_filter(
                $ids,
                static fn (mixed $id): bool => $id !== null && $id !== ''
            )),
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
        ];
    }
}
