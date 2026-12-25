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
        $payload = [];

        if (is_string($this->input('name'))) {
            $payload['name'] = trim($this->input('name'));
        }

        if (is_string($this->input('email'))) {
            $payload['email'] = strtolower(trim($this->input('email')));
        }

        if (is_string($this->input('role'))) {
            $payload['role'] = strtolower(trim($this->input('role')));
        }

        if (is_string($this->input('prodi'))) {
            $payload['prodi'] = (string) preg_replace('/\s+/', ' ', trim($this->input('prodi')));
        }

        if (is_string($this->input('nim'))) {
            $payload['nim'] = trim($this->input('nim'));
        }

        if (is_string($this->input('expertise'))) {
            $payload['expertise'] = trim($this->input('expertise'));
        }

        if (is_string($this->input('bio'))) {
            $bio = trim($this->input('bio'));
            $payload['bio'] = $bio === '' ? null : $bio;
        }

        if (is_string($this->input('advising_status')) && trim($this->input('advising_status')) !== '') {
            $payload['advising_status'] = strtoupper(trim($this->input('advising_status')));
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
        $rawRole = $this->input('role');
        $role = is_string($rawRole) ? $rawRole : '';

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
