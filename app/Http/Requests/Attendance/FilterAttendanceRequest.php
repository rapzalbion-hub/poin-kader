<?php

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        foreach (['status', 'activity_id', 'organization', 'date_from', 'date_to', 'q'] as $field) {
            if ($this->has($field)) {
                $val = trim((string) $this->input($field));
                if ($val === '') {
                    $merged[$field] = null;
                } elseif ($field === 'status') {
                    $merged[$field] = strtolower($val);
                } elseif ($field === 'organization') {
                    $merged[$field] = strtoupper($val);
                } else {
                    $merged[$field] = $val;
                }
            }
        }

        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        $statusValues = array_map(fn (AttendanceStatus $s) => $s->value, AttendanceStatus::cases());
        $statusValues[] = 'all';

        return [
            'status' => ['nullable', 'string', Rule::in($statusValues)],
            'activity_id' => ['nullable', 'integer', 'exists:activities,id'],
            'organization' => ['nullable', Rule::enum(Organization::class)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_to.after_or_equal' => 'Tanggal akhir filter harus sama atau setelah tanggal awal.',
        ];
    }
}
