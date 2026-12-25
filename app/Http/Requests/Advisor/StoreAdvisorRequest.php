<?php

namespace App\Http\Requests\Advisor;

use App\Models\AdvisorRequest;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;

class StoreAdvisorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        if (! $team instanceof Team) {
            return false;
        }

        return $this->user()?->can('create', [AdvisorRequest::class, $team]) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if (is_string($this->input('message'))) {
            $payload['message'] = trim($this->input('message'));
        }

        if ($this->has('expires_in_days') && $this->input('expires_in_days') === '') {
            $payload['expires_in_days'] = null;
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxDays = (int) config('teammatch.max_invitation_expiry_days', 14);

        return [
            'lecturer_id' => ['required', 'integer', 'exists:users,id'],
            'message' => ['required', 'string', 'min:10', 'max:1000'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', "max:{$maxDays}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lecturer_id.required' => 'Dosen pembimbing tujuan wajib dipilih.',
            'lecturer_id.exists' => 'Dosen pembimbing yang dipilih tidak ditemukan.',
            'message.required' => 'Pesan permohonan bimbingan wajib diisi.',
            'message.min' => 'Pesan permohonan bimbingan minimal 10 karakter.',
            'message.max' => 'Pesan permohonan bimbingan maksimal 1000 karakter.',
            'expires_in_days.min' => 'Batas waktu pengajuan minimal 1 hari.',
            'expires_in_days.max' => 'Batas waktu pengajuan maksimal 14 hari.',
        ];
    }
}
