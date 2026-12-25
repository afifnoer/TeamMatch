<?php

namespace App\Http\Requests\Advisor;

use App\Enums\CompetitionStatus;
use App\Models\AdvisorRequest;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;

class ResignAdvisorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        if (! $team instanceof Team) {
            return false;
        }

        return $this->user()?->can('resign', [AdvisorRequest::class, $team]) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $trimmed = trim($this->input('reason'));
            $this->merge([
                'reason' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $team = $this->route('team');
        $isCompetitionClosed = false;

        if ($team instanceof Team) {
            $team->loadMissing('competition');
            $isCompetitionClosed = $team->competition?->status === CompetitionStatus::CLOSED;
        }

        return [
            'reason' => $isCompetitionClosed
                ? ['required', 'string', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan mundur wajib diisi karena pendaftaran kompetisi sudah ditutup (CLOSED).',
            'reason.max' => 'Alasan mundur maksimal 500 karakter.',
        ];
    }
}
