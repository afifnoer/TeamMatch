<?php

namespace App\Http\Requests\Team;

use App\Enums\TeamStatus;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeamStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        if (! $team instanceof Team) {
            return false;
        }

        return ($this->user()?->isStudent() ?? false)
            && ($this->user()?->can('updateStatus', $team) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('status'))) {
            $this->merge([
                'status' => strtoupper(trim($this->input('status'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([
                    TeamStatus::OPEN->value,
                    TeamStatus::CLOSED->value,
                    TeamStatus::COMPLETED->value,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status tim tujuan wajib dipilih.',
            'status.in' => 'Status tim hanya dapat diubah ke OPEN, CLOSED, atau COMPLETED.',
        ];
    }
}
