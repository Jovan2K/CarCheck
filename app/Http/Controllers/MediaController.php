<?php

namespace App\Http\Controllers;

use App\Models\UploadedMedia;
use App\Services\PublicMediaStorage;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MediaController extends Controller
{
    /**
     * Serve uploaded public media from disk or database fallback.
     */
    public function show(string $path, PublicMediaStorage $mediaStorage): Response
    {
        $cleanPath = $mediaStorage->normalizePath($path);
        abort_if($cleanPath === null, 404);

        if (Storage::disk('public')->exists($cleanPath)) {
            $bytes = Storage::disk('public')->get($cleanPath);
            $mime = Storage::disk('public')->mimeType($cleanPath) ?: 'image/jpeg';

            return response($bytes, 200, [
                'Content-Type' => $mime,
                'Cache-Control' => 'public, max-age=31536000, immutable',
            ]);
        }

        try {
            if (Schema::hasTable('uploaded_media')) {
                $record = UploadedMedia::where('path', $cleanPath)->first();

                if ($record) {
                    $binary = base64_decode($record->contents, true);

                    if ($binary !== false) {
                        try {
                            Storage::disk('public')->put($cleanPath, $binary);
                        } catch (Throwable) {
                            // Cache disk bersifat best-effort di environment serverless.
                        }

                        return response($binary, 200, [
                            'Content-Type' => $record->mime_type ?: 'image/jpeg',
                            'Cache-Control' => 'public, max-age=31536000, immutable',
                        ]);
                    }
                }
            }
        } catch (Throwable) {
            // Fallback ke 404 jika tabel tidak tersedia atau gagal dibaca.
        }

        abort(404);
    }
}
