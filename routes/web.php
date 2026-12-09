<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\InspectionItemController;
use App\Http\Controllers\InspectionRequestController;
use App\Http\Controllers\MediaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// Interactive Dashboard & Landing
Route::get('/', [DashboardController::class, 'index'])->name('home');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Session Authentication (PRD Section 2.2.A)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Panel Admin: Kelola Pengguna & Pendaftaran Akun Inspektur Independen
Route::middleware('admin')->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.update-role');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
});

// CRUD Data Kendaraan & Dynamic Slug Report URI (PRD Section 2.2.A & 2.2.E)
Route::get('/cars/{slug}/report', [CarController::class, 'reportBySlug'])->name('cars.report');
// Tambah, edit & hapus mobil khusus Showroom / Dealer (didaftarkan sebelum cars/{car} agar /cars/create tidak bentrok)
Route::middleware('dealer')->group(function (): void {
    Route::resource('cars', CarController::class)->except(['index', 'show']);
});
Route::resource('cars', CarController::class)->only(['index', 'show']);

// CRUD Sesi Inspeksi, Dynamic Report URI & Print/Export PDF (PRD Section 2.2.A, 2.2.B, 2.2.E & 2.3)
Route::get('/inspections', [InspectionController::class, 'index'])->name('inspections.index');
Route::get('/inspections/{inspection}/print', [InspectionController::class, 'print'])->name('inspections.print');

// Permintaan Inspeksi: customer/showroom mengajukan, inspektur di kota yang sama mengambil tugas,
// lalu membuka sesi inspeksi di lokasi dengan kode akses dari customer.
Route::middleware('auth')->prefix('inspection-requests')->name('inspection-requests.')->group(function (): void {
    Route::get('/', [InspectionRequestController::class, 'index'])->name('index');
    Route::get('/create', [InspectionRequestController::class, 'create'])->name('create');
    Route::post('/', [InspectionRequestController::class, 'store'])->name('store');
    Route::get('/{inspectionRequest}', [InspectionRequestController::class, 'show'])->name('show');
    Route::post('/{inspectionRequest}/regenerate-code', [InspectionRequestController::class, 'regenerateCode'])->name('regenerate-code');
    Route::post('/{inspectionRequest}/cancel', [InspectionRequestController::class, 'cancel'])->name('cancel');

    Route::middleware('inspector')->group(function (): void {
        Route::post('/{inspectionRequest}/accept', [InspectionRequestController::class, 'accept'])->name('accept');
        Route::post('/{inspectionRequest}/verify', [InspectionRequestController::class, 'verifyCode'])->name('verify');
    });
});

// Fitur Khusus Inspektur Independen (Wajib Login & Peran Inspektur)
Route::middleware('inspector')->group(function (): void {
    Route::get('/inspections/create', [InspectionController::class, 'create'])->name('inspections.create');
    Route::post('/inspections', [InspectionController::class, 'store'])->name('inspections.store');
    Route::get('/inspections/{inspection}/edit', [InspectionController::class, 'edit'])->name('inspections.edit');
    Route::put('/inspections/{inspection}', [InspectionController::class, 'update'])->name('inspections.update');
    Route::delete('/inspections/{inspection}', [InspectionController::class, 'destroy'])->name('inspections.destroy');

    // Granular CRUD for Inspection Items (Checklist Temuan Komponen)
    Route::post('/inspections/{inspection}/items', [InspectionItemController::class, 'store'])->name('inspections.items.store');
    Route::put('/inspections/{inspection}/items/{item}', [InspectionItemController::class, 'update'])->name('inspections.items.update');
    Route::delete('/inspections/{inspection}/items/{item}', [InspectionItemController::class, 'destroy'])->name('inspections.items.destroy');
});

Route::get('/inspections/{inspection}', [InspectionController::class, 'show'])->name('inspections.show');

// Komparator Unit Side-by-Side (PRD Section 2.3)
Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');

// Sajikan media unggahan publik secara persisten (disk + fallback database tanpa perlu storage:link)
Route::get('/storage/{path}', [MediaController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.serve');

// Optional cloud deployment helper to run migrations & seeds via browser if needed
// Helper migrasi untuk hosting tanpa terminal.
// Nonaktif (404) jika APP_MIGRATE_TOKEN di .env kosong, dan wajib menyertakan ?token=... yang benar.
// Contoh: /app-migrate?token=TOKEN_KAMU  atau  /app-migrate?token=TOKEN_KAMU&seed=1
Route::get('/app-migrate', function (Request $request) {
    $token = (string) config('app.migrate_token');

    abort_if($token === '', 404);
    abort_unless(hash_equals($token, (string) $request->query('token')), 403, 'Token migrasi tidak valid.');

    try {
        Artisan::call('migrate', ['--force' => true]);
        $migrateOutput = Artisan::output();

        // Seeder hanya dijalankan jika diminta dengan &seed=1
        $seedOutput = null;
        if ($request->boolean('seed')) {
            Artisan::call('db:seed', ['--force' => true]);
            $seedOutput = Artisan::output();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Migrasi berhasil dijalankan.',
            'migrate' => $migrateOutput,
            'seed' => $seedOutput,
        ]);
    } catch (Throwable $e) {
        report($e);

        return response()->json([
            'status' => 'error',
            'message' => 'Migrasi gagal. Periksa storage/logs/laravel.log.',
        ], 500);
    }
})->name('app.migrate');
