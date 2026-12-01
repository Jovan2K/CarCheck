<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('carcheck:make-inspector {email}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("User dengan email {$email} tidak ditemukan.");

        return 1;
    }

    $user->update(['role' => 'Inspektur Independen']);
    $this->info("{$user->name} ({$email}) sekarang berperan sebagai Inspektur Independen.");

    return 0;
})->purpose('Jadikan user yang sudah terdaftar sebagai Inspektur Independen (verifikasi oleh admin)');
