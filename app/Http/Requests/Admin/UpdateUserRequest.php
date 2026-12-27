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
        $payload = [];

        if (is_string($this->input('name'))) {
            $payload['name'] = trim($this->input('name'));
        }

        if (is_string($this->input('email'))) {
            $payload['email'] = strtolower(trim($this->input('email')));
        }

        if (is_string($this->input('prodi'))) {
            $payload['prodi'] = (string) preg_replace('/\s+/', ' ', trim($this->input('prodi')));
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

        if (is_string($this->input('password')) && trim($this->input('password')) === '') {
            $payload['password'] = null;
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
