<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreSkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $category = trim((string) $this->input('category', ''));

        $this->merge([
            'name' => (string) preg_replace('/\s+/', ' ', trim((string) $this->input('name', ''))),
            'category' => $category === '' ? null : $category,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100', 'unique:skills,name'],
            'category' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama keahlian wajib diisi.',
            'name.unique' => 'Keahlian dengan nama tersebut sudah ada.',
        ];
    }
}
