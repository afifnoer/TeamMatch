<?php

namespace App\Http\Requests\Admin;

use App\Models\Interest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInterestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => (string) preg_replace('/\s+/', ' ', trim((string) $this->input('name', ''))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Interest|null $interest */
        $interest = $this->route('interest');

        return [
            'name' => ['required', 'string', 'min:2', 'max:100', Rule::unique('interests', 'name')->ignore($interest?->id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama minat wajib diisi.',
            'name.unique' => 'Minat dengan nama tersebut sudah ada.',
        ];
    }
}
