<?php

namespace App\Http\Requests\Admin;

use App\Models\Interest;
use Closure;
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
        /** @var Interest|null $interest */
        $interest = $this->route('interest');
        $interestId = $interest?->id;

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:100',
                Rule::unique('interests', 'name')->ignore($interestId),
                static function (string $attribute, mixed $value, Closure $fail) use ($interestId): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $exists = Interest::query()
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])
                        ->when($interestId !== null, static fn ($q) => $q->where('id', '!=', $interestId))
                        ->exists();

                    if ($exists) {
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
