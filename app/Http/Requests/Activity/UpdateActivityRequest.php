<?php

namespace App\Http\Requests\Activity;

use App\Enums\TargetOrganization;
use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        foreach (['title', 'description', 'location', 'organizer', 'start_time', 'end_time', 'quota'] as $field) {
            if ($this->has($field)) {
                $val = trim((string) $this->input($field));
                $merged[$field] = $val === '' ? null : $val;
            }
        }

        foreach (['start_time', 'end_time'] as $timeField) {
            $raw = $merged[$timeField] ?? $this->input($timeField);
            if (is_string($raw) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $raw)) {
                $merged[$timeField] = substr($raw, 0, 5);
            }
        }

        $this->merge($merged);
    }

    public function rules(): array
    {
        /** @var Activity|null $activity */
        $activity = $this->route('activity');
        $hasHistory = $activity?->hasHistory() ?? false;
        $maxDate = now()->addYears(3)->format('Y-m-d');

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'poster' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:3072',
                'dimensions:min_width=100,min_height=100,max_width=4000,max_height=4000',
            ],
            'remove_poster' => ['nullable', 'boolean'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'location' => ['required', 'string', 'max:255'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ];

        // Jika kegiatan belum punya riwayat, kategori, tanggal, dan sasaran wajib divalidasi.
        // Jika sudah punya riwayat, input disabled di form tidak dikirim browser dan nilai diambil dari DB
        // (serta ActivityService menolak jika request mencoba mengirim nilai yang berbeda dari DB).
        if (! $hasHistory) {
            $currentCategoryId = (int) ($activity?->activity_category_id ?? 0);

            $rules['activity_category_id'] = [
                'required',
                'integer',
                Rule::exists('activity_categories', 'id')->where(function ($query) use ($currentCategoryId): void {
                    $query->where('is_active', true);
                    if ($currentCategoryId > 0) {
                        $query->orWhere('id', $currentCategoryId);
                    }
                }),
            ];
            $rules['activity_date'] = ['required', 'date', 'after_or_equal:2020-01-01', "before_or_equal:{$maxDate}"];
            $rules['target_organization'] = ['required', Rule::enum(TargetOrganization::class)];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Nama kegiatan wajib diisi.',
            'title.max' => 'Nama kegiatan maksimal 255 karakter.',
            'activity_category_id.required' => 'Kategori kegiatan wajib dipilih.',
            'activity_category_id.exists' => 'Kategori kegiatan yang dipilih tidak valid atau sudah tidak aktif.',
            'description.max' => 'Deskripsi kegiatan maksimal 5000 karakter.',
            'poster.mimes' => 'Poster kegiatan harus berformat JPG, JPEG, PNG, atau WebP.',
            'poster.max' => 'Ukuran file poster maksimal 3 MB.',
            'poster.dimensions' => 'Dimensi poster harus antara 100x100 hingga 4000x4000 piksel.',
            'activity_date.required' => 'Tanggal pelaksanaan kegiatan wajib diisi.',
            'activity_date.date' => 'Format tanggal kegiatan tidak valid.',
            'activity_date.after_or_equal' => 'Tanggal kegiatan minimal tahun 2020.',
            'activity_date.before_or_equal' => 'Tanggal kegiatan terlalu jauh di masa depan (maksimal 3 tahun ke depan).',
            'start_time.required' => 'Waktu mulai wajib diisi.',
            'start_time.date_format' => 'Format waktu mulai harus JJ:MM (contoh: 19:30).',
            'end_time.date_format' => 'Format waktu selesai harus JJ:MM (contoh: 21:30).',
            'end_time.after' => 'Waktu selesai harus setelah waktu mulai (kosongkan bila kegiatan selesai melewati tengah malam).',
            'location.required' => 'Lokasi kegiatan wajib diisi.',
            'location.max' => 'Lokasi kegiatan maksimal 255 karakter.',
            'organizer.max' => 'Nama penyelenggara maksimal 255 karakter.',
            'target_organization.required' => 'Organisasi sasaran wajib dipilih.',
            'quota.integer' => 'Kuota peserta harus berupa angka bulat.',
            'quota.min' => 'Kuota peserta minimal 1 orang.',
            'quota.max' => 'Kuota peserta maksimal 10.000 orang.',
        ];
    }
}
