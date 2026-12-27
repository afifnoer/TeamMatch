<?php

namespace App\Http\Requests\Admin;

use App\Models\Skill;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreSkillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rawName = $this->input('name', '');
        $rawCategory = $this->input('category', '');

        $name = is_string($rawName) ? (string) preg_replace('/\s+/', ' ', trim($rawName)) : '';
        $category = is_string($rawCategory) ? trim($rawCategory) : '';

        $this->merge([
            'name' => $name,
            'category' => $category === '' ? 'Lainnya' : $category,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:100',
                'unique:skills,name',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && Skill::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])->exists()) {
                        $fail('Keahlian dengan nama tersebut sudah ada.');
                    }
                },
            ],
            'category' => ['required', 'string', 'max:80'],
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
