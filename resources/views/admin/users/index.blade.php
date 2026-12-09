<x-layout title="Panel Admin — Kelola Pengguna & Inspektur">
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-brand-50 text-brand-700 border border-brand-200 mb-2">
                    Panel Admin CarCheck
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Kelola Pengguna &amp; Akun Inspektur</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Daftarkan akun Inspektur Independen baru, atur kota wilayah kerja, atau ubah peran pengguna yang sudah terdaftar.
                </p>
            </div>
        </div>

        <!-- KPI Summary -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pengguna</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-brand-200 p-4 shadow-2xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-brand-600">Inspektur Independen</p>
                <p class="text-2xl font-extrabold text-brand-700 mt-1">{{ $stats['inspectors'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Showroom / Dealer</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['dealers'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Calon Pembeli</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['buyers'] }}</p>
            </div>
        </div>

        <!-- Form Tambah Akun Inspektur / Pengguna -->
        <div id="tambah-akun" class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-6">
            <div class="mb-4">
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Daftarkan Akun Inspektur / Pengguna Baru</h2>
                <p class="text-xs text-slate-500 mt-0.5">Akun dengan peran <strong>Inspektur Independen</strong> wajib memiliki kota wilayah kerja untuk menerima tugas inspeksi.</p>
            </div>

            <form action="{{ route('admin.users.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nama Lengkap</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Andi Wijaya" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                </div>
                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Alamat Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="andi@carcheck.id" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                </div>
                <div>
                    <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Nomor Telepon / WA</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" placeholder="081234567890"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                </div>
                <div>
                    <label for="city" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kota Wilayah Kerja</label>
                    <input type="text" id="city" name="city" value="{{ old('city', 'Jakarta') }}" list="admin-city-options" placeholder="Contoh: Jakarta"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                    <datalist id="admin-city-options">
                        @foreach (\App\Models\InspectionRequest::CITY_SUGGESTIONS as $cityOption)
                            <option value="{{ $cityOption }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label for="role" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Peran Pengguna</label>
                    <select id="role" name="role" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption }}" @selected(old('role', 'Inspektur Independen') === $roleOption)>{{ $roleOption }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Kata Sandi Awal</label>
                    <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                </div>

                <div class="sm:col-span-2 lg:col-span-3 flex justify-end pt-1">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-xs transition cursor-pointer">
                        + Daftarkan Akun Baru
                    </button>
                </div>
            </form>
        </div>

        <!-- Daftar Pengguna & Filter -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Daftar Akun Terdaftar</h2>
                    <p class="text-xs text-slate-500">Ubah peran atau kota wilayah kerja pengguna secara langsung.</p>
                </div>

                <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, email, kota..."
                           class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs sm:text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                    <select name="role" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs sm:text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                        <option value="">Semua Peran</option>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption }}" @selected($roleFilter === $roleOption)>{{ $roleOption }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold transition cursor-pointer">
                        Filter
                    </button>
                </form>
            </div>

            <div class="divide-y divide-slate-200">
                @forelse ($users as $account)
                    <div class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 hover:bg-slate-50/60 transition">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-sm text-slate-900">{{ $account->name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold
                                    {{ $account->isAdmin() ? 'bg-slate-900 text-white' : ($account->isInspector() ? 'bg-brand-100 text-brand-800' : ($account->isDealer() ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800')) }}">
                                    {{ $account->role }}
                                </span>
                                @if ($account->id === auth()->id())
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Akun Aktif</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                <span>{{ $account->email }}</span>
                                <span>{{ $account->phone ?: 'No. HP belum diisi' }}</span>
                                <span>Wilayah: <strong class="text-slate-700">{{ $account->city ?: '-' }}</strong></span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form action="{{ route('admin.users.update-role', $account) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="city" value="{{ $account->city }}" placeholder="Kota" list="admin-city-options"
                                       class="w-32 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-600 outline-none">
                                <select name="role" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-brand-600 outline-none">
                                    @foreach ($roles as $roleOption)
                                        <option value="{{ $roleOption }}" @selected($account->role === $roleOption)>{{ $roleOption }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition cursor-pointer">
                                    Simpan
                                </button>
                            </form>

                            @if ($account->id !== auth()->id())
                                <form action="{{ route('admin.users.destroy', $account) }}" method="POST"
                                      onsubmit="return confirm('Hapus akun {{ addslashes($account->name) }} dari sistem?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-red-700 hover:bg-red-50 text-xs font-bold transition cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">
                        Tidak ada pengguna yang cocok dengan pencarian Anda.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-layout>
