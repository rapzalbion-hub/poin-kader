<?php

namespace App\Http\Requests\Attendance;

use App\Enums\ParticipationRole;
use App\Models\Attendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('participation_role')) {
            /** @var Attendance|null $attendance */
            $attendance = $this->route('attendance');
            $defaultRole = $attendance?->participation_role?->value ?? ParticipationRole::Peserta->value;
            $this->merge([
                'participation_role' => $defaultRole,
            ]);
        } else {
            $this->merge([
                'participation_role' => strtolower(trim((string) $this->input('participation_role'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'participation_role' => ['required', Rule::enum(ParticipationRole::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'participation_role.required' => 'Peran partisipasi wajib dipilih.',
            'participation_role.Illuminate\Validation\Rules\Enum' => 'Peran partisipasi tidak valid.',
        ];
    }
}
