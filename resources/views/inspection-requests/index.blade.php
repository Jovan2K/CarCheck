<x-layout :title="$isInspector ? 'Tugas Inspeksi' : 'Permintaan Inspeksi Saya'">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-brand-600">Inspeksi Berbasis Lokasi</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">
                {{ $isInspector ? 'Tugas Inspeksi' : 'Permintaan Inspeksi Saya' }}
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                @if ($isInspector)
                    Ambil tugas di kota Anda, datangi lokasi, lalu minta kode akses dari customer untuk membuka formulir inspeksi.
                @else
                    Ajukan inspeksi di kota Anda. Inspektur terdekat akan mengambil tugas, dan Anda memberi kode akses saat ia tiba.
                @endif
            </p>
        </div>
        @unless ($isInspector)
            <a href="{{ route('inspection-requests.create') }}"
               class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-bold bg-brand-600 text-white shrink-0">
                + Ajukan Inspeksi
            </a>
        @endunless
    </div>

    @if ($isInspector)
        @if (blank(auth()->user()->city))
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 mb-6 text-sm text-amber-900">
                <strong>Wilayah kerja Anda belum diatur,</strong> jadi tugas di kota Anda belum bisa ditampilkan.
                Minta admin menjalankan <code class="font-mono text-xs bg-white/70 px-1.5 py-0.5 rounded">php artisan carcheck:make-inspector {{ auth()->user()->email }} --city="NamaKota"</code>.
            </div>
        @endif

        <section class="mb-8">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-900 mb-3">
                Tugas Tersedia di {{ auth()->user()->city ?: 'Kota Anda' }}
                <span class="ml-1 text-slate-400 font-bold">({{ $available->count() }})</span>
            </h2>

            @forelse ($available as $item)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 mb-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div class="min-w-0">
                        <p class="font-extrabold text-slate-900">{{ $item->car?->fullName() ?? 'Unit tidak ditemukan' }}
                            <span class="font-mono text-xs text-slate-500">[{{ $item->car?->license_plate ?? '-' }}]</span>
                        </p>
                        <p class="text-xs text-slate-600 mt-1">{{ $item->address }}, {{ $item->city }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Jadwal {{ $item->scheduled_date?->translatedFormat('d M Y') ?? '-' }} &middot; Customer: {{ $item->requester?->name ?? '-' }}
                        </p>
                        @if ($item->notes)
                            <p class="text-xs text-slate-500 mt-1 italic">&ldquo;{{ $item->notes }}&rdquo;</p>
                        @endif
                    </div>
                    <form action="{{ route('inspection-requests.accept', $item) }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand-600 text-white text-sm font-bold cursor-pointer">Terima Tugas</button>
                    </form>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                    Belum ada permintaan baru di kota Anda.
                </div>
            @endforelse
        </section>

        <section>
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-900 mb-3">Tugas Saya</h2>

            @forelse ($assigned as $item)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 mb-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-extrabold text-slate-900">{{ $item->car?->fullName() ?? 'Unit tidak ditemukan' }}</p>
                            <x-request-status-badge :request="$item" />
                        </div>
                        <p class="text-xs text-slate-600 mt-1">{{ $item->address }}, {{ $item->city }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Jadwal {{ $item->scheduled_date?->translatedFormat('d M Y') ?? '-' }} &middot; Customer: {{ $item->requester?->name ?? '-' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if ($item->isReadyForInspection())
                            <a href="{{ route('inspections.create', ['inspection_request' => $item->id]) }}"
                               class="px-4 py-2 rounded-xl bg-brand-600 text-white text-sm font-bold">Lanjutkan Inspeksi</a>
                        @elseif ($item->inspection)
                            <a href="{{ route('inspections.show', $item->inspection) }}"
                               class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-sm font-bold">Lihat Laporan</a>
                        @else
                            <a href="{{ route('inspection-requests.show', $item) }}"
                               class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-sm font-bold">
                                {{ $item->isAccepted() ? 'Masukkan Kode Akses' : 'Detail' }}
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                    Anda belum menerima tugas apa pun.
                </div>
            @endforelse
        </section>
    @else
        @forelse ($requests as $item)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 mb-3 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-extrabold text-slate-900">{{ $item->car?->fullName() ?? 'Unit tidak ditemukan' }}</p>
                        <x-request-status-badge :request="$item" />
                    </div>
                    <p class="text-xs text-slate-600 mt-1">{{ $item->address }}, {{ $item->city }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Jadwal {{ $item->scheduled_date?->translatedFormat('d M Y') ?? '-' }}
                        @if ($item->inspector) &middot; Inspektur: {{ $item->inspector->name }} @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if ($item->inspection)
                        <a href="{{ route('inspections.show', $item->inspection) }}" class="px-4 py-2 rounded-xl bg-brand-600 text-white text-sm font-bold">Lihat Laporan</a>
                    @endif
                    <a href="{{ route('inspection-requests.show', $item) }}" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-sm font-bold">Detail & Kode Akses</a>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center">
                <p class="text-sm text-slate-500 mb-4">Belum ada permintaan inspeksi.</p>
                <a href="{{ route('inspection-requests.create') }}" class="inline-flex px-4 py-2.5 rounded-xl bg-brand-600 text-white text-sm font-bold">+ Ajukan Inspeksi Pertama</a>
            </div>
        @endforelse
    @endif
</x-layout>
