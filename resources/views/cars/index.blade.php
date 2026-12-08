<x-layout title="Data Kendaraan (CRUD Profil Mobil)">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Manajemen Data Kendaraan</h1>
            <p class="text-xs text-slate-500 mt-1">Daftar profil kendaraan terdaftar beserta status kelayakan dan riwayat inspeksinya</p>
        </div>
        @if (auth()->user()?->isDealer())
            <a href="{{ route('cars.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm shadow-xs transition shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Mobil Baru</span>
            </a>
        @endif
    </div>

    <!-- Search & Filter -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-2xs">
        <form action="{{ route('cars.index') }}" method="GET" class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5 sm:gap-3">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari Merek, Model, Nomor Polisi, atau No. Rangka..."
                   class="w-full sm:flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-600 outline-none">
            <select name="transmission" class="w-full sm:w-auto rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-600 outline-none">
                <option value="">Semua Transmisi</option>
                <option value="Automatic" @selected($transmission === 'Automatic')>Automatic (AT)</option>
                <option value="CVT" @selected($transmission === 'CVT')>CVT</option>
                <option value="Manual" @selected($transmission === 'Manual')>Manual (MT)</option>
                <option value="DCT" @selected($transmission === 'DCT')>DCT</option>
            </select>
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 sm:flex-none px-5 py-2 rounded-xl bg-slate-900 text-white text-sm font-bold hover:bg-slate-800 transition cursor-pointer">
                    Cari
                </button>
                @if ($search !== '' || $transmission)
                    <a href="{{ route('cars.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold hover:bg-slate-200 text-center">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Vehicle Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($cars as $car)
            @php $latest = $car->latestInspection; @endphp
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <!-- Top Header Band -->
                    <div class="bg-slate-900 text-white px-5 py-3.5 flex items-center justify-between">
                        <span class="font-mono font-bold text-xs px-2.5 py-1 rounded bg-white/10 border border-white/15">
                            {{ $car->license_plate }}
                        </span>
                        <span class="text-xs font-semibold text-slate-300">{{ $car->year }} &bull; {{ $car->transmission }}</span>
                    </div>
                    
                    <!-- Foto / Ilustrasi Mobil -->
                    <button type="button"
                            data-lightbox-trigger
                            data-lightbox-caption="{{ $car->fullName() }} — {{ $car->license_plate }}"
                            aria-label="Perbesar foto {{ $car->fullName() }}"
                            class="group/zoom block w-full text-left relative aspect-video bg-slate-900 overflow-hidden cursor-zoom-in">
                        <x-car-image :car="$car" class="absolute inset-0 w-full h-full transition duration-300 group-hover/zoom:scale-[1.03]" />
                        <span class="pointer-events-none absolute bottom-2 right-2 z-10 inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-950/75 text-white text-[10px] font-bold backdrop-blur-xs">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15zM10.5 7.5v6m3-3h-6" />
                            </svg>
                            Perbesar
                        </span>
                    </button>

                    <div class="p-5">
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-brand-600">{{ $car->brand }}</p>
                                <h2 class="text-lg font-extrabold text-slate-900 leading-snug">
                                    <a href="{{ route('cars.show', $car) }}" class="hover:text-brand-600 transition">{{ $car->model }}</a>
                                </h2>
                            </div>
                            @if ($latest)
                                <x-grade-circle :grade="$latest->overall_grade" size="sm" />
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 text-xs bg-slate-50 rounded-xl p-3.5 border border-slate-100 mb-4">
                            <div>
                                <span class="text-slate-400 block text-[10px] uppercase font-bold">Harga Penawaran</span>
                                <span class="font-extrabold text-slate-900 text-sm">Rp {{ number_format((float) $car->listing_price, 0, ',', '.') }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px] uppercase font-bold">Odometer</span>
                                <span class="font-bold text-slate-800 text-sm">{{ number_format($car->mileage, 0, ',', '.') }} km</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px] uppercase font-bold">Warna & BBM</span>
                                <span class="font-semibold text-slate-700">{{ $car->color ?? '-' }} ({{ $car->fuel_type ?? 'Bensin' }})</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px] uppercase font-bold">Total Sesi Inspeksi</span>
                                <span class="font-semibold text-slate-700">{{ $car->inspections->count() }} Kali Diperiksa</span>
                            </div>
                        </div>

                        @if ($latest)
                            <div class="rounded-xl bg-slate-50/80 border border-slate-200/80 p-3 flex items-center justify-between gap-2">
                                <x-risk-badge :level="$latest->overall_risk_level" size="sm" />
                                <div class="text-right">
                                    <span class="block text-[10px] text-slate-400 uppercase font-bold">Estimasi Perbaikan</span>
                                    <span class="text-xs font-extrabold text-red-600">Rp {{ number_format((float) $latest->total_repair_cost, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        @else
                            <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-800 font-medium">
                                Belum ada catatan inspeksi untuk mobil ini.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <a href="{{ route('cars.show', $car) }}" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-100 transition">
                            Detail
                        </a>
                        @if (auth()->user()?->canManageCar($car))
                        <a href="{{ route('cars.edit', $car) }}" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-100 transition">
                            Edit
                        </a>
                        @endif
                    </div>
                    @if (auth()->check() && auth()->user()->role === 'Inspektur Independen')
                        <a href="{{ route('inspection-requests.index') }}"
                           class="px-3.5 py-1.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition">
                            Tugas Inspeksi &rarr;
                        </a>
                    @elseif (auth()->check())
                        <a href="{{ route('inspection-requests.create', ['car_id' => $car->id]) }}"
                           class="px-3.5 py-1.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition">
                            Ajukan Inspeksi &rarr;
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-12 text-center">
                <p class="text-slate-500 mb-3">Belum ada data kendaraan yang terdaftar.</p>
                @if (auth()->user()?->isDealer())
                    <a href="{{ route('cars.create') }}" class="inline-flex px-4 py-2 rounded-xl bg-brand-600 text-white font-bold text-sm">
                        + Tambah Mobil Pertama
                    </a>
                @endif
            </div>
        @endforelse
    </div>

    @if ($cars->hasPages())
        <div class="mt-6">
            {{ $cars->links() }}
        </div>
    @endif
</x-layout>
