<x-layout :title="'Profil & Riwayat Inspeksi — ' . $car->fullName()">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('cars.index') }}" class="hover:text-brand-600 font-semibold">Data Mobil</a>
                <span>/</span>
                <span>{{ $car->license_plate }}</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $car->fullName() }}</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if (auth()->user()?->isInspector())
                <a href="{{ route('inspection-requests.index') }}"
                   class="px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold shadow-xs transition">
                    Tugas Inspeksi Saya
                </a>
            @elseif (auth()->check())
                <a href="{{ route('inspection-requests.create', ['car_id' => $car->id]) }}"
                   class="px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold shadow-xs transition">
                    + Ajukan Inspeksi
                </a>
            @endif
            @if (auth()->user()?->canManageCar($car))
                <a href="{{ route('cars.edit', $car) }}"
                   class="px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-bold transition">
                    Edit Profil Mobil
                </a>
                <form action="{{ route('cars.destroy', $car) }}" method="POST" onsubmit="return confirm('Hapus kendaraan ini beserta seluruh riwayat inspeksinya?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3.5 py-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs sm:text-sm font-bold transition cursor-pointer">
                        Hapus
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Vehicle Identity Matrix -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 shadow-2xs mb-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-center">
            <!-- Photo / Visual Placeholder -->
            <button type="button"
                    data-lightbox-trigger
                    data-lightbox-caption="{{ $car->fullName() }} — {{ $car->license_plate }}"
                    aria-label="Perbesar gambar {{ $car->fullName() }}"
                    class="group/zoom w-full text-left rounded-2xl bg-slate-900 text-white p-4 sm:p-6 flex flex-col justify-between min-h-48 sm:min-h-52 relative overflow-hidden cursor-zoom-in">
                <x-car-image :car="$car" :label="false" class="absolute inset-0 w-full h-full transition duration-300 group-hover/zoom:scale-[1.03] {{ $car->photo_url ? 'opacity-55' : 'opacity-70' }}" />
                <div class="relative z-10 flex items-center justify-between w-full">
                    <span class="px-3 py-1 rounded-lg bg-white text-slate-900 font-mono font-extrabold text-sm shadow">
                        {{ $car->license_plate }}
                    </span>
                    <span class="px-2.5 py-1 rounded-md bg-brand-600 text-white text-xs font-bold">
                        {{ $car->year }}
                    </span>
                </div>
                <div class="relative z-10 mt-8 flex items-end justify-between gap-2 w-full">
                    <div>
                        <p class="text-xs uppercase tracking-widest text-slate-300 font-bold">{{ $car->brand }}</p>
                        <p class="text-xl font-extrabold">{{ $car->model }}</p>
                        <p class="mt-2 text-lg font-extrabold text-emerald-400">
                            Rp {{ number_format((float) $car->listing_price, 0, ',', '.') }}
                        </p>
                    </div>
                    <span class="pointer-events-none shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-950/75 text-white text-[10px] font-bold backdrop-blur-xs">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15zM10.5 7.5v6m3-3h-6" />
                        </svg>
                        Perbesar Gambar
                    </span>
                </div>
            </button>

            <!-- Technical Specs Column 1 -->
            <div class="space-y-2.5 text-xs sm:text-sm border-t lg:border-t-0 lg:border-l border-slate-200 pt-4 lg:pt-0 lg:pl-6">
                <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
                    <span class="text-slate-500 shrink-0">Transmisi</span>
                    <span class="font-bold text-slate-900 text-right break-words">{{ $car->transmission }}</span>
                </div>
                <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
                    <span class="text-slate-500 shrink-0">Jarak Tempuh (Odometer)</span>
                    <span class="font-bold text-slate-900 text-right break-words">{{ number_format($car->mileage, 0, ',', '.') }} km</span>
                </div>
                <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
                    <span class="text-slate-500 shrink-0">Tipe Body / Isi Silinder</span>
                    <span class="font-semibold text-slate-800 text-right break-words">{{ $car->body_type ?? '-' }} / {{ $car->engine_capacity ?? '-' }}</span>
                </div>
                <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
                    <span class="text-slate-500 shrink-0">Warna & Bahan Bakar</span>
                    <span class="font-semibold text-slate-800 text-right break-words">{{ $car->color ?? '-' }} ({{ $car->fuel_type ?? 'Bensin' }})</span>
                </div>
                <div class="flex justify-between gap-3 py-1">
                    <span class="text-slate-500 shrink-0">Didaftarkan Oleh</span>
                    <span class="font-semibold text-slate-800 text-right break-words">{{ $car->user?->name ?? '-' }}</span>
                </div>
            </div>

            <!-- Technical Specs Column 2 -->
            <div class="space-y-2.5 text-xs sm:text-sm border-t lg:border-t-0 lg:border-l border-slate-200 pt-4 lg:pt-0 lg:pl-6">
                <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
                    <span class="text-slate-500 shrink-0">No. Rangka (VIN)</span>
                    <span class="font-mono font-bold text-slate-800 text-xs text-right break-all">{{ $car->vin_number ?? '-' }}</span>
                </div>
                <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
                    <span class="text-slate-500 shrink-0">No. Mesin</span>
                    <span class="font-mono font-bold text-slate-800 text-xs text-right break-all">{{ $car->engine_number ?? '-' }}</span>
                </div>
                <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
                    <span class="text-slate-500 shrink-0">Kepemilikan</span>
                    <span class="font-semibold text-slate-800 text-right break-words">{{ $car->ownership_type ?? 'Pribadi' }}</span>
                </div>
                <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
                    <span class="text-slate-500 shrink-0">Masa Berlaku Pajak</span>
                    <span class="font-semibold text-slate-800 text-right break-words">{{ $car->tax_expiry_date?->format('d M Y') ?? '-' }}</span>
                </div>
                <div class="flex justify-between gap-3 py-1">
                    <span class="text-slate-500 shrink-0">Kelengkapan Dokumen</span>
                    <span class="font-semibold text-emerald-700 text-xs text-right break-words">{{ $car->document_status ?? 'Lengkap' }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Inspection Sessions History for this Vehicle (Cardinality 1:N) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Riwayat Sesi Inspeksi Kendaraan Ini ({{ $car->inspections->count() }})</h2>
                <p class="text-xs text-slate-500">Relasi 1:N — Satu mobil dapat memiliki satu atau lebih riwayat inspeksi berkala</p>
            </div>
            @if ($car->latestInspection)
                <a href="{{ route('cars.report', $car->slug) }}" class="text-xs font-bold text-brand-600 hover:underline">
                    Buka URI Dinamis: /cars/{{ $car->slug }}/report &rarr;
                </a>
            @endif
        </div>

        <div class="divide-y divide-slate-200">
            @forelse ($car->inspections as $inspection)
                <div class="p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4 hover:bg-slate-50 transition">
                    <div class="flex items-center gap-4">
                        <x-grade-circle :grade="$inspection->overall_grade" size="md" />
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('inspections.show', $inspection) }}" class="font-mono font-extrabold text-brand-600 hover:underline">
                                    Laporan #{{ $inspection->reference_number }}
                                </a>
                                <x-risk-badge :level="$inspection->overall_risk_level" size="sm" />
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                Tanggal: <strong>{{ $inspection->inspection_date->format('d F Y') }}</strong> &bull;
                                Pemeriksa: <strong>{{ $inspection->inspector?->name ?? '-' }}</strong> &bull;
                                {{ $inspection->items->count() }} titik komponen diperiksa
                            </p>
                            @if ($inspection->general_notes)
                                <p class="text-xs text-slate-600 mt-1.5 line-clamp-2 max-w-2xl">{{ $inspection->general_notes }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 md:justify-end">
                        <div class="text-left md:text-right">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Total Estimasi Perbaikan</span>
                            <span class="text-base font-extrabold text-red-600">Rp {{ number_format((float) $inspection->total_repair_cost, 0, ',', '.') }}</span>
                            <span class="block text-[11px] text-slate-500">Rasio: {{ $inspection->repairRatioPercentage() }}% dari harga jual</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('inspections.show', $inspection) }}" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-brand-600 text-white text-xs font-bold transition">
                                Buka Laporan
                            </a>
                            @if (auth()->user()?->canManageInspection($inspection))
                                <a href="{{ route('inspections.edit', $inspection) }}" class="px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold transition">
                                    Revisi
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-slate-500">
                    Belum ada riwayat inspeksi untuk mobil ini.
                    @if (auth()->user()?->isInspector())
                        <a href="{{ route('inspection-requests.index') }}" class="text-brand-600 font-bold underline ml-1">Lihat Tugas Inspeksi</a>
                    @elseif (auth()->check())
                        <a href="{{ route('inspection-requests.create', ['car_id' => $car->id]) }}" class="text-brand-600 font-bold underline ml-1">Ajukan Inspeksi Pertama</a>
                    @endif
                </div>
            @endforelse
        </div>
    </div>
</x-layout>
