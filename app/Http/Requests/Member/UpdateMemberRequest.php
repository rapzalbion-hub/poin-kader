<?php

namespace App\Http\Requests\Member;

use App\Enums\Gender;
use App\Enums\Organization;
use App\Http\Requests\Concerns\NormalizesAccountInput;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    use NormalizesAccountInput;

    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeAccountFields();
    }

    public function rules(): array
    {
        /** @var User|null $memberUser */
        $memberUser = $this->route('member');
        $ignoreUserId = $memberUser?->id;
        $ignoreMemberId = $memberUser?->member?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'nia' => [
                'nullable',
                'string',
                'max:50',
                $this->uniqueNiaRule($ignoreMemberId),
            ],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-z0-9._-]{3,50}$/',
                $this->uniqueUsernameRule($ignoreUserId),
            ],
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                $this->uniqueEmailRule($ignoreUserId),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/',
            ],
            'gender' => ['required', Rule::enum(Gender::class)],
            'organization' => ['required', Rule::enum(Organization::class)],
            'address' => ['nullable', 'string', 'max:1000'],
            'join_date' => ['required', 'date', 'before_or_equal:today'],
            'photo' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:min_width=100,min_height=100,max_width=4000,max_height=4000',
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap anggota wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, atau strip (3-50 karakter).',
            'email.email' => 'Format alamat email tidak valid.',
            'phone.regex' => 'Format nomor HP tidak valid (gunakan format Indonesia, contoh: 081234567890 atau +6281234567890).',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'organization.required' => 'Organisasi (IPNU/IPPNU) wajib dipilih.',
            'join_date.required' => 'Tanggal bergabung wajib diisi.',
            'join_date.before_or_equal' => 'Tanggal bergabung tidak boleh berada di masa depan.',
            'photo.mimes' => 'Foto profil harus berformat JPG, JPEG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto profil maksimal 2 MB.',
            'photo.dimensions' => 'Dimensi foto profil harus antara 100x100 hingga 4000x4000 piksel.',
            'is_active.required' => 'Status akun wajib dipilih.',
        ];
    }
}
