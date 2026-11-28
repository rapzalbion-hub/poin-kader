<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('identity')) {
            $this->merge([
                'identity' => strtolower(trim((string) $this->input('identity'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'identity' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'identity.required' => 'Username atau email wajib diisi.',
            'identity.max' => 'Username atau email terlalu panjang.',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }
}
