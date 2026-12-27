<?php

namespace App\Http\Requests\Advisor;

use App\Models\AdvisorRequest;
use Illuminate\Foundation\Http\FormRequest;

class RejectAdvisorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $advisorRequest = $this->route('advisorRequest');

        if (! $advisorRequest instanceof AdvisorRequest) {
            return false;
        }

        return $this->user()?->can('reject', $advisorRequest) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('rejection_reason'))) {
            $trimmed = trim($this->input('rejection_reason'));
            $this->merge([
                'rejection_reason' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rejection_reason' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_reason.max' => 'Alasan penolakan maksimal 300 karakter.',
        ];
    }
}
