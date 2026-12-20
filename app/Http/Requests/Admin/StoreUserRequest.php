<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdvisingStatus;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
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
            'role' => strtolower(trim((string) $this->input('role', ''))),
        ];

        if ($this->has('prodi')) {
            $payload['prodi'] = (string) preg_replace('/\s+/', ' ', trim((string) $this->input('prodi')));
        }

        if ($this->has('nim')) {
            $payload['nim'] = trim((string) $this->input('nim'));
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

        $this->merge($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $role = (string) $this->input('role');

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'role' => ['required', Rule::enum(UserRole::class)],
        ];

        if ($role === UserRole::LECTURER->value) {
            $rules['prodi'] = ['required', 'string', 'max:120'];
            $rules['expertise'] = ['required', 'string', 'min:3', 'max:1000'];
            $rules['advising_status'] = ['nullable', Rule::enum(AdvisingStatus::class)];
            $rules['bio'] = ['nullable', 'string', 'max:1000'];
        } elseif ($role === UserRole::STUDENT->value) {
            $rules['nim'] = ['required', 'string', 'max:50', 'unique:student_profiles,nim'];
            $rules['prodi'] = ['required', 'string', 'max:120'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar pada akun lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'role.required' => 'Peran pengguna wajib dipilih.',
            'prodi.required' => 'Program studi wajib diisi.',
            'expertise.required' => 'Bidang keahlian dosen wajib diisi.',
            'nim.required' => 'NIM mahasiswa wajib diisi.',
            'nim.unique' => 'NIM ini sudah terdaftar pada mahasiswa lain.',
        ];
    }
}
