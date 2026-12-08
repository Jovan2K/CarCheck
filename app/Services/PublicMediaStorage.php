<?php

namespace App\Services;

use App\Models\UploadedMedia;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PublicMediaStorage
{
    /**
     * Folder prefixes allowed to be served publicly through /storage/{path}.
     *
     * @var list<string>
     */
    public const ALLOWED_PREFIXES = ['cars/', 'inspection-items/'];

    private const MAX_IMAGE_DIMENSION = 1280;

    private const OPTIMIZE_SIZE_THRESHOLD = 358400; // 350 KB

    /**
     * Store an uploaded image to the public disk and persist it to uploaded_media.
     */
    public function store(UploadedFile $file, string $directory): string
    {
        $path = $file->store(trim($directory, '/'), 'public');
        $mimeType = $file->getMimeType() ?: 'image/jpeg';
        $binary = $this->readStoredBinary($file, $path);

        if ($binary !== null && $binary !== '') {
            $optimized = $this->optimizeImageIfLarge($binary, $mimeType);
            if ($optimized !== null && $optimized !== $binary) {
                $binary = $optimized;
                Storage::disk('public')->put($path, $binary);
            }

            $this->persistToDatabase($path, $mimeType, $binary);
        }

        return $path;
    }

    /**
     * Delete media from both the public disk and database fallback table.
     */
    public function delete(?string $path): void
    {
        $cleanPath = $this->normalizePath((string) $path);
        if ($cleanPath === null) {
            if (filled($path)) {
                Storage::disk('public')->delete(ltrim((string) $path, '/'));
            }

            return;
        }

        Storage::disk('public')->delete($cleanPath);

        try {
            if (Schema::hasTable('uploaded_media')) {
                UploadedMedia::where('path', $cleanPath)->delete();
            }
        } catch (Throwable) {
            // Abaikan jika tabel belum tersedia.
        }
    }

    /**
     * Validate and normalize a requested relative media path.
     */
    public function normalizePath(string $path): ?string
    {
        if ($path === '' || str_contains($path, "\0")) {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        if ($normalized === '' || str_contains($normalized, '..')) {
            return null;
        }

        foreach (self::ALLOWED_PREFIXES as $prefix) {
            if (str_starts_with($normalized, $prefix)) {
                return $normalized;
            }
        }

        return null;
    }

    private function readStoredBinary(UploadedFile $file, string $path): ?string
    {
        try {
            $diskBinary = Storage::disk('public')->get($path);
            if (is_string($diskBinary) && $diskBinary !== '') {
                return $diskBinary;
            }
        } catch (Throwable) {
            // Fallback ke path sementara file unggahan.
        }

        $realPath = $file->getRealPath();
        if (is_string($realPath) && is_file($realPath)) {
            $contents = file_get_contents($realPath);

            return is_string($contents) ? $contents : null;
        }

        return null;
    }

    private function optimizeImageIfLarge(string $binary, string $mimeType): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        if (! in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $info = @getimagesizefromstring($binary);
        if (! is_array($info)) {
            return null;
        }

        [$width, $height] = $info;
        $needsResize = $width > self::MAX_IMAGE_DIMENSION || $height > self::MAX_IMAGE_DIMENSION;
        $needsCompress = strlen($binary) > self::OPTIMIZE_SIZE_THRESHOLD;

        if (! $needsResize && ! $needsCompress) {
            return null;
        }

        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            return null;
        }

        $targetWidth = $width;
        $targetHeight = $height;

        if ($needsResize) {
            $scale = min(self::MAX_IMAGE_DIMENSION / max(1, $width), self::MAX_IMAGE_DIMENSION / max(1, $height));
            $targetWidth = max(1, (int) round($width * $scale));
            $targetHeight = max(1, (int) round($height * $scale));
        }

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        if ($canvas === false) {
            imagedestroy($source);

            return null;
        }

        if (in_array($mimeType, ['image/png', 'image/webp'], true)) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            if ($transparent !== false) {
                imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
            }
        }

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        $encoded = match ($mimeType) {
            'image/png' => imagepng($canvas, null, 6),
            'image/webp' => function_exists('imagewebp') ? imagewebp($canvas, null, 82) : imagejpeg($canvas, null, 82),
            default => imagejpeg($canvas, null, 82),
        };
        $output = ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        if (! $encoded || ! is_string($output) || $output === '') {
            return null;
        }

        return strlen($output) < strlen($binary) || $needsResize ? $output : null;
    }

    private function persistToDatabase(string $path, string $mimeType, string $binary): void
    {
        try {
            $this->ensureTableExists();

            UploadedMedia::updateOrCreate(
                ['path' => $path],
                [
                    'mime_type' => $mimeType,
                    'size' => strlen($binary),
                    'contents' => base64_encode($binary),
                ]
            );
        } catch (Throwable) {
            // Biarkan penyimpanan disk tetap berhasil meskipun tabel DB gagal ditulis.
        }
    }

    private function ensureTableExists(): void
    {
        if (Schema::hasTable('uploaded_media')) {
            return;
        }

        Schema::create('uploaded_media', function (Blueprint $table) {
            $table->id();
            $table->string('path', 255)->unique();
            $table->string('mime_type', 100);
            $table->unsignedInteger('size')->default(0);
            $table->longText('contents');
            $table->timestamps();
        });
    }
}
