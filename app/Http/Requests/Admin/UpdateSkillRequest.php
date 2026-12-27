<?php

namespace App\Http\Requests\Admin;

use App\Models\Skill;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSkillRequest extends FormRequest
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
        /** @var Skill|null $skill */
        $skill = $this->route('skill');
        $skillId = $skill?->id;

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:100',
                Rule::unique('skills', 'name')->ignore($skillId),
                static function (string $attribute, mixed $value, Closure $fail) use ($skillId): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $exists = Skill::query()
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])
                        ->when($skillId !== null, static fn ($q) => $q->where('id', '!=', $skillId))
                        ->exists();

                    if ($exists) {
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
