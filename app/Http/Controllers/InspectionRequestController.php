<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\InspectionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class InspectionRequestController extends Controller
{
    /**
     * Daftar permintaan: customer/showroom melihat miliknya, inspektur melihat tugas di kotanya.
     */
    public function index(): View|RedirectResponse
    {
        if (! $this->isInspectionRequestSchemaReady()) {
            return $this->redirectMissingSchema();
        }

        $user = Auth::user();

        if ($user->isInspector()) {
            $available = collect();

            if (filled($user->city)) {
                $available = InspectionRequest::with(['car', 'requester'])
                    ->openInCity($user->city)
                    ->orderBy('scheduled_date')
                    ->get();
            }

            $assigned = $user->assignedInspectionRequests()
                ->with(['car', 'requester', 'inspection'])
                ->latest('updated_at')
                ->get();

            return view('inspection-requests.index', [
                'isInspector' => true,
                'available' => $available,
                'assigned' => $assigned,
                'requests' => collect(),
            ]);
        }

        return view('inspection-requests.index', [
            'isInspector' => false,
            'available' => collect(),
            'assigned' => collect(),
            'requests' => $user->inspectionRequests()
                ->with(['car', 'inspector', 'inspection'])
                ->latest()
                ->get(),
        ]);
    }

    /**
     * Form pengajuan permintaan inspeksi (khusus customer / showroom).
     */
    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->isInspectionRequestSchemaReady()) {
            return $this->redirectMissingSchema();
        }

        $this->ensureRequester();

        $cars = Car::orderBy('brand')->orderBy('model')->get();
        $selectedCarId = $request->integer('car_id') ?: null;

        return view('inspection-requests.create', [
            'cars' => $cars,
            'selectedCarId' => $selectedCarId,
            'cities' => InspectionRequest::CITY_SUGGESTIONS,
            'defaultCity' => Auth::user()->city,
        ]);
    }

    /**
     * Simpan permintaan baru dan buat kode akses untuk customer.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! $this->isInspectionRequestSchemaReady()) {
            return $this->redirectMissingSchema();
        }

        $this->ensureRequester();

        $validated = $request->validate([
            'car_id' => ['required', 'integer', 'exists:cars,id'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:255'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'car_id.required' => 'Silakan pilih mobil yang akan diinspeksi.',
            'car_id.exists' => 'Mobil yang dipilih tidak terdaftar di sistem.',
            'city.required' => 'Kota lokasi inspeksi wajib diisi agar inspektur terdekat bisa ditemukan.',
            'address.required' => 'Alamat lokasi pemeriksaan wajib diisi.',
            'scheduled_date.required' => 'Jadwal inspeksi wajib diisi.',
            'scheduled_date.after_or_equal' => 'Jadwal inspeksi tidak boleh di masa lalu.',
        ]);

        $alreadyActive = InspectionRequest::active()
            ->where('requester_id', Auth::id())
            ->where('car_id', $validated['car_id'])
            ->exists();

        if ($alreadyActive) {
            return back()->withInput()->withErrors([
                'car_id' => 'Anda masih punya permintaan inspeksi yang berjalan untuk mobil ini.',
            ]);
        }

        $inspectionRequest = InspectionRequest::create([
            'car_id' => $validated['car_id'],
            'requester_id' => Auth::id(),
            'city' => trim($validated['city']),
            'address' => trim($validated['address']),
            'scheduled_date' => $validated['scheduled_date'],
            'notes' => $validated['notes'] ?? null,
            'status' => InspectionRequest::STATUS_PENDING,
            'access_code' => InspectionRequest::generateAccessCode(),
        ]);

        return redirect()->route('inspection-requests.show', $inspectionRequest)
            ->with('success', 'Permintaan inspeksi berhasil diajukan. Simpan kode akses di halaman ini dan berikan kepada inspektur saat ia tiba di lokasi.');
    }

    /**
     * Detail permintaan. Kode akses hanya tampil untuk pemohon.
     */
    public function show(InspectionRequest $inspectionRequest): View
    {
        $this->ensureCanView($inspectionRequest);
        $inspectionRequest->load(['car', 'requester', 'inspector', 'inspection']);

        return view('inspection-requests.show', [
            'inspectionRequest' => $inspectionRequest,
            'isRequester' => Auth::id() === $inspectionRequest->requester_id,
            'isAssignedInspector' => Auth::id() === $inspectionRequest->inspector_id,
        ]);
    }

    /**
     * Inspektur menerima tugas di kotanya. Hanya satu inspektur yang bisa mengambil tugas.
     */
    public function accept(InspectionRequest $inspectionRequest): RedirectResponse
    {
        $user = Auth::user();

        abort_unless(
            filled($user->city)
                && InspectionRequest::normalizeCity($user->city) === InspectionRequest::normalizeCity($inspectionRequest->city),
            403,
            'Tugas ini berada di luar kota/wilayah kerja Anda.'
        );

        $taken = InspectionRequest::query()
            ->whereKey($inspectionRequest->id)
            ->where('status', InspectionRequest::STATUS_PENDING)
            ->whereNull('inspector_id')
            ->update([
                'inspector_id' => $user->id,
                'status' => InspectionRequest::STATUS_ACCEPTED,
                'accepted_at' => now(),
                'updated_at' => now(),
            ]);

        if ($taken === 0) {
            return redirect()->route('inspection-requests.index')
                ->with('error', 'Tugas ini sudah diambil inspektur lain atau sudah dibatalkan.');
        }

        return redirect()->route('inspection-requests.show', $inspectionRequest)
            ->with('success', 'Tugas diterima. Datangi lokasi pada jadwal yang ditentukan, lalu minta kode akses dari customer.');
    }

    /**
     * Inspektur memasukkan kode akses dari customer untuk membuka sesi inspeksi.
     */
    public function verifyCode(Request $request, InspectionRequest $inspectionRequest): RedirectResponse
    {
        abort_unless(
            Auth::id() === $inspectionRequest->inspector_id,
            403,
            'Hanya inspektur yang ditugaskan yang dapat memasukkan kode akses.'
        );

        $validated = $request->validate([
            'access_code' => ['required', 'digits:6'],
        ], [
            'access_code.required' => 'Kode akses wajib diisi.',
            'access_code.digits' => 'Kode akses terdiri dari 6 digit angka.',
        ]);

        if ($inspectionRequest->isReadyForInspection()) {
            return redirect()->route('inspections.create', ['inspection_request' => $inspectionRequest->id]);
        }

        if (! $inspectionRequest->isAccepted()) {
            return back()->with('error', 'Permintaan ini tidak sedang menunggu verifikasi kode akses.');
        }

        if ($inspectionRequest->isCodeLocked()) {
            return back()->with('error', 'Kode akses terkunci karena terlalu banyak salah input. Minta customer membuat kode baru.');
        }

        if (! hash_equals($inspectionRequest->access_code, $validated['access_code'])) {
            $inspectionRequest->increment('failed_attempts');
            $remaining = max(0, InspectionRequest::MAX_FAILED_ATTEMPTS - $inspectionRequest->failed_attempts);

            return back()->withErrors([
                'access_code' => $remaining > 0
                    ? "Kode akses salah. Sisa percobaan: {$remaining}."
                    : 'Kode akses salah dan kini terkunci. Minta customer membuat kode baru.',
            ]);
        }

        $inspectionRequest->update([
            'status' => InspectionRequest::STATUS_IN_PROGRESS,
            'verified_at' => now(),
            'failed_attempts' => 0,
        ]);

        return redirect()->route('inspections.create', ['inspection_request' => $inspectionRequest->id])
            ->with('success', 'Kode akses benar. Sesi inspeksi dibuka — silakan isi checklist.');
    }

    /**
     * Customer membuat kode akses baru (misalnya kode terkunci atau bocor) sebelum inspeksi dimulai.
     */
    public function regenerateCode(InspectionRequest $inspectionRequest): RedirectResponse
    {
        abort_unless(Auth::id() === $inspectionRequest->requester_id, 403);

        if (! $inspectionRequest->canBeCancelled()) {
            return back()->with('error', 'Kode tidak bisa diganti karena inspeksi sudah dimulai atau selesai.');
        }

        $inspectionRequest->update([
            'access_code' => InspectionRequest::generateAccessCode(),
            'failed_attempts' => 0,
        ]);

        return back()->with('success', 'Kode akses baru berhasil dibuat.');
    }

    /**
     * Customer membatalkan permintaan selama inspeksi belum dimulai.
     */
    public function cancel(InspectionRequest $inspectionRequest): RedirectResponse
    {
        abort_unless(Auth::id() === $inspectionRequest->requester_id, 403);

        if (! $inspectionRequest->canBeCancelled()) {
            return back()->with('error', 'Permintaan tidak bisa dibatalkan karena inspeksi sudah dimulai atau selesai.');
        }

        $inspectionRequest->update(['status' => InspectionRequest::STATUS_CANCELLED]);

        return redirect()->route('inspection-requests.index')
            ->with('success', 'Permintaan inspeksi dibatalkan.');
    }

    /**
     * Hanya customer / showroom (bukan inspektur) yang mengajukan permintaan.
     */
    private function ensureRequester(): void
    {
        abort_if(
            Auth::user()?->isInspector(),
            403,
            'Inspektur tidak dapat mengajukan permintaan inspeksi. Gunakan halaman Tugas Inspeksi untuk mengambil tugas.'
        );
    }

    /**
     * Pemohon, inspektur yang ditugaskan, atau inspektur di kota yang sama (selama tugas masih terbuka).
     */
    private function ensureCanView(InspectionRequest $inspectionRequest): void
    {
        $user = Auth::user();

        $canView = $user->id === $inspectionRequest->requester_id
            || $user->id === $inspectionRequest->inspector_id
            || ($user->isInspector()
                && $inspectionRequest->isPending()
                && filled($user->city)
                && InspectionRequest::normalizeCity($user->city) === InspectionRequest::normalizeCity($inspectionRequest->city));

        abort_unless($canView, 403, 'Anda tidak memiliki akses ke permintaan inspeksi ini.');
    }

    /**
     * Pastikan migrasi kolom users.city dan tabel inspection_requests sudah dijalankan.
     */
    private function isInspectionRequestSchemaReady(): bool
    {
        return Schema::hasTable('inspection_requests') && Schema::hasColumn('users', 'city');
    }

    /**
     * Redirect aman dengan pesan jelas jika database belum dimigrasi untuk fitur tugas inspeksi.
     */
    private function redirectMissingSchema(): RedirectResponse
    {
        return redirect()->route('dashboard')
            ->with('error', 'Database belum dimigrasi untuk fitur Tugas Inspeksi (tabel inspection_requests belum tersedia). Jalankan migrasi terlebih dahulu melalui php artisan migrate --force atau URL /app-migrate?token=TOKEN&seed=1.');
    }
}
