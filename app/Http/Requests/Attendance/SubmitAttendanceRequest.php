<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class SubmitAttendanceRequest extends FormRequest
{
    /**
     * Jangan pernah menyimpan token atau kode manual ke flash session old input.
     *
     * @var list<string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'token',
        'code',
        'manual_code',
        't',
    ];

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAnggota() || $user->isPengurus());
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('token')) {
            $val = trim((string) $this->input('token'));
            $merged['token'] = $val === '' ? null : $val;
        }

        if ($this->has('manual_code')) {
            $val = strtoupper((string) preg_replace('/[\s\-]+/', '', trim((string) $this->input('manual_code'))));
            $merged['manual_code'] = $val === '' ? null : $val;
        }

        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        return [
            'token' => ['nullable', 'string', 'max:128', 'required_without:manual_code'],
            'manual_code' => ['nullable', 'string', 'max:32', 'required_without:token'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required_without' => 'Silakan pindai QR Code atau masukkan kode manual sesi presensi.',
            'manual_code.required_without' => 'Silakan masukkan kode manual sesi presensi.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw (new ValidationException($validator))
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());
    }
}
