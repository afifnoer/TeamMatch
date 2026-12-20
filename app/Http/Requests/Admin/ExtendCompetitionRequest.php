<?php

namespace App\Http\Requests\Admin;

use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Throwable;

class ExtendCompetitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'registration_end' => ['required', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            try {
                $utcDeadline = $this->parsedRegistrationEndUtc();
            } catch (Throwable) {
                $validator->errors()->add('registration_end', 'Format tanggal batas pendaftaran tidak valid.');

                return;
            }

            if ($utcDeadline->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) {
                $validator->errors()->add('registration_end', 'Batas akhir pendaftaran baru harus lebih besar dari waktu saat ini.');
            }
        });
    }

    public function parsedRegistrationEndUtc(): CarbonImmutable
    {
        return DateTimeHelper::parseInputToUtc((string) $this->input('registration_end'));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'registration_end.required' => 'Batas akhir pendaftaran baru wajib diisi.',
            'registration_end.date' => 'Format tanggal batas pendaftaran tidak valid.',
        ];
    }
}
