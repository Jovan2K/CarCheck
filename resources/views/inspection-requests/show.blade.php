<x-layout title="Detail Permintaan Inspeksi">
    <div class="max-w-3xl mx-auto">
        <a href="{{ route('inspection-requests.index') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">&larr; Kembali</a>

        <div class="flex flex-wrap items-center gap-3 mt-2 mb-6">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $inspectionRequest->car?->fullName() ?? 'Unit tidak ditemukan' }}</h1>
            <x-request-status-badge :request="$inspectionRequest" class="text-xs" />
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 shadow-2xs mb-6">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Plat Nomor</dt><dd class="font-mono font-bold text-slate-900">{{ $inspectionRequest->car?->license_plate ?? '-' }}</dd></div>
                <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Jadwal</dt><dd class="font-bold text-slate-900">{{ $inspectionRequest->scheduled_date?->translatedFormat('d F Y') ?? '-' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Lokasi</dt><dd class="font-bold text-slate-900">{{ $inspectionRequest->address }}, {{ $inspectionRequest->city }}</dd></div>
                <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Customer</dt><dd class="font-bold text-slate-900">{{ $inspectionRequest->requester?->name ?? '-' }}</dd></div>
                <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Inspektur</dt><dd class="font-bold text-slate-900">{{ $inspectionRequest->inspector?->name ?? 'Belum ada yang mengambil' }}</dd></div>
                @if ($inspectionRequest->notes)
                    <div class="sm:col-span-2"><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Catatan</dt><dd class="text-slate-700">{{ $inspectionRequest->notes }}</dd></div>
                @endif
            </dl>
        </div>

        {{-- Customer: kode akses --}}
        @if ($isRequester && $inspectionRequest->canBeCancelled())
            <div class="rounded-2xl bg-gradient-to-br from-brand-900 to-brand-700 text-white p-4 sm:p-6 shadow-lg mb-6">
                <p class="text-[11px] font-bold uppercase tracking-widest text-brand-200">Kode Akses Inspeksi</p>
                <p class="text-3xl sm:text-5xl font-mono font-extrabold tracking-[0.22em] sm:tracking-[0.35em] mt-2">{{ $inspectionRequest->access_code }}</p>
                <p class="text-xs text-brand-100 mt-3">
                    Berikan kode ini kepada inspektur <strong>hanya setelah ia tiba di lokasi</strong>. Tanpa kode ini, inspektur tidak dapat membuka formulir inspeksi.
                </p>
                @if ($inspectionRequest->isCodeLocked())
                    <p class="text-xs font-bold text-amber-300 mt-2">Kode terkunci karena terlalu banyak salah input. Buat kode baru.</p>
                @endif
                <form action="{{ route('inspection-requests.regenerate-code', $inspectionRequest) }}" method="POST" class="mt-4">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold cursor-pointer border border-white/20">Buat Kode Baru</button>
                </form>
            </div>
        @endif

        {{-- Inspektur: terima tugas --}}
        @if (auth()->user()->isInspector() && $inspectionRequest->isPending() && ! $isRequester)
            <form action="{{ route('inspection-requests.accept', $inspectionRequest) }}" method="POST" class="mb-6">
                @csrf
                <button type="submit" class="w-full py-3 rounded-xl bg-brand-600 text-white font-bold text-sm cursor-pointer">Terima Tugas Ini</button>
            </form>
        @endif

        {{-- Inspektur: masukkan kode akses --}}
        @if ($isAssignedInspector && $inspectionRequest->isAccepted())
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 shadow-2xs mb-6">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-900">Buka Sesi Inspeksi</h2>
                <p class="text-xs text-slate-500 mt-1 mb-4">
                    Setelah tiba di lokasi, minta kode akses 6 digit dari customer. Kode yang benar membuktikan Anda bertemu customer dan membuka formulir inspeksi.
                </p>
                <form action="{{ route('inspection-requests.verify', $inspectionRequest) }}" method="POST" class="flex flex-col sm:flex-row gap-3">
                    @csrf
                    <input type="text" name="access_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" required placeholder="000000"
                           @disabled($inspectionRequest->isCodeLocked())
                           class="w-full flex-1 rounded-xl border border-slate-300 px-4 py-3 text-center font-mono text-xl sm:text-2xl tracking-[0.28em] sm:tracking-[0.4em] outline-none">
                    <button type="submit" @disabled($inspectionRequest->isCodeLocked())
                            class="px-6 py-3 rounded-xl bg-brand-600 text-white font-bold text-sm cursor-pointer">Verifikasi Kode</button>
                </form>
                @if ($inspectionRequest->isCodeLocked())
                    <p class="text-xs font-bold text-red-600 mt-3">Kode terkunci. Minta customer membuat kode baru dari halaman permintaannya.</p>
                @endif
            </div>
        @endif

        @if ($isAssignedInspector && $inspectionRequest->isReadyForInspection())
            <a href="{{ route('inspections.create', ['inspection_request' => $inspectionRequest->id]) }}"
               class="block text-center w-full py-3 rounded-xl bg-brand-600 text-white font-bold text-sm mb-6">Lanjutkan ke Formulir Inspeksi</a>
        @endif

        @if ($inspectionRequest->inspection)
            <a href="{{ route('inspections.show', $inspectionRequest->inspection) }}"
               class="block text-center w-full py-3 rounded-xl bg-brand-600 text-white font-bold text-sm mb-6">Lihat Laporan Inspeksi</a>
        @endif

        @if ($isRequester && $inspectionRequest->canBeCancelled())
            <form action="{{ route('inspection-requests.cancel', $inspectionRequest) }}" method="POST" onsubmit="return confirm('Batalkan permintaan inspeksi ini?')">
                @csrf
                <button type="submit" class="text-xs font-bold text-slate-500 hover:text-red-600 cursor-pointer">Batalkan Permintaan</button>
            </form>
        @endif
    </div>
</x-layout>
