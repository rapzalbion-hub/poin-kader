<?php

namespace App\Http\Requests\Admin;

use App\Enums\Gender;
use App\Enums\Organization;
use App\Http\Requests\Concerns\NormalizesAccountInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StorePengurusRequest extends FormRequest
{
    use NormalizesAccountInput;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeAccountFields();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-z0-9._-]{3,50}$/',
                $this->uniqueUsernameRule(),
            ],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                $this->uniqueEmailRule(),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/',
            ],
            'position' => ['required', 'string', 'max:100'],
            'organization' => ['required', Rule::enum(Organization::class)],
            'gender' => ['required', Rule::enum(Gender::class)],
            'join_date' => ['required', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:1000'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap pengurus wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, atau strip (3-50 karakter).',
            'email.email' => 'Format alamat email tidak valid.',
            'phone.regex' => 'Format nomor HP tidak valid (gunakan format Indonesia, contoh: 081234567890 atau +6281234567890).',
            'position.required' => 'Jabatan kepengurusan wajib diisi.',
            'organization.required' => 'Organisasi (IPNU/IPPNU) wajib dipilih.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'join_date.required' => 'Tanggal bergabung wajib diisi.',
            'join_date.before_or_equal' => 'Tanggal bergabung tidak boleh berada di masa depan.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'is_active.required' => 'Status akun wajib dipilih.',
        ];
    }
}
