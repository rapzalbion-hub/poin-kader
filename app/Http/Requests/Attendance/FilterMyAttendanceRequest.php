<?php

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterMyAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAnggota() || $user->isPengurus());
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('status')) {
            $val = strtolower(trim((string) $this->input('status')));
            $this->merge([
                'status' => $val === '' ? null : $val,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(AttendanceStatus::class)],
        ];
    }
}
