<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $payload = [
            'name' => $this->normalizeWhitespace($this->input('name')),
            'prodi' => $this->normalizeWhitespace($this->input('prodi')),
        ];

        if (is_string($this->input('email'))) {
            $payload['email'] = strtolower(trim($this->input('email')));
        }

        if (is_string($this->input('nim'))) {
            $payload['nim'] = trim($this->input('nim'));
        }

        $this->merge($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'nim' => ['required', 'string', 'max:50', 'unique:student_profiles,nim'],
            'prodi' => ['required', 'string', 'min:2', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email ini sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM ini sudah terdaftar pada akun lain.',
            'prodi.required' => 'Program studi wajib diisi.',
        ];
    }

    private function normalizeWhitespace(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        return (string) preg_replace('/\s+/', ' ', trim($value));
    }
}
