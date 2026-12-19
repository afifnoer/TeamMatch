<?php

namespace App\Http\Requests\Recruitment;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        if (! $team instanceof Team) {
            return false;
        }

        return ($this->user()?->isStudent() ?? false)
            && (int) $team->leader_id === (int) $this->user()?->id;
    }

    protected function prepareForValidation(): void
    {
        $reqId = $this->input('team_requirement_id');
        $message = $this->input('message');
        $expiresInDays = $this->input('expires_in_days');

        $this->merge([
            'team_requirement_id' => ($reqId === '' || $reqId === null) ? null : $reqId,
            'message' => is_string($message) ? trim($message) : null,
            'expires_in_days' => ($expiresInDays === '' || $expiresInDays === null) ? null : $expiresInDays,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $team = $this->route('team');
        $teamId = $team instanceof Team ? $team->id : 0;
        $maxDays = (int) config('teammatch.max_invitation_expiry_days', 14);

        return [
            'receiver_id' => ['required', 'integer', 'exists:users,id'],
            'team_requirement_id' => [
                'nullable',
                'integer',
                Rule::exists('team_requirements', 'id')->where('team_id', $teamId),
            ],
            'message' => ['nullable', 'string', 'max:500'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', "max:{$maxDays}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'receiver_id.required' => 'Pilih mahasiswa kandidat yang akan diundang.',
            'receiver_id.exists' => 'Mahasiswa yang dipilih tidak ditemukan.',
            'team_requirement_id.exists' => 'Posisi target yang dipilih tidak valid untuk tim ini.',
            'message.max' => 'Pesan undangan maksimal 500 karakter.',
            'expires_in_days.min' => 'Masa berlaku undangan minimal 1 hari.',
            'expires_in_days.max' => 'Masa berlaku undangan maksimal 14 hari.',
        ];
    }
}
