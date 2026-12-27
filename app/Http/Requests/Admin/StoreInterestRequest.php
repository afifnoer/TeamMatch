<?php

namespace App\Http\Requests\Admin;

use App\Models\Interest;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreInterestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rawName = $this->input('name', '');

        $this->merge([
            'name' => is_string($rawName) ? (string) preg_replace('/\s+/', ' ', trim($rawName)) : '',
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
                'unique:interests,name',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && Interest::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])->exists()) {
                        $fail('Minat dengan nama tersebut sudah ada.');
                    }
                },
            ],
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
