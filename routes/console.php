<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('carcheck:make-inspector {email} {--city= : Kota/wilayah kerja inspektur, mis. Bandung}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("User dengan email {$email} tidak ditemukan.");

        return 1;
    }

    $attributes = ['role' => 'Inspektur Independen'];

    if (filled($this->option('city'))) {
        $attributes['city'] = trim((string) $this->option('city'));
    }

    $user->update($attributes);
    $this->info("{$user->name} ({$email}) sekarang berperan sebagai Inspektur Independen.");

    if (blank($user->city)) {
        $this->warn('Kota/wilayah kerja belum diisi, inspektur belum bisa melihat tugas. Jalankan ulang dengan --city="NamaKota".');
    } else {
        $this->line("Wilayah kerja: {$user->city}");
    }

    return 0;
})->purpose('Jadikan user yang sudah terdaftar sebagai Inspektur Independen (verifikasi oleh admin)');
