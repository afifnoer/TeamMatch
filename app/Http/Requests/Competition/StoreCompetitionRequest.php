<?php

namespace App\Http\Requests\Competition;

use App\Support\DateTimeHelper;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Throwable;

class StoreCompetitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $rawDescription = $this->input('description');

        $this->merge([
            'name' => $this->normalizeWhitespace($this->input('name')),
            'organizer' => $this->normalizeWhitespace($this->input('organizer')),
            'competition_type' => $this->normalizeWhitespace($this->input('competition_type')),
            'description' => is_string($rawDescription) ? trim($rawDescription) : '',
            'location' => $this->trimOrNull($this->input('location')),
            'guide_url' => $this->trimOrNull($this->input('guide_url')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'organizer' => ['required', 'string', 'min:2', 'max:255'],
            'competition_type' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'min:10'],
            'registration_end' => [
                'required',
                'date',
                function (string $attribute, mixed $value, Closure $fail): void {
                    try {
                        $deadlineUtc = DateTimeHelper::parseInputToUtc((string) $value);
                    } catch (Throwable) {
                        $fail('Format batas akhir pendaftaran tidak valid.');

                        return;
                    }

                    if ($deadlineUtc->lessThanOrEqualTo(now('UTC'))) {
                        $fail('Batas akhir pendaftaran harus berada di waktu mendatang (WIB).');
                    }
                },
            ],
            'location' => ['nullable', 'string', 'max:255'],
            'guide_url' => ['nullable', 'string', 'url:http,https', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kompetisi wajib diisi.',
            'name.min' => 'Nama kompetisi minimal 3 karakter.',
            'organizer.required' => 'Nama penyelenggara wajib diisi.',
            'organizer.min' => 'Nama penyelenggara minimal 2 karakter.',
            'competition_type.required' => 'Kategori kompetisi wajib dipilih.',
            'description.required' => 'Deskripsi kompetisi wajib diisi.',
            'description.min' => 'Deskripsi kompetisi minimal 10 karakter.',
            'registration_end.required' => 'Batas akhir pendaftaran wajib diisi.',
            'registration_end.date' => 'Format tanggal batas akhir pendaftaran tidak valid.',
            'guide_url.url' => 'URL panduan resmi harus menggunakan format http:// atau https:// yang valid.',
        ];
    }

    protected function normalizeWhitespace(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        return (string) preg_replace('/\s+/', ' ', trim($value));
    }

    protected function trimOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
