<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdvisingStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $payload = [
            'name' => trim((string) $this->input('name', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
        ];

        if ($this->has('prodi')) {
            $payload['prodi'] = (string) preg_replace('/\s+/', ' ', trim((string) $this->input('prodi')));
        }

        if ($this->has('expertise')) {
            $payload['expertise'] = trim((string) $this->input('expertise'));
        }

        if ($this->has('bio')) {
            $bio = trim((string) $this->input('bio'));
            $payload['bio'] = $bio === '' ? null : $bio;
        }

        if ($this->filled('advising_status')) {
            $payload['advising_status'] = strtoupper(trim((string) $this->input('advising_status')));
        }

        if ($this->has('password') && trim((string) $this->input('password')) === '') {
            $payload['password'] = null;
        }

        $this->merge($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $targetUser */
        $targetUser = $this->route('user');
        $ignoreId = $targetUser?->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreId)],
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
            'prodi' => ['nullable', 'string', 'max:120'],
            'expertise' => ['nullable', 'string', 'max:1000'],
            'advising_status' => ['nullable', Rule::enum(AdvisingStatus::class)],
            'bio' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah digunakan akun lain.',
        ];
    }
}
