<?php

namespace App\Http\Requests\Lecturer;

use App\Enums\AdvisingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLecturerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isLecturer() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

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

        if (is_string($this->input('advising_status'))) {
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
        $isQuickToggle = $this->boolean('quick_toggle') && $this->user()?->lecturerProfile !== null;

        if ($isQuickToggle) {
            return [
                'advising_status' => ['required', Rule::enum(AdvisingStatus::class)],
            ];
        }

        return [
            'prodi' => ['required', 'string', 'max:120'],
            'expertise' => ['required', 'string', 'min:3', 'max:1000'],
            'advising_status' => ['required', Rule::enum(AdvisingStatus::class)],
            'bio' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prodi.required' => 'Program studi wajib diisi.',
            'prodi.max' => 'Program studi maksimal 120 karakter.',
            'expertise.required' => 'Bidang keahlian wajib diisi.',
            'expertise.min' => 'Bidang keahlian minimal 3 karakter.',
            'expertise.max' => 'Bidang keahlian maksimal 1000 karakter.',
            'advising_status.required' => 'Status ketersediaan pembimbingan wajib dipilih.',
            'bio.max' => 'Bio singkat maksimal 1000 karakter.',
        ];
    }
}
