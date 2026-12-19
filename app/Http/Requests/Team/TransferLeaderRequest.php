<?php

namespace App\Http\Requests\Team;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;

class TransferLeaderRequest extends FormRequest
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

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'new_leader_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'new_leader_id.required' => 'Pilih anggota aktif yang akan menjadi Ketua Tim baru.',
            'new_leader_id.exists' => 'Pengguna yang dipilih tidak ditemukan.',
        ];
    }
}
