<?php

namespace App\Http\Requests\Activity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterMemberActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAnggota() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        foreach (['tab', 'q', 'category_id'] as $field) {
            if ($this->has($field)) {
                $val = trim((string) $this->input($field));
                $merged[$field] = $val === '' ? null : $val;
            }
        }

        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        return [
            'tab' => ['nullable', 'string', Rule::in(['upcoming', 'history'])],
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:activity_categories,id'],
        ];
    }
}
