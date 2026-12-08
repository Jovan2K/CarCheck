@props(['title' => 'CarCheck — Sistem Inspeksi & Evaluasi Mobil Bekas'])
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | CarCheck</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="min-h-screen text-slate-900 flex flex-col selection:bg-brand-600 selection:text-white">
    <!-- Top Accent Bar (Otospector / Automotive Precision Red & Slate Theme) -->
    <div class="bg-brand-950/95 text-brand-100 text-xs no-print">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 py-2 flex items-center justify-between gap-2">
            <div class="hidden sm:flex items-center gap-3 min-w-0">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-semibold bg-white/10 text-brand-200 border border-white/15 shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-brand-300 animate-pulse"></span>
                    CarCheck Precision v1.0
                </span>
                <span class="hidden lg:inline text-brand-200/80">Sistem Inspeksi Multi-Komponen, Kalkulasi Skor Risiko & Estimasi Biaya Restorasi Mobil Bekas</span>
            </div>
            <div class="flex items-center gap-4 min-w-0 w-full sm:w-auto">
                @auth
                    <span class="text-emerald-400 font-medium text-[11px] sm:text-xs truncate block">● Sesi Aktif: {{ auth()->user()->name }} ({{ auth()->user()->role ?? 'Pengguna' }})</span>
                @else
                    <span class="text-slate-300 text-[11px] sm:text-xs truncate block">Mode Pengunjung (Hanya Lihat) &mdash; Masuk untuk mengakses fitur sesuai peran</span>
                @endauth
            </div>
        </div>
    </div>

    <!-- Main Navigation Header -->
    <header class="glass-header sticky top-0 z-40 no-print">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-14 sm:h-16 gap-2 sm:gap-4">
                <!-- Brand Logo -->
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 sm:gap-3 group shrink-0">
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-br from-brand-500 to-brand-900 flex items-center justify-center text-white shadow-lg shadow-brand-700/30 group-hover:scale-105 transition">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-xl font-extrabold tracking-tight text-slate-900">CAR<span class="text-brand-600">CHECK</span></span>
                            <span class="hidden min-[360px]:inline text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded">ID</span>
                        </div>
                        <p class="hidden sm:block text-[11px] text-slate-500 -mt-0.5">Vehicle Inspection & Risk Engine</p>
                    </div>
                </a>

                <!-- Desktop Navigation Links -->
                <nav class="hidden lg:flex items-center gap-1">
                    <a href="{{ route('dashboard') }}"
                       class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->routeIs('dashboard', 'home') ? 'bg-brand-950 text-white shadow-md shadow-brand-900/20' : 'text-slate-600 hover:text-brand-900 hover:bg-white/80' }}">
                        @auth Dashboard @else Beranda @endauth
                    </a>
                    <a href="{{ route('cars.index') }}"
                       class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->routeIs('cars.*') ? 'bg-brand-950 text-white shadow-md shadow-brand-900/20' : 'text-slate-600 hover:text-brand-900 hover:bg-white/80' }}">
                        Data Mobil
                    </a>
                    <a href="{{ route('inspections.index') }}"
                       class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->routeIs('inspections.index', 'inspections.show', 'inspections.edit') ? 'bg-brand-950 text-white shadow-md shadow-brand-900/20' : 'text-slate-600 hover:text-brand-900 hover:bg-white/80' }}">
                        Laporan Inspeksi
                    </a>
                    <a href="{{ route('compare.index') }}"
                       class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->routeIs('compare.*') ? 'bg-brand-950 text-white shadow-md shadow-brand-900/20' : 'text-slate-600 hover:text-brand-900 hover:bg-white/80' }}">
                        Komparator Unit
                    </a>
                                    @auth
                    <a href="{{ route('inspection-requests.index') }}"
                       class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->routeIs('inspection-requests.*') ? 'bg-brand-950 text-white shadow-md shadow-brand-900/20' : 'text-slate-600 hover:text-brand-900 hover:bg-white/80' }}">
                        {{ auth()->user()->isInspector() ? 'Tugas Inspeksi' : 'Ajukan Inspeksi' }}
                    </a>
                    @endauth
                </nav>

                <!-- Action CTA & Auth Controls -->
                <div class="flex items-center gap-1.5 sm:gap-2.5">
                    @auth
                        @if (auth()->user()->isInspector())
                            <a href="{{ route('inspection-requests.index') }}"
                               class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs sm:text-sm font-bold bg-brand-600 text-white hover:bg-brand-700 shadow-xs transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span>Tugas Inspeksi</span>
                            </a>
                        @elseif (auth()->user()->role === 'Showroom / Dealer')
                            <a href="{{ route('cars.create') }}" aria-label="Tambah Mobil"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs sm:text-sm font-bold bg-slate-900 text-white hover:bg-slate-800 shadow-xs transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                                <span class="hidden sm:inline">+ Tambah Mobil</span>
                            </a>
                        @else
                            <a href="{{ route('inspection-requests.create') }}"
                               class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs sm:text-sm font-bold bg-brand-600 text-white hover:bg-brand-700 shadow-xs transition whitespace-nowrap">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>+ Ajukan Inspeksi</span>
                            </a>
                        @endif

                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-lg text-xs sm:text-sm font-semibold text-slate-600 hover:text-brand-700 hover:bg-slate-100 border border-slate-200 transition cursor-pointer whitespace-nowrap">
                                Keluar
                            </button>
                        </form>
                    @else
                        <a href="{{ route('inspections.create') }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs sm:text-sm font-bold bg-brand-600 text-white hover:bg-brand-700 shadow-xs transition"
                           title="Masuk sebagai Inspektur untuk mulai inspeksi" aria-label="Mulai Inspeksi">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            <span class="hidden sm:inline">Mulai Inspeksi</span>
                        </a>

                        <a href="{{ route('login') }}" class="px-3 py-2 rounded-lg text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-100 border border-slate-200 transition">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="inline-flex px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-lg text-xs sm:text-sm font-semibold bg-brand-600 text-white hover:bg-brand-700 transition whitespace-nowrap">
                            Daftar
                        </a>
                    @endauth
                </div>
            </div>

            <!-- Mobile Navigation Bar -->
            <div id="mobile-nav" class="flex lg:hidden items-center gap-1 overflow-x-auto py-2 border-t border-slate-100 text-xs font-semibold" style="-webkit-mask-image:linear-gradient(to right,#000 88%,transparent);mask-image:linear-gradient(to right,#000 88%,transparent);scrollbar-width:none">
                <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-full shrink-0 {{ request()->routeIs('dashboard', 'home') ? 'bg-brand-950 text-white' : 'text-slate-600' }}">Dashboard</a>
                <a href="{{ route('cars.index') }}" class="px-3 py-1.5 rounded-md shrink-0 {{ request()->routeIs('cars.*') ? 'bg-brand-950 text-white' : 'text-slate-600' }}">Data Mobil</a>
                <a href="{{ route('inspections.index') }}" class="px-3 py-1.5 rounded-md shrink-0 {{ request()->routeIs('inspections.*') ? 'bg-brand-950 text-white' : 'text-slate-600' }}">Laporan Inspeksi</a>
                <a href="{{ route('compare.index') }}" class="px-3 py-1.5 rounded-md shrink-0 {{ request()->routeIs('compare.*') ? 'bg-brand-950 text-white' : 'text-slate-600' }}">Komparator</a>
                @auth
                    @if (auth()->user()->isDealer())
                        <a href="{{ route('cars.create') }}" class="px-3 py-1.5 rounded-full shrink-0 whitespace-nowrap {{ request()->routeIs('cars.create') ? 'bg-brand-950 text-white' : 'bg-slate-900 text-white' }}">+ Mobil</a>
                    @endif
                    <a href="{{ route('inspection-requests.index') }}" class="px-3 py-1.5 rounded-full shrink-0 whitespace-nowrap {{ request()->routeIs('inspection-requests.*') ? 'bg-brand-950 text-white' : 'text-slate-600' }}">{{ auth()->user()->isInspector() ? 'Tugas' : 'Inspeksi' }}</a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Flash Notifications -->
    <div class="max-w-7xl w-full mx-auto px-3 sm:px-6 lg:px-8 mt-3 sm:mt-4 no-print">
        @if (session('success'))
            <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 p-4 flex items-start justify-between gap-3 text-emerald-900 shadow-2xs">
                <div class="flex items-center gap-2.5 text-sm font-medium">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-4 flex items-start justify-between gap-3 text-red-900 shadow-2xs">
                <div class="flex items-center gap-2.5 text-sm font-medium">
                    <svg class="w-5 h-5 text-brand-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        @endif

        @if (session('info'))
            <div class="mb-4 rounded-xl bg-blue-50 border border-blue-200 p-4 flex items-center gap-2.5 text-sm font-medium text-blue-900">
                <svg class="w-5 h-5 text-blue-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-4 text-red-900">
                <div class="flex items-center gap-2 font-bold text-sm mb-1.5">
                    <svg class="w-5 h-5 text-brand-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>Terdapat kesalahan pada input formulir:</span>
                </div>
                <ul class="list-disc list-inside text-xs sm:text-sm space-y-1 text-red-800">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Main Content Slot -->
    <main class="grow max-w-7xl w-full mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-6">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="site-footer text-brand-200/80 mt-16 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <div class="flex items-center gap-2.5 mb-3">
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-brand-400 to-brand-700 flex items-center justify-center text-white font-extrabold">C</div>
                        <span class="text-lg font-extrabold text-white tracking-tight">CAR<span class="text-brand-300">CHECK</span></span>
                    </div>
                    <p class="text-xs leading-relaxed text-slate-400">
                        Aplikasi web inspeksi dan evaluasi mobil bekas presisi tinggi. Memfasilitasi pencatatan multi-komponen (6 area utama), penilaian risiko otomatis (Risk Index), dan kalkulasi biaya restorasi secara real-time.
                    </p>
                </div>
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-white mb-3">Navigasi Cepat</h4>
                    <ul class="space-y-2 text-xs">
                        <li><a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="hover:text-white transition">@auth Dashboard Analitik & Matriks @else Beranda & Ringkasan Publik @endauth</a></li>
                        <li><a href="{{ route('cars.index') }}" class="hover:text-white transition">Katalog Data Kendaraan</a></li>
                        <li><a href="{{ route('inspections.index') }}" class="hover:text-white transition">Daftar Laporan Inspeksi</a></li>
                        <li><a href="{{ route('compare.index') }}" class="hover:text-white transition">Komparator Mobil Bekas (Side-by-Side)</a></li>
                        @auth
                            @if (auth()->user()->isDealer())
                                <li><a href="{{ route('cars.create') }}" class="hover:text-white transition">Tambah Profil Kendaraan Baru</a></li>
                            @endif
                            @if (auth()->user()->isInspector())
                                <li><a href="{{ route('inspection-requests.index') }}" class="hover:text-white transition">Tugas Inspeksi Wilayah</a></li>
                            @else
                                <li><a href="{{ route('inspection-requests.create') }}" class="hover:text-white transition">Ajukan Permintaan Inspeksi</a></li>
                            @endif
                        @else
                            <li><a href="{{ route('login') }}" class="hover:text-white transition">Masuk ke Akun</a></li>
                            <li><a href="{{ route('register') }}" class="hover:text-white transition">Daftar Akun Baru</a></li>
                        @endauth
                    </ul>
                </div>
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-white mb-3">Standar Inspeksi</h4>
                    <ul class="space-y-1.5 text-xs text-slate-300">
                        <li class="flex items-center gap-2"><span class="text-emerald-400">✓</span> 6 Area Evaluasi & Struktur Rangka</li>
                        <li class="flex items-center gap-2"><span class="text-emerald-400">✓</span> Sertifikasi Bebas Banjir & Tabrakan</li>
                        <li class="flex items-center gap-2"><span class="text-emerald-400">✓</span> Kalkulasi Skor Risiko Real-Time</li>
                        <li class="flex items-center gap-2"><span class="text-emerald-400">✓</span> Estimasi Biaya Restorasi & Perbaikan</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-white/10 mt-8 pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-brand-200/60 gap-2 text-center sm:text-left">
                <p>&copy; {{ date('Y') }} CarCheck — Sistem Inspeksi dan Evaluasi Mobil Bekas. Standar Laporan Inspeksi Independen.</p>
                <p>Dibangun dengan Laravel & Tailwind CSS</p>
            </div>
        </div>
    </footer>
<script>
    (function () {
        var nav = document.getElementById('mobile-nav');
        if (!nav) return;
        var active = nav.querySelector('.bg-brand-950');
        if (active) { nav.scrollLeft = Math.max(0, active.offsetLeft - 16); }
        nav.addEventListener('scroll', function () {
            var end = nav.scrollLeft + nav.clientWidth >= nav.scrollWidth - 2;
            var m = end ? 'none' : 'linear-gradient(to right,#000 88%,transparent)';
            nav.style.webkitMaskImage = m; nav.style.maskImage = m;
        }, { passive: true });
    })();
</script>
</body>
</html>
