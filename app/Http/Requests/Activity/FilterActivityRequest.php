<?php

namespace App\Http\Requests\Activity;

use App\Enums\ActivityStatus;
use App\Enums\TargetOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        foreach (['q', 'category_id', 'status', 'target_organization', 'date_from', 'date_to'] as $field) {
            if ($this->has($field)) {
                $val = trim((string) $this->input($field));
                if ($val === '') {
                    $merged[$field] = null;
                } elseif ($field === 'status') {
                    $merged[$field] = strtolower($val);
                } elseif ($field === 'target_organization') {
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
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:activity_categories,id'],
            'status' => ['nullable', Rule::enum(ActivityStatus::class)],
            'target_organization' => ['nullable', Rule::enum(TargetOrganization::class)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'Kategori filter tidak ditemukan.',
            'status.Illuminate\Validation\Rules\Enum' => 'Filter status tidak valid.',
            'target_organization.Illuminate\Validation\Rules\Enum' => 'Filter organisasi sasaran tidak valid.',
            'date_from.date' => 'Format tanggal awal filter tidak valid.',
            'date_to.date' => 'Format tanggal akhir filter tidak valid.',
            'date_to.after_or_equal' => 'Tanggal akhir filter harus sama atau setelah tanggal awal.',
        ];
    }
}
