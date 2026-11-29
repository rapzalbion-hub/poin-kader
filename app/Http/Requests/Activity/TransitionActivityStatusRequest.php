<?php

namespace App\Http\Requests\Activity;

use App\Enums\ActivityStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionActivityStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('to')) {
            $this->merge([
                'to' => strtolower(trim((string) $this->input('to'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'to' => ['required', 'string', Rule::enum(ActivityStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'to.required' => 'Status tujuan wajib dipilih.',
            'to.Illuminate\Validation\Rules\Enum' => 'Status tujuan tidak valid.',
        ];
    }
}
