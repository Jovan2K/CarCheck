<x-layout title="Ajukan Inspeksi">
    <div class="max-w-2xl mx-auto">
        <div class="mb-6">
            <a href="{{ route('inspection-requests.index') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">&larr; Kembali ke Permintaan Saya</a>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-2">Ajukan Permintaan Inspeksi</h1>
            <p class="text-xs text-slate-500 mt-1">
                Pilih mobil dan lokasi pemeriksaan. Inspektur di kota yang sama akan melihat permintaan ini dan mengambil tugasnya.
            </p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs">
            <form action="{{ route('inspection-requests.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="car_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Mobil yang Diinspeksi *</label>
                    <select id="car_id" name="car_id" required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none">
                        <option value="">— Pilih mobil —</option>
                        @foreach ($cars as $car)
                            <option value="{{ $car->id }}" @selected(old('car_id', $selectedCarId) == $car->id)>
                                {{ $car->fullName() }} — [{{ $car->license_plate }}]
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="city" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kota Lokasi Inspeksi *</label>
                        <input type="text" id="city" name="city" value="{{ old('city', $defaultCity) }}" required list="city-options" placeholder="Contoh: Bandung"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none">
                        <datalist id="city-options">
                            @foreach ($cities as $cityOption)
                                <option value="{{ $cityOption }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label for="scheduled_date" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Jadwal Inspeksi *</label>
                        <input type="date" id="scheduled_date" name="scheduled_date" value="{{ old('scheduled_date', now()->addDay()->toDateString()) }}" min="{{ now()->toDateString() }}" required
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none">
                    </div>
                </div>

                <div>
                    <label for="address" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Alamat Lokasi Pemeriksaan *</label>
                    <input type="text" id="address" name="address" value="{{ old('address') }}" required maxlength="255" placeholder="Jalan, nomor, patokan"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none">
                </div>

                <div>
                    <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Catatan untuk Inspektur</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="1000" placeholder="Opsional: jam yang diinginkan, kontak di lokasi, dll."
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none">{{ old('notes') }}</textarea>
                </div>

                <div class="rounded-xl bg-brand-50 border border-brand-100 p-3 text-xs text-brand-900">
                    Setelah diajukan, Anda akan mendapat <strong>kode akses 6 digit</strong>. Berikan kode itu kepada inspektur hanya saat ia sudah tiba di lokasi.
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-brand-600 text-white font-bold text-sm cursor-pointer">
                    Ajukan Permintaan Inspeksi
                </button>
            </form>
        </div>
    </div>
</x-layout>
