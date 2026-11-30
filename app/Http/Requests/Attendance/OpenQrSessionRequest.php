<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class OpenQrSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    public function rules(): array
    {
        return [
            'activity_id' => ['required', 'integer', 'exists:activities,id'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:240'],
        ];
    }

    public function messages(): array
    {
        return [
            'activity_id.required' => 'Kegiatan wajib dipilih.',
            'activity_id.exists' => 'Kegiatan yang dipilih tidak ditemukan.',
            'duration_minutes.required' => 'Durasi sesi QR wajib diisi.',
            'duration_minutes.integer' => 'Durasi sesi QR harus berupa angka menit.',
            'duration_minutes.min' => 'Durasi sesi QR minimal 5 menit.',
            'duration_minutes.max' => 'Durasi sesi QR maksimal 240 menit (4 jam).',
        ];
    }
}
