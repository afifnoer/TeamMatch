<?php

namespace App\Http\Requests\Recruitment;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJoinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $reqId = $this->input('team_requirement_id');
        $message = $this->input('message');

        $this->merge([
            'team_requirement_id' => ($reqId === '' || $reqId === null) ? null : $reqId,
            'message' => is_string($message) ? trim($message) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $team = $this->route('team');
        $teamId = $team instanceof Team ? $team->id : 0;

        return [
            'team_requirement_id' => [
                'nullable',
                'integer',
                Rule::exists('team_requirements', 'id')->where('team_id', $teamId),
            ],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'team_requirement_id.exists' => 'Posisi target yang dipilih tidak valid untuk tim ini.',
            'message.max' => 'Pesan perkenalan maksimal 500 karakter.',
        ];
    }
}
