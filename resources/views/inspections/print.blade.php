<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Laporan Inspeksi #{{ $inspection->reference_number }} — CarCheck</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        @page { size: A4; margin: 12mm; }
        .print-avoid-break {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        @media print {
            .no-print { display: none !important; }
            .print-page-break {
                break-before: page;
                page-break-before: always;
            }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 py-6 print:py-0 print:bg-white">
    @php
        $car = $inspection->car;
        $itemsWithPhoto = $inspection->items->filter(fn ($item) => filled($item->photo_url))->values();
        $hasCarPhoto = filled($car?->photo_url);
        $totalPhotos = ($hasCarPhoto ? 1 : 0) + $itemsWithPhoto->count();
    @endphp

    <!-- Floating Print Controls -->
    <div class="max-w-4xl mx-auto mb-4 px-4 flex flex-wrap items-center justify-between gap-2 no-print">
        <a href="{{ route('inspections.show', $inspection) }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
            &larr; Kembali ke Detail Laporan
        </a>
        <button id="print-report-btn" type="button" onclick="printReport()" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-extrabold shadow-md cursor-pointer disabled:opacity-60">
            Cetak / Simpan sebagai PDF Sekarang
        </button>
    </div>

    <!-- Printable A4 Report Sheet -->
    <div class="max-w-4xl mx-auto bg-white border border-slate-300 print:border-0 p-6 sm:p-8 shadow-sm print:shadow-none">
        <!-- Header Logo -->
        <div class="flex items-center justify-between pb-4 border-b-2 border-brand-800">
            <div>
                <div class="text-2xl font-black italic tracking-tight">CAR<span class="text-brand-700">CHECK</span></div>
                <p class="text-[10px] uppercase tracking-widest text-slate-500 font-bold">INDONESIA'S #1 PRECISION CAR INSPECTION & RISK EVALUATION</p>
            </div>
            <div class="text-right">
                <x-risk-badge :level="$inspection->overall_risk_level" size="md" />
            </div>
        </div>

        <!-- Crimson Title Bar -->
        <div class="bg-brand-800 text-white px-4 py-2 my-3 flex items-center justify-between text-xs sm:text-sm font-bold">
            <span>Laporan Kondisi Kendaraan No. {{ $inspection->reference_number }}</span>
            <span>Tanggal inspeksi: {{ $inspection->inspection_date->format('d / m / Y') }}</span>
        </div>

        <!-- Identity Grid -->
        <div class="bg-slate-100 p-4 grid grid-cols-1 sm:grid-cols-2 print:grid-cols-2 gap-x-8 gap-y-1.5 text-xs mb-5 print-avoid-break">
            <div class="flex justify-between gap-2"><span>No. Polisi</span> <strong>: {{ $car?->license_plate }}</strong></div>
            <div class="flex justify-between gap-2"><span>Warna Eksterior/Interior</span> <strong>: {{ $car?->color ?? 'Putih/Hitam' }}</strong></div>
            <div class="flex justify-between gap-2"><span>Merk</span> <strong>: {{ $car?->brand }}</strong></div>
            <div class="flex justify-between gap-2"><span>Bahan bakar</span> <strong>: {{ $car?->fuel_type ?? 'Bensin' }}</strong></div>
            <div class="flex justify-between gap-2"><span>Model/Tipe</span> <strong>: {{ $car?->model }}</strong></div>
            <div class="flex justify-between gap-2"><span>Odometer</span> <strong>: {{ number_format((int) ($car?->mileage ?? 0), 0, ',', '.') }} km</strong></div>
            <div class="flex justify-between gap-2"><span>Transmisi</span> <strong>: {{ $car?->transmission }}</strong></div>
            <div class="flex justify-between gap-2"><span>Pajak Berlaku Sampai</span> <strong>: {{ $car?->tax_expiry_date?->format('d/m/Y') ?? '-' }}</strong></div>
            <div class="flex justify-between gap-2"><span>Tahun / CC</span> <strong>: {{ $car?->year }} ({{ $car?->engine_capacity ?? '-' }})</strong></div>
            <div class="flex justify-between gap-2"><span>Harga Penawaran</span> <strong>: Rp {{ number_format((float) ($car?->listing_price ?? 0), 0, ',', '.') }}</strong></div>
            <div class="flex justify-between gap-2"><span>No. Rangka</span> <strong class="font-mono">: {{ $car?->vin_number ?? '-' }}</strong></div>
            <div class="flex justify-between gap-2"><span>Total Estimasi Perbaikan</span> <strong class="text-red-700">: Rp {{ number_format((float) $inspection->total_repair_cost, 0, ',', '.') }} ({{ $inspection->repairRatioPercentage() }}%)</strong></div>
        </div>

        <!-- Visual Vehicle Photo + Score Summary -->
        <div class="grid grid-cols-1 sm:grid-cols-12 print:grid-cols-12 gap-4 items-center border border-slate-200 rounded-xl p-4 mb-5 print-avoid-break">
            <div class="sm:col-span-4 print:col-span-4">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-900 aspect-video print:aspect-video">
                    <x-car-image :car="$car" :eager="true" :label="! $hasCarPhoto" class="w-full h-full object-cover" />
                </div>
            </div>
            <div class="sm:col-span-8 print:col-span-8 grid grid-cols-5 gap-2 items-center text-center">
                <x-grade-circle :grade="$breakdown['Interior']['grade'] ?? 'B'" size="sm" label="Interior" />
                <x-grade-circle :grade="$breakdown['Struktur Bodi']['grade'] ?? 'B'" size="sm" label="Eksterior" />
                <x-grade-circle :grade="$breakdown['Mesin']['grade'] ?? 'B'" size="sm" label="Mesin & Transmisi" />
                <x-grade-circle :grade="$breakdown['Kaki-Kaki']['grade'] ?? 'B'" size="sm" label="Kaki-Kaki & Rem" />
                <div class="border-l border-slate-200 pl-2">
                    <x-grade-circle :grade="$inspection->overall_grade" size="md" label="Skor Keseluruhan" />
                </div>
            </div>
        </div>

        <!-- Notes -->
        <div class="bg-slate-100 p-3.5 rounded-lg text-xs mb-5 print-avoid-break">
            <strong>Catatan Inspector:</strong> {{ $inspection->general_notes }}
            <div class="mt-2 pt-2 border-t border-slate-300 flex flex-wrap gap-2 items-center justify-between font-bold">
                <span>Status Banjir: {{ $inspection->flood_free ? 'BEBAS TERENDAM BANJIR' : 'INDIKASI BANJIR' }}</span>
                <span>Status Tabrakan: {{ $inspection->accident_free ? 'BEBAS TABRAKAN BESAR' : 'INDIKASI TABRAKAN' }}</span>
                <span>Harga Negosiasi Ideal: Rp {{ number_format($inspection->recommendedNegotiationPrice(), 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- 6 Areas Checklist Summary -->
        <div class="space-y-4">
            @foreach ($breakdown as $catKey => $catData)
                <div class="border border-slate-200 rounded-lg p-3 print-avoid-break">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-1.5 mb-2 text-xs font-extrabold">
                        <span>{{ $catData['title'] }} (Grade {{ $catData['grade'] }})</span>
                        <span class="text-red-700">Subtotal Perbaikan: Rp {{ number_format($catData['subtotal_cost'], 0, ',', '.') }}</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 print:grid-cols-2 gap-x-6 gap-y-1.5 text-[11px]">
                        @foreach ($catData['items'] as $item)
                            <div class="flex flex-col border-b border-slate-100 pb-1 last:border-b-0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-medium text-slate-800">{{ $item->item_name }}</span>
                                    <span class="shrink-0 font-bold {{ $item->condition === 'Good' ? 'text-emerald-700' : ($item->condition === 'Warning' ? 'text-amber-600' : 'text-brand-700') }}">
                                        ● {{ $item->condition }} {{ $item->estimated_cost > 0 ? '(Rp ' . number_format((float) $item->estimated_cost, 0, ',', '.') . ')' : '' }}
                                    </span>
                                </div>
                                @if ($item->condition !== 'Good' && filled($item->defect_description))
                                    <span class="text-[10px] text-slate-500 italic mt-0.5">{{ $item->defect_description }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Photo Attachments Section -->
        @if ($totalPhotos > 0)
            <div class="mt-6 pt-5 border-t-2 border-slate-300 print-page-break">
                <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Lampiran Dokumentasi Foto Pemeriksaan ({{ $totalPhotos }} Foto)</h2>
                        <p class="text-[11px] text-slate-500">Bukti visual unit kendaraan serta temuan pemeriksaan per komponen.</p>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Ref #{{ $inspection->reference_number }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 print:grid-cols-2 gap-4">
                    @if ($hasCarPhoto)
                        <div class="border border-slate-200 rounded-xl overflow-hidden bg-white print-avoid-break">
                            <div class="aspect-video bg-slate-100 overflow-hidden border-b border-slate-200">
                                <img src="{{ asset('storage/' . ltrim($car->photo_url, '/')) }}"
                                     alt="Foto Utama {{ $car->fullName() }}"
                                     loading="eager"
                                     class="w-full h-full object-cover">
                            </div>
                            <div class="p-3 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-900 text-white text-[10px] font-bold uppercase tracking-wider">Foto Utama Unit</span>
                                    <span class="font-mono text-[10px] font-bold text-slate-500">{{ $car->license_plate }}</span>
                                </div>
                                <div class="font-bold text-slate-900">{{ $car->fullName() }} ({{ $car->year }})</div>
                                <p class="text-[11px] text-slate-600">
                                    {{ $car->color ?? 'Putih/Hitam' }} &bull; {{ $car->fuel_type ?? 'Bensin' }} &bull; {{ number_format((int) ($car->mileage ?? 0), 0, ',', '.') }} km
                                </p>
                            </div>
                        </div>
                    @endif

                    @foreach ($itemsWithPhoto as $item)
                        <div class="border border-slate-200 rounded-xl overflow-hidden bg-white print-avoid-break">
                            <div class="aspect-video bg-slate-100 overflow-hidden border-b border-slate-200">
                                <img src="{{ asset('storage/' . ltrim($item->photo_url, '/')) }}"
                                     alt="Foto Temuan {{ $item->item_name }}"
                                     loading="eager"
                                     class="w-full h-full object-cover">
                            </div>
                            <div class="p-3 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold uppercase tracking-wider">{{ $item->category }}</span>
                                    <span class="text-[10px] font-bold {{ $item->condition === 'Good' ? 'text-emerald-700' : ($item->condition === 'Warning' ? 'text-amber-600' : 'text-brand-700') }}">
                                        ● {{ $item->condition }}
                                    </span>
                                </div>
                                <div class="font-bold text-slate-900">{{ $item->item_name }}</div>
                                @if (filled($item->defect_description))
                                    <p class="text-[11px] text-slate-600 leading-relaxed">{{ $item->defect_description }}</p>
                                @endif
                                @if ((float) $item->estimated_cost > 0)
                                    <p class="text-[11px] font-bold text-red-700 pt-0.5">
                                        Estimasi Perbaikan: Rp {{ number_format((float) $item->estimated_cost, 0, ',', '.') }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="mt-6 pt-4 border-t border-slate-200 print-avoid-break">
                <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-3 text-center text-[11px] text-slate-500">
                    Lampiran Dokumentasi Foto Pemeriksaan (0 Foto) — Belum ada foto unit atau foto temuan komponen yang diunggah untuk laporan ini.
                </div>
            </div>
        @endif

        <p class="mt-6 text-[10px] text-slate-500 italic text-center">
            *Laporan inspeksi ini dihasilkan secara otomatis oleh Sistem CarCheck Precision pada {{ now()->format('d/m/Y H:i') }}.
        </p>
    </div>

    <script>
        function printReport() {
            const btn = document.getElementById('print-report-btn');
            const originalLabel = btn ? btn.textContent : '';
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Menyiapkan Foto PDF...';
            }

            const images = Array.from(document.querySelectorAll('img')).filter((img) => !img.complete);
            const waitImages = Promise.all(
                images.map(
                    (img) =>
                        new Promise((resolve) => {
                            img.addEventListener('load', resolve, { once: true });
                            img.addEventListener('error', resolve, { once: true });
                        }),
                ),
            );
            const timeout = new Promise((resolve) => setTimeout(resolve, 2500));

            Promise.race([waitImages, timeout]).finally(() => {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = originalLabel;
                }
                window.print();
            });
        }
    </script>
</body>
</html>
