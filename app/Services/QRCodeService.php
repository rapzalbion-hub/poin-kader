<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\AppSetting;
use App\Models\QrAttendanceSession;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Layanan pembuatan, pencocokan, dan pengelolaan sesi QR Code & Kode Manual Presensi.
 *
 * CATATAN KEAMANAN PENTING:
 * - `token_encrypted` dan `manual_code_encrypted` dienkripsi menggunakan `APP_KEY`.
 * - `manual_code_hash` dihitung menggunakan HMAC-SHA256 dengan kunci turunan dari `APP_KEY`.
 * - Mengganti nilai `APP_KEY` di `.env` akan membuat kode manual dan token terenkripsi
 *   dari sesi QR lama tidak lagi valid / tidak dapat didekripsi.
 */
class QRCodeService
{
    public const MANUAL_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public const TOKEN_REGEX = '/^[A-Za-z0-9_-]{43}$/';

    public const MANUAL_CODE_REGEX = '/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/';

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function defaultDurationMinutes(): int
    {
        $raw = (int) AppSetting::getValue('attendance.default_qr_minutes', 30);

        return max(5, min(240, $raw > 0 ? $raw : 30));
    }

    /**
     * Buat token acak 32 byte (random_bytes) yang dikodekan sebagai Base64URL (43 karakter).
     */
    public function generateRawToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public function isValidTokenFormat(string $token): bool
    {
        return (bool) preg_match(self::TOKEN_REGEX, $token);
    }

    public function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Buat kode manual 8 karakter dari alfabet tanpa karakter ambigu (0/O/1/I/L).
     */
    public function generateRawManualCode(): string
    {
        $alphabet = self::MANUAL_CODE_ALPHABET;
        $maxIdx = strlen($alphabet) - 1;
        $code = '';

        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, $maxIdx)];
        }

        return $code;
    }

    /**
     * Normalisasi input kode manual: huruf besar, buang spasi dan strip.
     */
    public function normalizeManualCode(string $input): string
    {
        return strtoupper((string) preg_replace('/[\s\-]+/', '', trim($input)));
    }

    public function isValidManualCodeFormat(string $normalizedCode): bool
    {
        return (bool) preg_match(self::MANUAL_CODE_REGEX, $normalizedCode);
    }

    public function formatManualCodeForDisplay(string $normalizedCode): string
    {
        $clean = $this->normalizeManualCode($normalizedCode);
        if (strlen($clean) === 8) {
            return substr($clean, 0, 4).'-'.substr($clean, 4, 4);
        }

        return $clean;
    }

    public function hashManualCode(string $normalizedCode): string
    {
        return hash_hmac('sha256', $normalizedCode, $this->deriveHmacKey());
    }

    /**
     * Cari sesi QR berdasarkan token Base64URL (memvalidasi regex terlebih dahulu
     * dan membandingkan hash di PHP dengan hash_equals).
     */
    public function findSessionByToken(string $rawToken): ?QrAttendanceSession
    {
        $trimmed = trim($rawToken);
        if (! $this->isValidTokenFormat($trimmed)) {
            return null;
        }

        $expectedHash = $this->hashToken($trimmed);

        $session = QrAttendanceSession::query()
            ->with('activity.category')
            ->where('token_hash', $expectedHash)
            ->first();

        if ($session === null || ! hash_equals((string) $session->token_hash, $expectedHash)) {
            return null;
        }

        return $session;
    }

    /**
     * Cari sesi QR berdasarkan kode manual (normalisasi + validasi regex + hash_equals).
     */
    public function findSessionByManualCode(string $rawCode): ?QrAttendanceSession
    {
        $normalized = $this->normalizeManualCode($rawCode);
        if (! $this->isValidManualCodeFormat($normalized)) {
            return null;
        }

        $expectedHash = $this->hashManualCode($normalized);

        $session = QrAttendanceSession::query()
            ->with('activity.category')
            ->where('manual_code_hash', $expectedHash)
            ->first();

        if ($session === null || ! hash_equals((string) $session->manual_code_hash, $expectedHash)) {
            return null;
        }

        return $session;
    }

    /**
     * Buka sesi QR baru untuk kegiatan dalam DB::transaction dengan lockForUpdate pada baris activity.
     */
    public function openSession(
        int $activityId,
        int $durationMinutes,
        User $actor,
        Request $request,
    ): QrAttendanceSession {
        $durationMinutes = max(5, min(240, $durationMinutes));

        return DB::transaction(function () use ($activityId, $durationMinutes, $actor, $request): QrAttendanceSession {
            /** @var Activity|null $activity */
            $activity = Activity::query()
                ->whereKey($activityId)
                ->lockForUpdate()
                ->first();

            if ($activity === null) {
                throw ValidationException::withMessages([
                    'activity_id' => ['Kegiatan tidak ditemukan.'],
                ]);
            }

            if (! in_array($activity->status, [ActivityStatus::Published, ActivityStatus::Ongoing], true)) {
                throw ValidationException::withMessages([
                    'activity_id' => ['Sesi QR hanya dapat dibuka untuk kegiatan berstatus Dipublikasikan atau Sedang Berlangsung.'],
                ]);
            }

            $today = now()->toDateString();
            if ($activity->activity_date?->format('Y-m-d') !== $today) {
                throw ValidationException::withMessages([
                    'activity_id' => ['Sesi QR hanya dapat dibuka pada hari pelaksanaan kegiatan (hari ini).'],
                ]);
            }

            $hasOpenSession = QrAttendanceSession::query()
                ->where('activity_id', $activity->id)
                ->open()
                ->exists();

            if ($hasOpenSession) {
                throw ValidationException::withMessages([
                    'activity_id' => ['Kegiatan ini sudah memiliki sesi QR yang sedang terbuka. Tutup sesi tersebut terlebih dahulu jika ingin membuat sesi baru.'],
                ]);
            }

            // Buat pasangan token & kode manual yang unik global
            [$rawToken, $tokenHash] = $this->generateUniqueTokenPair();
            [$rawManualCode, $manualCodeHash] = $this->generateUniqueManualCodePair();

            $opensAt = now();
            $expiresAt = $opensAt->copy()->addMinutes($durationMinutes);

            $session = QrAttendanceSession::create([
                'activity_id' => $activity->id,
                'token_hash' => $tokenHash,
                'token_encrypted' => $rawToken,
                'manual_code_hash' => $manualCodeHash,
                'manual_code_encrypted' => $rawManualCode,
                'opens_at' => $opensAt,
                'expires_at' => $expiresAt,
                'closed_at' => null,
                'created_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                action: 'sesi_qr_dibuka',
                user: $actor,
                description: "Membuka sesi QR presensi untuk kegiatan '{$activity->title}' selama {$durationMinutes} menit.",
                auditableType: QrAttendanceSession::class,
                auditableId: $session->id,
                newValues: [
                    'activity_id' => $activity->id,
                    'duration_minutes' => $durationMinutes,
                    'opens_at' => $opensAt->format('Y-m-d H:i:s'),
                    'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
                ],
                request: $request,
            );

            return $session;
        });
    }

    /**
     * Tutup sesi QR secara idempoten.
     */
    public function closeSession(QrAttendanceSession $session, User $actor, Request $request): QrAttendanceSession
    {
        return DB::transaction(function () use ($session, $actor, $request): QrAttendanceSession {
            /** @var QrAttendanceSession $locked */
            $locked = QrAttendanceSession::query()
                ->with('activity')
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->closed_at !== null) {
                return $locked;
            }

            $closedAt = now();
            $locked->closed_at = $closedAt;
            $locked->save();

            $activityTitle = $locked->activity?->title ?? "#{$locked->activity_id}";

            $this->auditLogService->record(
                action: 'sesi_qr_ditutup',
                user: $actor,
                description: "Menutup sesi QR presensi untuk kegiatan '{$activityTitle}'.",
                auditableType: QrAttendanceSession::class,
                auditableId: $locked->id,
                oldValues: ['closed_at' => null],
                newValues: ['closed_at' => $closedAt->format('Y-m-d H:i:s')],
                request: $request,
            );

            return $locked;
        });
    }

    /**
     * Tutup semua sesi QR yang masih memiliki closed_at = null dan masih aktif pada suatu kegiatan
     * (dipanggil saat kegiatan dipindahkan ke completed atau cancelled).
     */
    public function closeOpenSessionsForActivity(int $activityId): int
    {
        $now = now();

        return QrAttendanceSession::query()
            ->where('activity_id', $activityId)
            ->whereNull('closed_at')
            ->where('expires_at', '>', $now)
            ->update(['closed_at' => $now]);
    }

    /**
     * Dekripsi token & kode manual serta render SVG QR Code inline untuk halaman tampil sesi QR.
     * Menangani DecryptException dengan aman jika APP_KEY berubah.
     *
     * @return array{decryption_ok: bool, qr_svg: ?string, manual_code_display: ?string}
     */
    public function buildDisplayPayload(QrAttendanceSession $session): array
    {
        try {
            $rawToken = (string) $session->token_encrypted;
            $rawManualCode = (string) $session->manual_code_encrypted;
        } catch (DecryptException) {
            return [
                'decryption_ok' => false,
                'qr_svg' => null,
                'manual_code_display' => null,
            ];
        }

        if (! $this->isValidTokenFormat($rawToken) || ! $this->isValidManualCodeFormat($rawManualCode)) {
            return [
                'decryption_ok' => false,
                'qr_svg' => null,
                'manual_code_display' => null,
            ];
        }

        $entryUrl = $this->buildAttendanceEntryUrl($rawToken);
        $renderer = new ImageRenderer(
            new RendererStyle(300, 2),
            new SvgImageBackEnd
        );
        $writer = new Writer($renderer);
        $svg = $writer->writeString($entryUrl);

        return [
            'decryption_ok' => true,
            'qr_svg' => $svg,
            'manual_code_display' => $this->formatManualCodeForDisplay($rawManualCode),
        ];
    }

    /**
     * Bentuk URL absolut untuk isi QR Code berbasis config('app.url').
     */
    public function buildAttendanceEntryUrl(string $rawToken): string
    {
        $baseUrl = rtrim((string) config('app.url', url('/')), '/');
        $relativePath = route('attendance.entry', ['t' => $rawToken], false);

        return $baseUrl.$relativePath;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function generateUniqueTokenPair(): array
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $raw = $this->generateRawToken();
            $hash = $this->hashToken($raw);

            if (! QrAttendanceSession::query()->where('token_hash', $hash)->exists()) {
                return [$raw, $hash];
            }
        }

        throw new \RuntimeException('Gagal membuat token sesi QR yang unik.');
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function generateUniqueManualCodePair(): array
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $raw = $this->generateRawManualCode();
            $hash = $this->hashManualCode($raw);

            if (! QrAttendanceSession::query()->where('manual_code_hash', $hash)->exists()) {
                return [$raw, $hash];
            }
        }

        throw new \RuntimeException('Gagal membuat kode manual sesi QR yang unik.');
    }

    /**
     * Satu-satunya tempat penurunan kunci HMAC dari APP_KEY untuk manual_code_hash.
     */
    private function deriveHmacKey(): string
    {
        $appKey = (string) config('app.key', '');
        if (str_starts_with($appKey, 'base64:')) {
            $decoded = base64_decode(substr($appKey, 7), true);
            if ($decoded !== false) {
                $appKey = $decoded;
            }
        }

        return hash_hmac('sha256', 'poin-kader:qr-manual-code-v1', $appKey);
    }
}
