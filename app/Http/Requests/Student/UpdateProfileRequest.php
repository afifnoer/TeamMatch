<?php

namespace App\Http\Requests\Student;

use App\Enums\AvailabilityStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $payload = [
            'prodi' => $this->normalizeWhitespace($this->input('prodi')),
            'bio' => $this->trimOrNull($this->input('bio')),
            'availability_description' => $this->trimOrNull($this->input('availability_description')),
            'experience' => $this->trimOrNull($this->input('experience')),
            'portfolio_url' => $this->trimOrNull($this->input('portfolio_url')),
        ];

        if ($this->has('name')) {
            $payload['name'] = $this->normalizeWhitespace($this->input('name'));
        }

        if ($this->has('semester') && $this->input('semester') === '') {
            $payload['semester'] = null;
        }

        $this->merge($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'prodi' => ['required', 'string', 'min:2', 'max:120'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'availability_status' => ['required', Rule::enum(AvailabilityStatus::class)],
            'availability_description' => ['nullable', 'string', 'max:500'],
            'experience' => ['nullable', 'string', 'max:2000'],
            'portfolio_url' => ['nullable', 'string', 'url:http,https', 'max:255'],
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
            'prodi.required' => 'Program studi wajib diisi.',
            'prodi.min' => 'Program studi minimal 2 karakter.',
            'semester.integer' => 'Semester harus berupa angka.',
            'semester.min' => 'Semester minimal 1.',
            'semester.max' => 'Semester maksimal 14.',
            'bio.max' => 'Bio maksimal 1000 karakter.',
            'availability_status.required' => 'Status ketersediaan wajib dipilih.',
            'availability_description.max' => 'Keterangan ketersediaan maksimal 500 karakter.',
            'experience.max' => 'Pengalaman maksimal 2000 karakter.',
            'portfolio_url.url' => 'URL portofolio harus berupa tautan http:// atau https:// yang valid.',
            'portfolio_url.max' => 'URL portofolio maksimal 255 karakter.',
        ];
    }

    private function normalizeWhitespace(mixed $value): string
    {
        return (string) preg_replace('/\s+/', ' ', trim((string) ($value ?? '')));
    }

    private function trimOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
