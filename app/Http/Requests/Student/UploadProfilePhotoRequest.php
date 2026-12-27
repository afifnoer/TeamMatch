<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class UploadProfilePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'photo' => [
                'required',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp',
                'dimensions:max_width=4096,max_height=4096',
                'max:2048',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Silakan pilih file foto profil terlebih dahulu.',
            'photo.file' => 'Unggahan harus berupa berkas yang valid.',
            'photo.mimetypes' => 'Format foto harus JPG, PNG, atau WebP yang valid.',
            'photo.dimensions' => 'Dimensi foto profil maksimal 4096 x 4096 piksel.',
            'photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ];
    }
}
