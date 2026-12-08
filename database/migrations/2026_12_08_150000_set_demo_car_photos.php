<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Pasang foto bawaan (public/images/cars) pada mobil demo yang belum punya foto,
     * agar database yang sudah berjalan (mis. di hosting) ikut berfoto tanpa menjalankan seeder.
     */
    public function up(): void
    {
        $photos = [
            'B 2590 XTR' => 'images/cars/nissan.jpg',
            'AD 1028 ZNX' => 'images/cars/zenix.jpg',
            'B 1998 CVC' => 'images/cars/civic.jpg',
            'B 8821 PJR' => 'images/cars/pajero.jpg',
        ];

        foreach ($photos as $plate => $path) {
            DB::table('cars')
                ->where('license_plate', $plate)
                ->where(function ($q) {
                    $q->whereNull('photo_url')->orWhere('photo_url', '');
                })
                ->update(['photo_url' => $path]);
        }
    }

    public function down(): void
    {
        // Tidak ada yang perlu dikembalikan.
    }
};
