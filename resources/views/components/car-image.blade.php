@props(['car', 'label' => true])

{{--
    Gambar mobil: tampilkan foto asli jika sudah diunggah,
    jika belum tampilkan ilustrasi SVG sesuai tipe bodi & warna mobil.
    Pemakaian: <x-car-image :car="$car" class="absolute inset-0 w-full h-full" />
--}}

@php
    $bodyType = strtolower((string) $car->body_type);
    $shape = match (true) {
        str_contains($bodyType, 'suv') || str_contains($bodyType, 'jeep') || str_contains($bodyType, 'pick') => 'suv',
        str_contains($bodyType, 'mpv') || str_contains($bodyType, 'minibus') || str_contains($bodyType, 'van') => 'mpv',
        str_contains($bodyType, 'sedan') || str_contains($bodyType, 'coupe') => 'sedan',
        default => 'hatchback',
    };

    // Warna bodi diambil dari kolom "color" (bahasa Indonesia), default merah CarCheck
    $colorName = strtolower((string) $car->color);
    $bodyColor = match (true) {
        str_contains($colorName, 'hitam') => '#1f2937',
        str_contains($colorName, 'putih') => '#e5e7eb',
        str_contains($colorName, 'silver') || str_contains($colorName, 'perak') => '#a8b0bc',
        str_contains($colorName, 'abu') || str_contains($colorName, 'grey') || str_contains($colorName, 'gray') => '#6b7280',
        str_contains($colorName, 'biru') => '#2563eb',
        str_contains($colorName, 'hijau') => '#15803d',
        str_contains($colorName, 'kuning') => '#eab308',
        str_contains($colorName, 'oranye') || str_contains($colorName, 'orange') => '#ea580c',
        str_contains($colorName, 'coklat') || str_contains($colorName, 'cokelat') || str_contains($colorName, 'bronze') => '#78350f',
        str_contains($colorName, 'ungu') => '#7c3aed',
        default => '#2e62d6',
    };

    // Path siluet samping (menghadap kanan) untuk tiap tipe bodi, viewBox 400 x 225
    $shapes = [
        'sedan' => [
            'body' => 'M58,164 L58,142 Q60,128 78,124 L134,118 L168,93 Q177,86 190,86 L252,86 Q266,86 277,95 L312,118 L346,124 Q362,128 364,142 L364,164 Z',
            'window' => 'M148,118 L176,98 Q182,93 191,93 L250,93 Q260,93 268,100 L292,118 Z',
            'pillars' => [222],
            'wheels' => [118, 302],
        ],
        'suv' => [
            'body' => 'M54,164 L54,80 Q56,66 72,66 L288,66 Q302,66 311,76 L338,106 Q362,110 365,126 L365,164 Z',
            'window' => 'M70,106 L70,78 Q70,73 76,73 L286,73 Q295,73 302,81 L323,106 Z',
            'pillars' => [150, 232],
            'wheels' => [120, 302],
        ],
        'mpv' => [
            'body' => 'M50,164 L50,86 Q52,72 68,72 L258,72 Q273,72 284,81 L326,114 Q358,118 362,132 L362,164 Z',
            'window' => 'M64,110 L64,82 Q64,79 69,79 L256,79 Q267,79 276,86 L306,110 Z',
            'pillars' => [140, 214],
            'wheels' => [114, 300],
        ],
        'hatchback' => [
            'body' => 'M66,164 L66,102 Q68,84 86,82 L240,82 Q254,82 265,92 L296,116 L336,122 Q354,126 356,140 L356,164 Z',
            'window' => 'M80,116 L81,94 Q82,89 89,89 L237,89 Q247,89 255,96 L279,116 Z',
            'pillars' => [168],
            'wheels' => [122, 292],
        ],
    ];

    $s = $shapes[$shape];
    $uid = 'car'.uniqid();
    $shapeLabel = ['sedan' => 'Sedan', 'suv' => 'SUV', 'mpv' => 'MPV', 'hatchback' => 'Hatchback'][$shape];
@endphp

@php
    // Foto bawaan mobil demo: public/images/cars/<nomor-polisi>.jpg (tidak perlu diatur di database)
    $bundledPhoto = 'images/cars/'.\Illuminate\Support\Str::slug((string) $car->license_plate).'.jpg';
    $photoSrc = null;
    if ($car->photo_url) {
        $photoSrc = str_starts_with($car->photo_url, 'images/') ? asset($car->photo_url) : asset('storage/'.$car->photo_url);
    } elseif (file_exists(public_path($bundledPhoto))) {
        $photoSrc = asset($bundledPhoto);
    }
@endphp

@if ($photoSrc)
    <img src="{{ $photoSrc }}" alt="Foto {{ $car->fullName() }}" loading="lazy"
         {{ $attributes->merge(['class' => 'object-cover']) }}>
@else
    <div {{ $attributes->merge(['class' => 'overflow-hidden']) }}>
        <svg viewBox="0 0 400 225" preserveAspectRatio="xMidYMid slice" class="w-full h-full block" role="img"
             aria-label="Ilustrasi {{ $shapeLabel }} {{ $car->fullName() }}">
            <defs>
                <linearGradient id="{{ $uid }}-bg" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#cfe0fb" />
                    <stop offset="1" stop-color="#eef4fd" />
                </linearGradient>
                <linearGradient id="{{ $uid }}-shade" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#ffffff" stop-opacity="0.28" />
                    <stop offset="0.45" stop-color="#ffffff" stop-opacity="0" />
                    <stop offset="1" stop-color="#000000" stop-opacity="0.35" />
                </linearGradient>
                <linearGradient id="{{ $uid }}-glass" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#7f9cc9" />
                    <stop offset="0.5" stop-color="#2a3f6e" />
                    <stop offset="1" stop-color="#3b5588" />
                </linearGradient>
                <clipPath id="{{ $uid }}-win">
                    <path d="{{ $s['window'] }}" />
                </clipPath>
            </defs>

            {{-- Latar & jalan --}}
            <rect width="400" height="225" fill="url(#{{ $uid }}-bg)" />
            <circle cx="330" cy="42" r="60" fill="#ffffff" opacity="0.55" />
            <rect y="192" width="400" height="33" fill="#dbe6f7" />
            <g stroke="#ffffff" stroke-width="3" stroke-linecap="round">
                <line x1="20" y1="208" x2="70" y2="208" />
                <line x1="120" y1="208" x2="170" y2="208" />
                <line x1="220" y1="208" x2="270" y2="208" />
                <line x1="320" y1="208" x2="370" y2="208" />
            </g>
            <ellipse cx="210" cy="192" rx="170" ry="9" fill="#15244d" opacity="0.22" />

            {{-- Bodi mobil --}}
            <path d="{{ $s['body'] }}" fill="{{ $bodyColor }}" />
            <path d="{{ $s['body'] }}" fill="url(#{{ $uid }}-shade)" stroke="#ffffff" stroke-opacity="0.22" stroke-width="1.5" />
            <path d="{{ $s['window'] }}" fill="url(#{{ $uid }}-glass)" />
            <g clip-path="url(#{{ $uid }}-win)">
                @foreach ($s['pillars'] as $x)
                    <rect x="{{ $x - 3 }}" y="60" width="6" height="70" fill="{{ $bodyColor }}" />
                @endforeach
            </g>
            @foreach ($s['pillars'] as $x)
                <line x1="{{ $x }}" y1="122" x2="{{ $x }}" y2="158" stroke="#000000" stroke-opacity="0.25" stroke-width="1.5" />
            @endforeach

            {{-- Lampu depan, lampu belakang, garis bodi --}}
            <rect x="{{ $shape === 'hatchback' ? 342 : 350 }}" y="{{ $shape === 'sedan' ? 130 : 124 }}" width="12" height="7" rx="3" fill="#fde68a" />
            <rect x="{{ $shape === 'mpv' ? 50 : ($shape === 'suv' ? 54 : ($shape === 'sedan' ? 58 : 66)) }}" y="128" width="6" height="12" rx="2" fill="#f87171" />
            <line x1="{{ $s['wheels'][0] + 34 }}" y1="146" x2="{{ $s['wheels'][1] - 34 }}" y2="146" stroke="#000000" stroke-opacity="0.2" stroke-width="1.5" />

            {{-- Roda --}}
            @foreach ($s['wheels'] as $x)
                <circle cx="{{ $x }}" cy="166" r="31" fill="#0f172a" />
                <circle cx="{{ $x }}" cy="166" r="26" fill="#111827" stroke="#000000" stroke-width="2" />
                <circle cx="{{ $x }}" cy="166" r="15" fill="#94a3b8" />
                <circle cx="{{ $x }}" cy="166" r="15" fill="none" stroke="#e2e8f0" stroke-opacity="0.6" stroke-width="2" stroke-dasharray="4 5" />
                <circle cx="{{ $x }}" cy="166" r="5" fill="#e2e8f0" />
            @endforeach

            @if ($label)
                <g>
                    <rect x="266" y="10" width="124" height="22" rx="11" fill="#ffffff" opacity="0.8" />
                    <text x="328" y="25" text-anchor="middle" font-family="ui-sans-serif, system-ui, sans-serif" font-size="11" font-weight="700" fill="#15244d">Ilustrasi &bull; {{ $shapeLabel }}</text>
                </g>
            @endif
        </svg>
    </div>
@endif