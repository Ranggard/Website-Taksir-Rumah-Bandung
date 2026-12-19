@extends('layouts.app')
@section('title', 'Beranda')

@section('content')
<section class="relative overflow-hidden bg-ink text-white">
    {{-- Garis kontur: simbol ketinggian (MDPL) --}}
    <svg class="absolute inset-0 h-full w-full opacity-40" viewBox="0 0 800 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <filter id="wobble" x="-50%" y="-50%" width="200%" height="200%">
                <feTurbulence type="fractalNoise" baseFrequency="0.008 0.012" numOctaves="2" seed="7" result="n"/>
                <feDisplacementMap in="SourceGraphic" in2="n" scale="70"/>
            </filter>
        </defs>
        <g fill="none" stroke="#6aa17f" stroke-width="1.2" filter="url(#wobble)" transform="translate(620 210)">
            @for ($i = 1; $i <= 14; $i++)
                <ellipse rx="{{ $i * 30 }}" ry="{{ $i * 19 }}"/>
            @endfor
        </g>
    </svg>
    {{-- Ilustrasi rumah di puncak garis kontur (hanya layar lebar, supaya tidak menabrak teks) --}}
    <svg class="pointer-events-none absolute inset-0 hidden h-full w-full lg:block" viewBox="0 0 800 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <g transform="translate(620 210)">
            <circle r="108" fill="#1e5a4b" opacity=".35"/>
            <g transform="scale(.85) translate(-100 -85)">
                <ellipse cx="100" cy="161" rx="86" ry="8" fill="#000" opacity=".28"/>
                {{-- cerobong --}}
                <rect x="138" y="26" width="18" height="40" rx="2" fill="#1e5a4b" stroke="#6aa17f" stroke-width="3"/>
                {{-- badan rumah --}}
                <rect x="30" y="70" width="140" height="88" fill="#edf2ef"/>
                {{-- atap --}}
                <polygon points="12,78 100,14 188,78" fill="#1e5a4b" stroke="#6aa17f" stroke-width="4" stroke-linejoin="round"/>
                <circle cx="100" cy="52" r="11" fill="#e0a526" stroke="#12262a" stroke-width="3"/>
                {{-- jendela --}}
                <g fill="#e0a526" stroke="#12262a" stroke-width="2.5">
                    <rect x="44" y="96" width="32" height="30" rx="3"/>
                    <rect x="124" y="96" width="32" height="30" rx="3"/>
                </g>
                <g stroke="#12262a" stroke-width="2">
                    <path d="M60 96v30M44 111h32"/><path d="M140 96v30M124 111h32"/>
                </g>
                {{-- pintu dan tangga --}}
                <rect x="87" y="106" width="26" height="52" rx="3" fill="#1e5a4b"/>
                <circle cx="107" cy="133" r="2.2" fill="#e0a526"/>
                <rect x="80" y="157" width="40" height="6" rx="2" fill="#6aa17f"/>
                {{-- semak --}}
                <circle cx="24" cy="148" r="15" fill="#2f7a5a"/><circle cx="38" cy="154" r="11" fill="#3f8f6a"/>
                <circle cx="178" cy="146" r="17" fill="#2f7a5a"/><circle cx="162" cy="154" r="11" fill="#3f8f6a"/>
                {{-- label estimasi --}}
                <g transform="translate(112 -12)">
                    <rect width="108" height="24" rx="12" fill="#e0a526"/>
                    <text x="54" y="16" text-anchor="middle" font-family="'Bricolage Grotesque', sans-serif" font-size="9.5" font-weight="700" fill="#12262a">Estimasi harga</text>
                </g>
            </g>
        </g>
    </svg>
    <div class="relative mx-auto max-w-6xl px-5 py-20 md:py-28">
        <h1 class="max-w-2xl font-display text-4xl font-bold leading-tight md:text-6xl">Berapa harga rumah Anda di Bandung Raya?</h1>
        <p class="mt-5 max-w-xl text-lg text-slate-300">Isi data rumah dan alamat. Kami hitung estimasi harganya dengan memperhitungkan ketinggian lokasi, lalu menjelaskan kelebihan, kekurangan, dan proyeksi investasinya.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('predict') }}" class="btn btn-signal">Mulai Prediksi</a>
            <a href="{{ route('map') }}" class="btn border border-white/30 text-white hover:bg-white/10">Lihat peta sebaran harga</a>
        </div>
    </div>
</section>

<section class="mx-auto max-w-6xl px-5 py-14">
    <h2 class="font-display text-2xl font-bold text-ink">Cara memakainya</h2>
    <ol class="mt-6 grid gap-4 md:grid-cols-4">
        @foreach ([
            ['Isi data rumah', 'Luas tanah, luas bangunan, kamar tidur, kamar mandi, dan garasi.'],
            ['Cari lokasi', 'Ketik alamat, pilih saran, lalu ketinggian (MDPL) terisi otomatis.'],
            ['Dapatkan estimasi', 'Harga dihitung dari 8 data utama memakai model machine learning.'],
            ['Baca insight', 'Hasil analisis dan estimasi harga tersimpan otomatis di riwayat.'],
        ] as $i => [$judul, $isi])
            <li class="card">
                <span class="grid h-8 w-8 place-items-center rounded-full bg-pine text-sm font-semibold text-white">{{ $i + 1 }}</span>
                <h3 class="mt-3 font-display text-lg font-bold text-ink">{{ $judul }}</h3>
                <p class="mt-1 text-sm text-slate-600">{{ $isi }}</p>
            </li>
        @endforeach
    </ol>
</section>
@endsection