<?php

namespace App\Services;

use finfo;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ActivityPosterService
{
    public const MAX_DIMENSION = 4000;

    public const MIN_DIMENSION = 100;

    public const MAX_PIXELS = 12_000_000; // 12 Megapiksel

    public const TARGET_MAX_SIZE = 1280;

    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Memvalidasi isi biner poster (finfo + getimagesize sebelum decode GD),
     * me-resize sisi terpanjang maks 1280px, membuang metadata EXIF,
     * dan menyimpan ke disk 'public' folder activity-posters dengan nama UUID.
     */
    public function storeProcessedPoster(UploadedFile $file, string $fieldName = 'poster'): string
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_readable($realPath)) {
            throw ValidationException::withMessages([
                $fieldName => ['File poster tidak dapat dibaca.'],
            ]);
        }

        // 1. Cek MIME nyata dari isi file menggunakan finfo (SVG ditolak)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($realPath);

        if (! in_array($detectedMime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                $fieldName => ['Format poster harus berupa JPG, PNG, atau WebP yang valid.'],
            ]);
        }

        // 2. Cek dimensi & tipe gambar dengan getimagesize SEBELUM decode GD (cegah kehabisan memori)
        $imageInfo = @getimagesize($realPath);
        if ($imageInfo === false || ! isset($imageInfo[0], $imageInfo[1], $imageInfo[2])) {
            throw ValidationException::withMessages([
                $fieldName => ['File yang diunggah bukan gambar yang valid.'],
            ]);
        }

        [$width, $height, $imageType] = $imageInfo;

        $allowedImageTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        if (! in_array($imageType, $allowedImageTypes, true)) {
            throw ValidationException::withMessages([
                $fieldName => ['Format poster harus berupa JPG, PNG, atau WebP.'],
            ]);
        }

        if ($width < self::MIN_DIMENSION || $height < self::MIN_DIMENSION) {
            throw ValidationException::withMessages([
                $fieldName => ['Dimensi poster terlalu kecil (minimal 100x100 piksel).'],
            ]);
        }

        if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            throw ValidationException::withMessages([
                $fieldName => ['Dimensi poster terlalu besar (maksimal 4000x4000 piksel).'],
            ]);
        }

        if (($width * $height) > self::MAX_PIXELS) {
            throw ValidationException::withMessages([
                $fieldName => ['Resolusi poster melebihi batas maksimal 12 megapiksel.'],
            ]);
        }

        // 3. Decode dengan GD sesuai tipe nyata
        $sourceImage = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
            default => false,
        };

        if (! ($sourceImage instanceof GdImage)) {
            throw ValidationException::withMessages([
                $fieldName => ['Gagal memproses gambar poster. Pastikan file tidak rusak.'],
            ]);
        }

        // 4. Koreksi orientasi EXIF khusus JPEG (dibungkus pengaman)
        if ($imageType === IMAGETYPE_JPEG) {
            $sourceImage = $this->applyExifOrientation($sourceImage, $realPath);
            $width = imagesx($sourceImage);
            $height = imagesy($sourceImage);
        }

        // 5. Hitung ukuran target (sisi terpanjang maks 1280px, tanpa memperbesar gambar kecil)
        $scale = min(1.0, self::TARGET_MAX_SIZE / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $useWebp = function_exists('imagewebp');
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        if (! ($canvas instanceof GdImage)) {
            imagedestroy($sourceImage);
            throw ValidationException::withMessages([
                $fieldName => ['Gagal menyiapkan kanvas pemrosesan poster.'],
            ]);
        }

        if ($useWebp) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
        } else {
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $white);
        }

        imagecopyresampled(
            $canvas,
            $sourceImage,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $width,
            $height
        );

        imagedestroy($sourceImage);

        // 6. Render ke buffer memori lalu tulis ke disk 'public' dengan nama UUID
        ob_start();
        $encodedOk = $useWebp
            ? imagewebp($canvas, null, 85)
            : imagejpeg($canvas, null, 86);
        $binaryData = ob_get_clean();
        imagedestroy($canvas);

        if (! $encodedOk || ! is_string($binaryData) || $binaryData === '') {
            throw ValidationException::withMessages([
                $fieldName => ['Gagal menyimpan hasil pemrosesan poster.'],
            ]);
        }

        $extension = $useWebp ? 'webp' : 'jpg';
        $relativePath = 'activity-posters/'.Str::uuid()->toString().'.'.$extension;

        $saved = Storage::disk('public')->put($relativePath, $binaryData);
        if (! $saved) {
            throw ValidationException::withMessages([
                $fieldName => ['Gagal menulis file poster ke penyimpanan.'],
            ]);
        }

        return $relativePath;
    }

    public function deletePoster(?string $path): void
    {
        if ($path === null || trim($path) === '') {
            return;
        }

        try {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        } catch (\Throwable) {
            // Abaikan kegagalan hapus file lama agar tidak menggagalkan transaksi utama
        }
    }

    private function applyExifOrientation(GdImage $image, string $filePath): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        try {
            $exif = @exif_read_data($filePath);
            $orientation = isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;

            $rotated = match ($orientation) {
                3 => @imagerotate($image, 180, 0),
                6 => @imagerotate($image, -90, 0),
                8 => @imagerotate($image, 90, 0),
                default => false,
            };

            if ($rotated instanceof GdImage) {
                imagedestroy($image);

                return $rotated;
            }
        } catch (\Throwable) {
            // Abaikan error EXIF yang korup
        }

        return $image;
    }
}
