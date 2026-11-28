<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\Concerns\NormalizesAccountInput;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class UpdateProfileRequest extends FormRequest
{
    use NormalizesAccountInput;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeAccountFields();
    }

    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $currentEmail = strtolower(trim((string) ($user->email ?? '')));
        $newEmail = strtolower(trim((string) ($this->input('email') ?? '')));
        $emailChanged = $currentEmail !== $newEmail;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                $this->uniqueEmailRule($user->id),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/',
            ],
            'address' => ['nullable', 'string', 'max:1000'],
        ];

        if ($emailChanged) {
            $rules['current_password'] = [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (! Hash::check((string) $value, $user->password)) {
                        $fail('Kata sandi saat ini tidak sesuai untuk mengubah alamat email.');
                    }
                },
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'phone.regex' => 'Format nomor HP tidak valid (gunakan format Indonesia, contoh: 081234567890 atau +6281234567890).',
            'current_password.required' => 'Kata sandi saat ini wajib diisi ketika Anda mengubah alamat email.',
        ];
    }
}
