@extends('layouts.app')

@section('title', 'Dashboard Peminjam')

@php
    $kategorisList = ($kategoris ?? collect())->values();
    $dockTabs = $kategorisList->take(4);
    $bandKategoris = $kategorisList->sortByDesc('alat_count')->values()->take(4);
    $featuredKategoriId = $kategoriUnggulan?->id_kategori ?? $bandKategoris->first()?->id_kategori;

    $heroSlides = [
        [
            'index' => 0,
            'kategori_id' => '',
            'theme' => 'semua',
            'label' => 'Semua Lab',
            'meta' => 'Halo, ' . auth()->user()->username . ' · ' . number_format($totalUnitTersedia ?? 0) . ' unit tersedia',
            'script' => 'Cari. Pinjam. Praktikum.',
            'desc' => 'Periksa ketersediaan ' . number_format($totalAlat) . ' instrumen dari ' . number_format($totalKategori) . ' ruang lab, masukkan ke daftar pinjam, dan pantau persetujuan petugas.',
            'image' => asset('images/origami/hero-peminjam.jpg'),
            'alt' => 'Ilustrasi kertas origami alat laboratorium sekolah di langit biru cerah',
        ],
    ];

    foreach ($dockTabs as $kat) {
        $lowerKat = mb_strtolower($kat->nama_kategori);
        $themeKey = match (true) {
            str_contains($lowerKat, 'biologi') => 'biologi',
            str_contains($lowerKat, 'fisika') => 'fisika',
            str_contains($lowerKat, 'kimia') => 'kimia',
            str_contains($lowerKat, 'komputer') || str_contains($lowerKat, 'jaringan') => 'komputer',
            default => 'multimedia',
        };

        $scriptLine = match ($themeKey) {
            'biologi' => 'Amati. Teliti. Temukan.',
            'fisika' => 'Ukur. Kalibrasi. Buktikan.',
            'kimia' => 'Takar. Uji. Reaksikan.',
            'komputer' => 'Rakit. Hubungkan. Uji.',
            default => 'Rekam. Sajikan. Praktikkan.',
        };

        $unitKat = (int) ($kat->alat_sum_jumlah_tersedia ?? 0);
        $contohAlat = $kat->alat->pluck('nama_alat')->filter()->take(3)->implode(', ');
        $descLine = $contohAlat !== ''
            ? 'Tersedia ' . $contohAlat . ' dengan stok siap pakai untuk kebutuhan praktikum.'
            : 'Periksa ketersediaan seluruh peralatan pada ' . $kat->nama_kategori . ' sebelum mengajukan pinjaman.';

        $customPath = 'images/origami/hero-lab-' . $themeKey . '.jpg';
        $customImageUrl = file_exists(public_path($customPath)) ? asset($customPath) : null;

        $heroSlides[] = [
            'index' => count($heroSlides),
            'kategori_id' => (string) $kat->id_kategori,
            'theme' => $themeKey,
            'label' => $kat->nama_kategori,
            'meta' => $kat->nama_kategori . ' · ' . number_format($unitKat) . ' unit tersedia (' . $kat->alat_count . ' jenis alat)',
            'script' => $scriptLine,
            'desc' => $descLine,
            'image' => $customImageUrl,
            'alt' => 'Ilustrasi kertas origami peralatan ' . $kat->nama_kategori,
        ];
    }

    $heroSlidesJson = array_map(static fn (array $s) => [
        'index' => $s['index'],
        'kategori_id' => $s['kategori_id'],
        'label' => $s['label'],
        'meta' => $s['meta'],
        'script' => $s['script'],
        'desc' => $s['desc'],
    ], $heroSlides);
@endphp

@section('hero')
    <section id="peminjam-hero" class="no-reveal max-w-7xl mx-auto px-4 sm:px-6 pt-5 pb-2" aria-label="Beranda Peminjaman Alat Laboratorium">
        {{-- Hero Banner Biru Langit Origami (Rotasi Otomatis 3 Detik per Ruang Lab) --}}
        <div id="peminjam-hero-stage" class="lp-origami-hero rounded-[22px] overflow-hidden">
            {{-- Lapisan Awan & Bukit Origami Dasar untuk Slide Vektor Lab --}}
            <svg class="absolute inset-0 w-full h-full pointer-events-none select-none" viewBox="0 0 1376 768" preserveAspectRatio="xMaxYMax slice" aria-hidden="true">
                <defs>
                    <linearGradient id="lpCloudSoft" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.92"/>
                        <stop offset="100%" stop-color="#CFE7FE" stop-opacity="0.32"/>
                    </linearGradient>
                </defs>
                <circle cx="590" cy="730" r="165" fill="url(#lpCloudSoft)" opacity="0.52"/>
                <circle cx="725" cy="705" r="145" fill="url(#lpCloudSoft)" opacity="0.6"/>
                <circle cx="1260" cy="310" r="118" fill="#FFFFFF" opacity="0.22"/>
                <circle cx="1320" cy="370" r="140" fill="#FFFFFF" opacity="0.28"/>
                <polygon points="620,768 790,560 940,768" fill="#E4F1FD"/>
                <polygon points="790,560 885,620 940,768" fill="#C4E0FB"/>
                <polygon points="840,768 1030,520 1190,768" fill="#F4F9FF"/>
                <polygon points="1030,520 1125,640 1190,768" fill="#CCE4FC"/>
                <polygon points="1080,768 1265,545 1376,710 1376,768" fill="#FFFFFF"/>
                <polygon points="1265,545 1320,655 1376,768 1205,768" fill="#D5E9FD"/>
            </svg>

            {{-- Slide Visual Origami per Lab --}}
            <div class="absolute inset-0 pointer-events-none select-none" aria-hidden="true">
                @foreach ($heroSlides as $slide)
                    <div
                        data-hero-slide="{{ $slide['index'] }}"
                        class="lp-hero-slide {{ $slide['index'] === 0 ? 'is-active' : '' }}"
                    >
                        @if ($slide['image'])
                            <img
                                src="{{ $slide['image'] }}"
                                alt="{{ $slide['alt'] }}"
                                width="1376"
                                height="768"
                                @if ($slide['index'] === 0) fetchpriority="high" @else loading="lazy" @endif
                                decoding="async"
                                class="w-full h-full object-cover object-right"
                            >
                        @elseif ($slide['theme'] === 'biologi')
                            <svg class="w-full h-full" viewBox="0 0 1376 768" preserveAspectRatio="xMaxYMid slice">
                                <path d="M680 420 C755 420, 805 355, 825 305 C845 250, 795 210, 770 255 C748 295, 795 348, 875 312 C928 288, 975 248, 1015 220" fill="none" stroke="#FFFFFF" stroke-opacity="0.78" stroke-width="3.5" stroke-dasharray="10 10" stroke-linecap="round"/>
                                <g transform="translate(1015, 72) rotate(-8)">
                                    <polygon points="0,78 265,0 130,140" fill="#FFFFFF"/>
                                    <polygon points="265,0 130,140 102,164 90,104" fill="#CBE3FC"/>
                                    <polygon points="265,0 90,104 0,78" fill="#EEF6FF"/>
                                </g>
                                <g transform="translate(835, 195)">
                                    <polygon points="118,16 164,34 110,178 64,160" fill="#FFFFFF"/>
                                    <polygon points="164,34 186,50 132,188 110,178" fill="#C2DFFA"/>
                                    <polygon points="134,8 194,28 184,48 124,28" fill="#EBF5FF"/>
                                    <polygon points="132,140 200,180 194,282 146,302 140,240 162,210 118,178" fill="#FFFFFF"/>
                                    <polygon points="200,180 194,282 164,288 170,202" fill="#C8E2FB"/>
                                    <polygon points="38,220 158,248 150,270 30,242" fill="#FFFFFF"/>
                                    <polygon points="26,302 214,302 202,342 14,342" fill="#E3F0FD"/>
                                    <polygon points="116,302 214,302 202,342 116,342" fill="#C4E0FB"/>
                                    <circle cx="170" cy="222" r="22" fill="#FFFFFF" stroke="#9AC8F7" stroke-width="3"/>
                                </g>
                                <g transform="translate(1095, 290)">
                                    <polygon points="74,22 126,44 148,96 126,148 74,170 22,148 0,96 22,44" fill="#FFFFFF"/>
                                    <polygon points="74,40 112,56 126,96 112,136 74,152 36,136 22,96 36,56" fill="#D5EAFF"/>
                                    <polygon points="120,142 192,214 174,232 102,160" fill="#C2DFFA"/>
                                </g>
                                <g transform="translate(715, 455)">
                                    <polygon points="0,52 72,24 144,52 72,80" fill="#FFFFFF"/>
                                    <polygon points="0,52 72,80 144,52 144,76 72,104 0,76" fill="#CBE3FC"/>
                                    <circle cx="58" cy="52" r="8" fill="#147EEB" opacity="0.55"/>
                                    <circle cx="88" cy="46" r="5.5" fill="#147EEB" opacity="0.45"/>
                                </g>
                            </svg>
                        @elseif ($slide['theme'] === 'fisika')
                            <svg class="w-full h-full" viewBox="0 0 1376 768" preserveAspectRatio="xMaxYMid slice">
                                <g transform="translate(1035, 62) rotate(-6)">
                                    <polygon points="0,72 250,0 122,132" fill="#FFFFFF"/>
                                    <polygon points="250,0 122,132 94,154 84,96" fill="#CBE3FC"/>
                                    <polygon points="250,0 84,96 0,72" fill="#EEF6FF"/>
                                </g>
                                <g transform="translate(785, 230)">
                                    <polygon points="0,36 320,36 320,250 0,250" fill="#FFFFFF"/>
                                    <polygon points="320,36 352,60 352,272 320,250" fill="#C2DFFA"/>
                                    <polygon points="26,66 206,66 206,198 26,198" fill="#DCECFB"/>
                                    <polyline points="38,132 68,132 88,82 112,178 136,92 160,162 180,132 198,132" fill="none" stroke="#0F6CD8" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="250" cy="96" r="18" fill="#EEF6FF" stroke="#9AC8F7" stroke-width="3"/>
                                    <circle cx="294" cy="96" r="18" fill="#CBE3FC"/>
                                    <circle cx="250" cy="158" r="18" fill="#CBE3FC"/>
                                    <circle cx="294" cy="158" r="18" fill="#EEF6FF" stroke="#9AC8F7" stroke-width="3"/>
                                    <rect x="64" y="10" width="192" height="26" rx="6" fill="#E4F1FD"/>
                                </g>
                                <g transform="translate(1165, 285)">
                                    <polygon points="0,0 124,0 124,208 0,208" fill="#FFFFFF"/>
                                    <polygon points="124,0 144,18 144,224 124,208" fill="#C4E0FB"/>
                                    <polygon points="20,24 104,24 104,72 20,72" fill="#D5EAFF"/>
                                    <circle cx="62" cy="134" r="30" fill="#EEF6FF" stroke="#9AC8F7" stroke-width="3"/>
                                    <line x1="62" y1="134" x2="82" y2="114" stroke="#0F6CD8" stroke-width="4.5" stroke-linecap="round"/>
                                </g>
                            </svg>
                        @elseif ($slide['theme'] === 'kimia')
                            <svg class="w-full h-full" viewBox="0 0 1376 768" preserveAspectRatio="xMaxYMid slice">
                                <g transform="translate(1010, 64) rotate(-9)">
                                    <polygon points="0,76 260,0 128,136" fill="#FFFFFF"/>
                                    <polygon points="260,0 128,136 98,160 88,100" fill="#CBE3FC"/>
                                    <polygon points="260,0 88,100 0,76" fill="#EEF6FF"/>
                                </g>
                                <g transform="translate(865, 215)">
                                    <polygon points="84,22 146,22 146,130 84,130" fill="#F4F9FF"/>
                                    <polygon points="115,22 146,22 146,130 115,130" fill="#CBE3FC"/>
                                    <polygon points="84,130 146,130 222,292 115,328 8,292" fill="#FFFFFF"/>
                                    <polygon points="115,130 146,130 222,292 115,328" fill="#C4E0FB"/>
                                    <polygon points="52,216 178,216 208,282 115,316 22,282" fill="#8BC4FA" opacity="0.58"/>
                                    <polygon points="72,10 158,10 152,24 78,24" fill="#FFFFFF"/>
                                </g>
                                <g transform="translate(740, 285)">
                                    <polygon points="24,14 82,14 82,242 24,242" fill="#FFFFFF"/>
                                    <polygon points="53,14 82,14 82,242 53,242" fill="#D2E7FD"/>
                                    <polygon points="6,242 100,242 110,260 0,260" fill="#E4F1FD"/>
                                    <line x1="34" y1="68" x2="56" y2="68" stroke="#7EB6F0" stroke-width="3"/>
                                    <line x1="34" y1="114" x2="56" y2="114" stroke="#7EB6F0" stroke-width="3"/>
                                    <line x1="34" y1="160" x2="56" y2="160" stroke="#7EB6F0" stroke-width="3"/>
                                </g>
                                <g transform="translate(1110, 310)">
                                    <polygon points="0,64 192,64 192,86 0,86" fill="#E4F1FD"/>
                                    <polygon points="0,192 192,192 192,214 0,214" fill="#CBE3FC"/>
                                    <rect x="26" y="16" width="32" height="174" rx="16" fill="#FFFFFF" stroke="#B7D7F7" stroke-width="2"/>
                                    <rect x="80" y="6" width="32" height="184" rx="16" fill="#EEF6FF" stroke="#9AC8F7" stroke-width="2"/>
                                    <rect x="134" y="24" width="32" height="166" rx="16" fill="#FFFFFF" stroke="#B7D7F7" stroke-width="2"/>
                                    <rect x="85" y="96" width="22" height="82" rx="11" fill="#7CC0FA" opacity="0.72"/>
                                </g>
                            </svg>
                        @else
                            <svg class="w-full h-full" viewBox="0 0 1376 768" preserveAspectRatio="xMaxYMid slice">
                                <path d="M975 188 C1012 152, 1072 152, 1110 188" fill="none" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round" opacity="0.88"/>
                                <path d="M1002 216 C1026 196, 1058 196, 1082 216" fill="none" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round" opacity="0.95"/>
                                <g transform="translate(815, 290)">
                                    <polygon points="56,74 74,74 64,-34 46,-24" fill="#FFFFFF"/>
                                    <polygon points="278,74 296,74 306,-34 288,-24" fill="#D5E9FD"/>
                                    <polygon points="0,96 352,96 322,182 30,182" fill="#FFFFFF"/>
                                    <polygon points="30,182 322,182 322,224 30,224" fill="#C4E0FB"/>
                                    <circle cx="78" cy="203" r="8" fill="#0F6CD8"/>
                                    <circle cx="108" cy="203" r="8" fill="#60A5FA"/>
                                    <rect x="184" y="191" width="24" height="22" rx="3" fill="#FFFFFF"/>
                                    <rect x="220" y="191" width="24" height="22" rx="3" fill="#FFFFFF"/>
                                    <rect x="256" y="191" width="24" height="22" rx="3" fill="#FFFFFF"/>
                                </g>
                                <g transform="translate(1190, 270)">
                                    <polygon points="0,18 118,18 118,218 0,218" fill="#FFFFFF"/>
                                    <polygon points="118,18 140,36 140,234 118,218" fill="#CBE3FC"/>
                                    <circle cx="36" cy="60" r="7" fill="#0F6CD8"/>
                                    <circle cx="36" cy="88" r="7" fill="#60A5FA"/>
                                    <circle cx="36" cy="116" r="7" fill="#0F6CD8"/>
                                    <circle cx="82" cy="60" r="7" fill="#60A5FA"/>
                                    <circle cx="82" cy="88" r="7" fill="#0F6CD8"/>
                                    <circle cx="82" cy="116" r="7" fill="#60A5FA"/>
                                    <rect x="26" y="152" width="66" height="36" rx="6" fill="#DCECFB"/>
                                </g>
                            </svg>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="lp-origami-hero-scrim absolute inset-0 z-[3] pointer-events-none" aria-hidden="true"></div>

            {{-- Kontrol Jeda / Putar Slider 3 Detik (Aksesibilitas R-39) --}}
            @if (count($heroSlides) > 1)
                <div class="relative z-10 px-6 pt-5 sm:p-0 sm:absolute sm:top-5 sm:right-6 flex items-center justify-end gap-2">
                    <span
                        id="hero-slide-counter"
                        class="text-[11px] font-mono font-bold text-white/95 lp-tabular px-2.5 py-1 rounded-lg bg-[#094CA3]/65"
                        aria-live="polite"
                    >
                        1/{{ count($heroSlides) }}
                    </span>
                    <button
                        type="button"
                        id="hero-slider-toggle"
                        aria-pressed="false"
                        aria-label="Jeda pergantian gambar hero otomatis"
                        class="lp-hero-slider-btn min-h-[44px] px-3.5 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5"
                    >
                        <svg id="hero-icon-pause" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <rect x="6" y="4" width="4" height="16" rx="1"/>
                            <rect x="14" y="4" width="4" height="16" rx="1"/>
                        </svg>
                        <svg id="hero-icon-play" class="w-3.5 h-3.5 shrink-0 hidden" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <polygon points="6,4 20,12 6,20"/>
                        </svg>
                        <span id="hero-slider-toggle-label">Jeda</span>
                    </button>
                </div>
            @endif

            <div class="relative z-10 px-6 sm:px-10 lg:px-12 pt-3 sm:pt-11 pb-16 sm:pb-20 max-w-2xl text-white">
                <p id="hero-slide-meta" class="lp-hero-copy-swap text-xs sm:text-sm font-semibold text-white/95 tracking-wide">
                    {{ $heroSlides[0]['meta'] }}
                </p>

                <h1 class="mt-2.5 text-3xl sm:text-4xl lg:text-[2.85rem] font-extrabold uppercase tracking-tight leading-[1.06] text-white">
                    Pinjam Alat<br>Laboratorium
                </h1>

                <p id="hero-slide-script" class="lp-hero-script lp-hero-copy-swap mt-1.5 text-2xl sm:text-[1.85rem] leading-tight text-white">
                    {{ $heroSlides[0]['script'] }}
                </p>

                <p id="hero-slide-desc" class="lp-hero-copy-swap mt-3 text-xs sm:text-sm text-white/95 max-w-md leading-relaxed min-h-[3.75rem] sm:min-h-[4.35rem] line-clamp-3">
                    {{ $heroSlides[0]['desc'] }}
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('peminjam.katalog.index') }}"
                        class="lp-hero-cta-white hero-keep-light inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-xl text-xs sm:text-sm font-bold"
                    >
                        <span>Buka Katalog Alat</span>
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 2L11 13"/>
                            <path d="M22 2L15 22L11 13L2 9L22 2Z"/>
                        </svg>
                    </a>

                    <button
                        type="button"
                        id="hero-btn-panduan"
                        class="lp-hero-cta-outline inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-xl text-xs sm:text-sm font-semibold"
                    >
                        <span>Panduan Pinjam</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Bilah Pencarian Tab Bertumpuk (Tersinkronisasi dengan Slider Hero 3 Detik) --}}
        <div class="lp-dock-shell -mt-9 sm:-mt-11 mx-1 sm:mx-6">
            {{-- Tab Ruang Laboratorium --}}
            <div class="lp-no-scrollbar flex items-end gap-1 overflow-x-auto pb-0" role="tablist" aria-label="Pilih ruang laboratorium untuk pencarian">
                <button
                    type="button"
                    role="tab"
                    data-hero-lab-tab=""
                    data-hero-slide-idx="0"
                    aria-selected="true"
                    class="lp-dock-tab is-active min-h-[44px] px-4 rounded-t-xl text-xs whitespace-nowrap inline-flex items-center gap-2 shrink-0"
                >
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                    </svg>
                    <span>Semua Lab</span>
                    <span class="lp-tab-progress" data-hero-tab-progress="0" aria-hidden="true"></span>
                </button>

                @foreach ($dockTabs as $kat)
                    <button
                        type="button"
                        role="tab"
                        data-hero-lab-tab="{{ $kat->id_kategori }}"
                        data-hero-slide-idx="{{ $loop->iteration }}"
                        aria-selected="false"
                        class="lp-dock-tab min-h-[44px] px-4 rounded-t-xl text-xs font-medium whitespace-nowrap inline-flex items-center gap-1.5 shrink-0"
                    >
                        <span>{{ $kat->nama_kategori }}</span>
                        <span class="lp-tabular text-[11px] opacity-80">({{ $kat->alat_count }})</span>
                        <span class="lp-tab-progress" data-hero-tab-progress="{{ $loop->iteration }}" aria-hidden="true"></span>
                    </button>
                @endforeach
            </div>

            {{-- Form Pencarian Cepat Katalog --}}
            <form
                id="peminjam-hero-search-form"
                action="{{ route('peminjam.katalog.index') }}"
                method="GET"
                class="lp-dock-bar rounded-b-2xl rounded-tr-2xl p-3.5 sm:p-4 flex flex-col lg:flex-row lg:items-end gap-3"
            >
                <div class="flex-1 min-w-0">
                    <label for="hero-search-q" class="block text-[11px] font-semibold text-[#475D7A] lp-origami-muted mb-1">
                        Nama Alat Praktikum
                    </label>
                    <input
                        id="hero-search-q"
                        type="search"
                        name="q"
                        placeholder="Mikroskop, osiloskop, erlenmeyer, kamera..."
                        class="w-full min-h-[44px] rounded-xl border border-[#D8E7F8] bg-[#F8FBFF] px-3.5 text-sm text-[#142642] placeholder-[#5B708B] focus:bg-white focus:border-[#0F6CD8] transition"
                    >
                </div>

                <div class="w-full lg:w-56 min-w-0 shrink-0">
                    <label for="hero-search-kategori" class="block text-[11px] font-semibold text-[#475D7A] lp-origami-muted mb-1">
                        Ruang Laboratorium
                    </label>
                    <select
                        id="hero-search-kategori"
                        name="kategori"
                        class="w-full min-h-[44px] rounded-xl border border-[#D8E7F8] bg-[#F8FBFF] px-3 text-sm text-[#142642] focus:bg-white focus:border-[#0F6CD8] transition"
                    >
                        <option value="">Semua Ruang Lab ({{ $totalAlat }})</option>
                        @foreach ($kategorisList as $kat)
                            <option value="{{ $kat->id_kategori }}">{{ $kat->nama_kategori }} ({{ $kat->alat_count }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-end gap-2.5 shrink-0">
                    <div class="min-w-0">
                        <span class="block text-[11px] font-semibold text-[#475D7A] lp-origami-muted mb-1">
                            Keranjang Pinjam
                        </span>
                        <a
                            href="{{ route('peminjam.daftar-pinjam.index') }}"
                            data-dashboard-bag-cta
                            class="w-full sm:w-auto min-h-[44px] px-4 rounded-xl border border-[#D8E7F8] bg-[#EAF3FE] hover:border-[#0F6CD8] text-[#0B5CC0] lp-origami-surface-soft lp-origami-accent text-xs font-bold inline-flex items-center justify-center whitespace-nowrap lp-tabular transition"
                        >
                            <span>Daftar Pinjam ({{ $jumlahDaftarPinjam }})</span>
                        </a>
                    </div>

                    <button
                        type="submit"
                        class="lp-azure-btn w-full sm:w-auto min-h-[44px] px-5 rounded-xl text-xs sm:text-sm font-bold inline-flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0"
                    >
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <line x1="20" y1="20" x2="16.2" y2="16.2"/>
                        </svg>
                        <span>Cari Alat</span>
                    </button>
                </div>
            </form>
        </div>
    </section>
@endsection

@section('content')
    <div class="space-y-10 pb-6">
        {{-- 4 Ubin Kertas Origami Ringkasan Status Peminjam (Data Nyata PostgreSQL) --}}
        <section aria-label="Ringkasan Status Peminjaman" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-2">
            <a
                href="{{ route('peminjam.peminjaman-saya.index', ['status' => 'disetujui']) }}"
                class="lp-paper-card group flex items-start gap-3.5 p-4 pr-7 rounded-2xl h-full"
            >
                <div class="lp-paper-tile w-14 h-14 rounded-xl flex items-center justify-center shrink-0 text-[#0F6CD8] lp-origami-accent">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                        <line x1="12" y1="22.08" x2="12" y2="12"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-[#142642] lp-origami-ink">Sedang Dipinjam</p>
                    <p class="text-base font-extrabold text-[#0B5CC0] lp-origami-accent lp-tabular mt-0.5">{{ number_format($ringkasan['sedang_dipinjam']) }} Transaksi</p>
                    <p class="text-xs text-[#475D7A] lp-origami-muted mt-0.5 line-clamp-2">{{ $ringkasanAktifSubtext }}</p>
                </div>
            </a>

            <a
                href="{{ route('peminjam.peminjaman-saya.index', ['status' => 'menunggu']) }}"
                class="lp-paper-card group flex items-start gap-3.5 p-4 pr-7 rounded-2xl h-full"
            >
                <div class="lp-paper-tile w-14 h-14 rounded-xl flex items-center justify-center shrink-0 text-[#0F6CD8] lp-origami-accent">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <polyline points="12 7 12 12 15 14"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-[#142642] lp-origami-ink">Menunggu Persetujuan</p>
                    <p class="text-base font-extrabold text-[#0B5CC0] lp-origami-accent lp-tabular mt-0.5">{{ number_format($ringkasan['menunggu']) }} Pengajuan</p>
                    <p class="text-xs text-[#475D7A] lp-origami-muted mt-0.5 line-clamp-2">
                        {{ $ringkasan['menunggu'] > 0 ? 'Sedang menunggu verifikasi petugas lab' : 'Tidak ada pengajuan di antrean' }}
                    </p>
                </div>
            </a>

            <a
                href="{{ route('peminjam.peminjaman-saya.index') }}"
                class="lp-paper-card group flex items-start gap-3.5 p-4 pr-7 rounded-2xl h-full"
            >
                <div class="lp-paper-tile w-14 h-14 rounded-xl flex items-center justify-center shrink-0 text-[#0F6CD8] lp-origami-accent">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                        <rect x="9" y="3" width="6" height="4" rx="1"/>
                        <path d="M9 14l2 2 4-4"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-[#142642] lp-origami-ink">Total Riwayat</p>
                    <p class="text-base font-extrabold text-[#0B5CC0] lp-origami-accent lp-tabular mt-0.5">{{ number_format($ringkasan['total_riwayat']) }} Transaksi</p>
                    <p class="text-xs text-[#475D7A] lp-origami-muted mt-0.5">
                        {{ number_format($ringkasan['selesai']) }} selesai dikembalikan
                    </p>
                </div>
            </a>

            <a
                href="{{ route('peminjam.katalog.index') }}"
                class="lp-paper-card group flex items-start gap-3.5 p-4 pr-7 rounded-2xl h-full"
            >
                <div class="lp-paper-tile w-14 h-14 rounded-xl flex items-center justify-center shrink-0 text-[#0F6CD8] lp-origami-accent">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 3h6"/>
                        <path d="M10 3v6.5L5.2 18.2A2 2 0 0 0 7 21h10a2 2 0 0 0 1.8-2.8L14 9.5V3"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-[#142642] lp-origami-ink">Ketersediaan Inventaris</p>
                    <p class="text-base font-extrabold text-[#0B5CC0] lp-origami-accent lp-tabular mt-0.5">{{ number_format($totalUnitTersedia ?? 0) }} Unit Siap</p>
                    <p class="text-xs text-[#475D7A] lp-origami-muted mt-0.5">
                        Tersebar di {{ number_format($totalKategori) }} ruang laboratorium
                    </p>
                </div>
            </a>
        </section>

        {{-- Section Alat Laboratorium Terpopuler (Kartu Sudut Lipat Origami) --}}
        <section id="katalog-populer" class="space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold uppercase tracking-wide text-[#142642] lp-origami-ink">
                        Alat Laboratorium Terpopuler
                    </h2>
                    <p class="text-xs sm:text-sm text-[#475D7A] lp-origami-muted mt-1">
                        Instrumen yang paling sering dipinjam siswa beserta jumlah stok saat ini.
                    </p>
                </div>
                <a
                    href="{{ route('peminjam.katalog.index') }}"
                    class="inline-flex items-center gap-2 min-h-[44px] px-3 rounded-xl text-xs sm:text-sm font-bold text-[#0B5CC0] lp-origami-accent hover:bg-[#EAF3FE] dark:hover:bg-[#18263F] transition"
                >
                    <span>Lihat Semua Alat ({{ $totalAlat }})</span>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                @forelse ($alatPopuler as $alat)
                    @php
                        $stok = (int) $alat->jumlah_tersedia;
                        $diKeranjang = (int) ($daftarPinjam[$alat->id_alat] ?? 0);
                        $habis = $stok <= 0;
                        $menipis = $stok > 0 && $stok <= 3;
                        $maksTercapai = !$habis && $diKeranjang >= $stok;

                        if ($habis) {
                            $statusLabel = 'Habis';
                            $statusBadgeClass = 'bg-[#B91C1C] text-white';
                            $stokTextClass = 'text-[#B91C1C] dark:text-[#FCA5A5]';
                        } elseif ($menipis) {
                            $statusLabel = 'Stok Menipis';
                            $statusBadgeClass = 'bg-[#B45309] text-white';
                            $stokTextClass = 'text-[#92400E] dark:text-[#FCD34D]';
                        } else {
                            $statusLabel = 'Tersedia';
                            $statusBadgeClass = 'bg-[#15803D] text-white';
                            $stokTextClass = 'text-[#0B5CC0] lp-origami-accent';
                        }

                        $kodeAlat = 'ALT-' . str_pad((string) $alat->id_alat, 3, '0', STR_PAD_LEFT);
                        $kaliDipinjam = (int) $alat->detail_peminjaman_count;
                    @endphp

                    <article
                        data-cart-card="{{ $alat->id_alat }}"
                        data-max-stok="{{ $stok }}"
                        class="lp-paper-card rounded-2xl p-3.5 flex flex-col justify-between"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px] text-[#475D7A] lp-origami-muted mb-2.5 pr-4">
                                <span class="font-mono font-bold lp-tabular">{{ $kodeAlat }}</span>
                                <span
                                    data-cart-badge-pill
                                    class="{{ $diKeranjang > 0 ? '' : 'hidden' }} px-2 py-0.5 rounded-md bg-[#142642] text-white text-[10px] font-semibold lp-tabular"
                                >
                                    {{ $diKeranjang }} di daftar
                                </span>
                            </div>

                            <a
                                href="{{ route('peminjam.katalog.show', $alat) }}"
                                class="block rounded-xl bg-[#EAF3FE] lp-origami-surface-soft border border-[#DCE9F8] aspect-[4/3] flex items-center justify-center mb-3 overflow-hidden relative"
                            >
                                <x-alat-illustration
                                    :alat-id="$alat->id_alat"
                                    :kategori="$alat->kategori?->nama_kategori ?? ''"
                                    :nama-alat="$alat->nama_alat"
                                    :fill="true"
                                    class="w-full h-full object-cover"
                                />
                            </a>

                            <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide {{ $statusBadgeClass }}">
                                {{ $statusLabel }}
                            </span>

                            <h3 class="mt-2">
                                <a
                                    href="{{ route('peminjam.katalog.show', $alat) }}"
                                    class="text-sm font-bold text-[#142642] lp-origami-ink hover:text-[#0B5CC0] dark:hover:text-[#7CC4FA] transition line-clamp-2 leading-snug"
                                >
                                    {{ $alat->nama_alat }}
                                </a>
                            </h3>

                            <p class="text-xs text-[#475D7A] lp-origami-muted mt-0.5 truncate">
                                {{ $alat->kategori?->nama_kategori ?? 'Umum' }}
                            </p>

                            <div class="mt-2.5 flex items-baseline justify-between gap-2">
                                <span class="text-sm font-extrabold lp-tabular {{ $stokTextClass }}">
                                    {{ $habis ? '0 unit' : $stok . ' unit' }}
                                </span>
                                <span class="text-[11px] text-[#475D7A] lp-origami-muted lp-tabular">
                                    {{ $kaliDipinjam > 0 ? $kaliDipinjam . 'x dipinjam' : 'Siap pakai' }}
                                </span>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('peminjam.daftar-pinjam.tambah') }}" data-async-cart-add="dashboard" class="mt-3.5 pt-3 border-t border-[#E6F0FB] lp-origami-divider">
                            @csrf
                            <input type="hidden" name="id_alat" value="{{ $alat->id_alat }}">
                            <input type="hidden" name="jumlah" value="1">
                            <button
                                type="submit"
                                @disabled($habis || $maksTercapai)
                                class="w-full min-h-[44px] px-3 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition {{ ($habis || $maksTercapai) ? 'bg-[#F1F6FC] dark:bg-[#18263F] border border-[#D8E7F8] dark:border-[#2A3D5E] text-[#475D7A] dark:text-[#A6BAD4]' : 'lp-azure-btn' }}"
                            >
                                @if ($habis)
                                    <span>Stok Habis</span>
                                @elseif ($maksTercapai)
                                    <span>Maks. di Daftar</span>
                                @else
                                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <line x1="12" y1="5" x2="12" y2="19"/>
                                        <line x1="5" y1="12" x2="19" y2="12"/>
                                    </svg>
                                    <span>Pinjam</span>
                                @endif
                            </button>
                        </form>
                    </article>
                @empty
                    <div class="col-span-full lp-paper-card rounded-2xl p-10 text-center space-y-3">
                        <p class="text-sm font-bold text-[#142642] lp-origami-ink">Belum ada data alat laboratorium di inventaris.</p>
                        <p class="text-xs text-[#475D7A] lp-origami-muted">Hubungi petugas laboratorium apabila daftar peralatan belum muncul.</p>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Pita Biru Origami: Ruang Laboratorium & Stok (Adaptasi Tema LabPinjam dari Pita Biru Referensi) --}}
        @if ($bandKategoris->isNotEmpty())
            <section aria-label="Ruang Laboratorium dan Ketersediaan Alat" class="lp-origami-band rounded-[22px] overflow-hidden">
                <img
                    src="{{ asset('images/origami/band-origami-bg.jpg') }}"
                    alt=""
                    width="1376"
                    height="768"
                    loading="lazy"
                    decoding="async"
                    class="absolute inset-0 w-full h-full object-cover object-center pointer-events-none select-none"
                >
                <div class="lp-origami-band-scrim absolute inset-0 pointer-events-none" aria-hidden="true"></div>

                <div class="relative z-10 p-6 sm:p-8 lg:p-10 space-y-6">
                    <div class="flex flex-wrap items-end justify-between gap-3 text-white">
                        <div>
                            <h2 class="text-lg sm:text-2xl font-extrabold uppercase tracking-wide text-white">
                                Ruang Laboratorium
                            </h2>
                            <p class="text-xs sm:text-sm text-white/95 mt-1 max-w-xl">
                                Pilih ruangan laboratorium untuk melihat rincian alat dan total stok unit yang siap digunakan.
                            </p>
                        </div>
                        <a
                            href="{{ route('peminjam.katalog.index') }}"
                            class="lp-hero-cta-outline inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl text-xs font-bold"
                        >
                            Lihat Semua {{ $totalKategori }} Ruang Lab
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
                        @foreach ($bandKategoris as $kat)
                            @php
                                $isFeatured = $kat->id_kategori === $featuredKategoriId;
                                $unitTersediaKat = (int) ($kat->alat_sum_jumlah_tersedia ?? 0);
                            @endphp
                            <div class="lp-origami-band-card rounded-2xl p-5 flex flex-col justify-between {{ $isFeatured ? 'ring-2 ring-white/90' : '' }}">
                                @if ($isFeatured)
                                    <span class="inline-flex self-start mb-3 px-2.5 py-1 rounded-md bg-[#0F6CD8] text-white text-[11px] font-bold">
                                        Terbanyak Alat
                                    </span>
                                @endif

                                <div>
                                    <h3 class="text-base font-extrabold text-[#142642] lp-origami-ink">
                                        {{ $kat->nama_kategori }}
                                    </h3>
                                    <p class="text-xs text-[#475D7A] lp-origami-muted mt-0.5 lp-tabular">
                                        {{ $kat->alat_count }} jenis peralatan terdaftar
                                    </p>

                                    <div class="mt-4 pb-4 border-b border-[#E6F0FB] lp-origami-divider">
                                        <p class="text-2xl sm:text-3xl font-extrabold text-[#0B5CC0] lp-origami-accent lp-tabular">
                                            {{ number_format($unitTersediaKat) }}
                                        </p>
                                        <p class="text-xs font-semibold text-[#475D7A] lp-origami-muted">
                                            unit tersedia di ruangan
                                        </p>
                                    </div>

                                    <ul class="mt-4 space-y-2 text-xs text-[#142642] lp-origami-ink">
                                        @forelse ($kat->alat->take(3) as $itemAlat)
                                            <li class="flex items-start gap-2">
                                                <svg class="w-4 h-4 shrink-0 text-[#0F6CD8] lp-origami-accent mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="20 6 9 17 4 12"/>
                                                </svg>
                                                <span class="leading-snug">
                                                    {{ $itemAlat->nama_alat }}
                                                    <span class="text-[#475D7A] lp-origami-muted lp-tabular">({{ (int) $itemAlat->jumlah_tersedia }} unit)</span>
                                                </span>
                                            </li>
                                        @empty
                                            <li class="text-[#475D7A] lp-origami-muted">Belum ada alat pada kategori ini.</li>
                                        @endforelse
                                    </ul>
                                </div>

                                <a
                                    href="{{ route('peminjam.katalog.index', ['kategori' => $kat->id_kategori]) }}"
                                    class="mt-5 w-full min-h-[44px] px-4 rounded-xl text-xs font-bold inline-flex items-center justify-center transition {{ $isFeatured ? 'lp-azure-btn' : 'border border-[#BBD6F5] dark:border-[#2A3D5E] text-[#0B5CC0] lp-origami-accent hover:bg-[#EAF3FE] dark:hover:bg-[#18263F]' }}"
                                >
                                    Lihat Alat {{ $kat->nama_kategori }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Strip Putih Origami: Alur Peminjaman 3 Langkah Nyata --}}
        <section aria-label="Alur Peminjaman Alat Laboratorium" class="lp-paper-card rounded-[22px] p-6 sm:p-8">
            <div class="text-center max-w-xl mx-auto">
                <h2 class="text-lg sm:text-xl font-extrabold uppercase tracking-wide text-[#142642] lp-origami-ink">
                    Alur Peminjaman Lab
                </h2>
                <p class="text-xs sm:text-sm text-[#475D7A] lp-origami-muted mt-1">
                    Tiga langkah resmi peminjaman sampai pengembalian peralatan di sekolah.
                </p>
            </div>

            <div class="mt-7 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="flex items-start gap-4">
                    <div class="lp-paper-tile w-14 h-14 rounded-xl flex items-center justify-center shrink-0">
                        <svg class="w-8 h-8" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                            <polygon points="8,10 26,6 32,24 14,34" fill="#EAF3FE" stroke="#0F6CD8" stroke-width="1.8" stroke-linejoin="round"/>
                            <polygon points="26,6 32,24 20,20" fill="#BFDDFC" stroke="#0F6CD8" stroke-width="1.4" stroke-linejoin="round"/>
                            <circle cx="18" cy="20" r="4" fill="#0F6CD8"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-[#142642] lp-origami-ink">1. Pilih Alat di Katalog</h3>
                        <p class="text-xs text-[#475D7A] lp-origami-muted mt-1 leading-relaxed">
                            Cek stok tersedia per ruangan lalu tambahkan satu atau beberapa alat ke Daftar Pinjam.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-4">
                    <div class="lp-paper-tile w-14 h-14 rounded-xl flex items-center justify-center shrink-0">
                        <svg class="w-8 h-8" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                            <polygon points="7,12 22,7 33,15 18,33" fill="#EAF3FE" stroke="#0F6CD8" stroke-width="1.8" stroke-linejoin="round"/>
                            <polygon points="22,7 33,15 19,21" fill="#BFDDFC" stroke="#0F6CD8" stroke-width="1.4" stroke-linejoin="round"/>
                            <polyline points="14,21 18,25 26,16" stroke="#0F6CD8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-[#142642] lp-origami-ink">2. Ajukan &amp; Verifikasi Petugas</h3>
                        <p class="text-xs text-[#475D7A] lp-origami-muted mt-1 leading-relaxed">
                            Tentukan tanggal pinjam lalu kirim pengajuan. Stok dikurangi otomatis setelah petugas menyetujui.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-4">
                    <div class="lp-paper-tile w-14 h-14 rounded-xl flex items-center justify-center shrink-0">
                        <svg class="w-8 h-8" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                            <polygon points="6,20 33,9 24,32 18,22" fill="#EAF3FE" stroke="#0F6CD8" stroke-width="1.8" stroke-linejoin="round"/>
                            <polygon points="33,9 18,22 24,32" fill="#BFDDFC" stroke="#0F6CD8" stroke-width="1.4" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-[#142642] lp-origami-ink">3. Kembalikan Maks. 3 Hari</h3>
                        <p class="text-xs text-[#475D7A] lp-origami-muted mt-1 leading-relaxed">
                            Ajukan pengembalian dari menu Peminjaman Saya lalu serahkan fisik alat ke petugas tepat waktu.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Pita Bawah Biru Origami: Statistik Inventaris Nyata & SOP Resmi (Tanpa Testimoni Palsu) --}}
        <section aria-label="Ringkasan Inventaris dan Panduan Peminjaman Lab" class="lp-origami-summary rounded-[22px] p-6 sm:p-8 text-white">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-4 gap-4 sm:divide-x sm:divide-white/25">
                    <div class="sm:pr-3">
                        <p class="text-2xl sm:text-3xl font-extrabold lp-tabular">{{ number_format($totalUnitTersedia ?? 0) }}</p>
                        <p class="text-xs text-white/90 mt-1">Unit Siap Pinjam</p>
                    </div>
                    <div class="sm:px-3">
                        <p class="text-2xl sm:text-3xl font-extrabold lp-tabular">{{ number_format($totalAlat) }}</p>
                        <p class="text-xs text-white/90 mt-1">Jenis Alat Lab</p>
                    </div>
                    <div class="sm:px-3">
                        <p class="text-2xl sm:text-3xl font-extrabold lp-tabular">{{ number_format($totalKategori) }}</p>
                        <p class="text-xs text-white/90 mt-1">Ruang Lab</p>
                    </div>
                    <div class="sm:pl-3">
                        <p class="text-2xl sm:text-3xl font-extrabold lp-tabular">3 Hari</p>
                        <p class="text-xs text-white/90 mt-1">Batas Standar</p>
                    </div>
                </div>

                <div class="lg:col-span-5 bg-white/15 border border-white/25 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="min-w-0">
                        <h3 class="text-sm sm:text-base font-extrabold text-white">
                            Panduan Peminjaman Lab
                        </h3>
                        <p class="text-xs text-white/95 mt-1 leading-relaxed">
                            Batas pinjam standar 3 hari, keterlambatan dikenakan saran denda Rp 2.000/hari.
                        </p>
                    </div>
                    <button
                        type="button"
                        id="btn-buka-panduan"
                        class="lp-hero-cta-white hero-keep-light shrink-0 min-h-[44px] px-4 rounded-xl text-xs font-bold inline-flex items-center justify-center"
                    >
                        Baca SOP
                    </button>
                </div>
            </div>
        </section>
    </div>

    {{-- Modal Panduan & SOP Peminjaman Lab --}}
    <div
        id="panduan-modal"
        class="no-print fixed inset-0 z-50 hidden items-center justify-center bg-[#0B1120]/55 px-4 py-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="panduan-modal-title"
    >
        <div class="lp-paper-card w-full max-w-lg rounded-2xl p-6">
            <div class="flex items-start justify-between gap-4 pb-3 border-b border-[#E6F0FB] lp-origami-divider pr-4">
                <div>
                    <p class="text-xs font-bold text-[#0B5CC0] lp-origami-accent">SOP Laboratorium</p>
                    <h2 id="panduan-modal-title" class="text-base font-extrabold text-[#142642] lp-origami-ink mt-0.5">
                        Panduan Peminjaman Alat Lab
                    </h2>
                </div>
                <button
                    type="button"
                    id="panduan-modal-close"
                    class="min-w-[44px] min-h-[44px] -mr-2 -mt-2 rounded-xl text-[#475D7A] lp-origami-muted hover:bg-[#EAF3FE] dark:hover:bg-[#18263F] hover:text-[#142642] inline-flex items-center justify-center transition"
                    aria-label="Tutup panduan"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <ol class="mt-4 space-y-3 text-xs text-[#142642] lp-origami-ink">
                <li class="flex gap-3 p-3.5 rounded-xl bg-[#F4F9FF] lp-origami-surface-soft border border-[#DCE9F8]">
                    <span class="w-6 h-6 rounded-lg bg-[#0F6CD8] text-white font-bold flex items-center justify-center shrink-0 lp-tabular">1</span>
                    <div>
                        <p class="font-bold">Pilih Alat di Katalog</p>
                        <p class="text-[#475D7A] lp-origami-muted mt-0.5">Tambahkan satu atau beberapa jenis alat ke Daftar Pinjam sesuai jumlah yang tersedia.</p>
                    </div>
                </li>
                <li class="flex gap-3 p-3.5 rounded-xl bg-[#F4F9FF] lp-origami-surface-soft border border-[#DCE9F8]">
                    <span class="w-6 h-6 rounded-lg bg-[#0F6CD8] text-white font-bold flex items-center justify-center shrink-0 lp-tabular">2</span>
                    <div>
                        <p class="font-bold">Ajukan &amp; Tunggu Persetujuan Petugas</p>
                        <p class="text-[#475D7A] lp-origami-muted mt-0.5">Pilih tanggal pinjam lalu kirim pengajuan. Stok alat dikurangi setelah Petugas menyetujui.</p>
                    </div>
                </li>
                <li class="flex gap-3 p-3.5 rounded-xl bg-[#F4F9FF] lp-origami-surface-soft border border-[#DCE9F8]">
                    <span class="w-6 h-6 rounded-lg bg-[#0F6CD8] text-white font-bold flex items-center justify-center shrink-0 lp-tabular">3</span>
                    <div>
                        <p class="font-bold">Kembalikan Tepat Waktu (Maksimal 3 Hari)</p>
                        <p class="text-[#475D7A] lp-origami-muted mt-0.5">Klik tombol Kembalikan Alat di Peminjaman Saya lalu serahkan alat ke petugas. Keterlambatan dikenakan saran denda Rp 2.000/hari.</p>
                    </div>
                </li>
            </ol>

            <div class="mt-5 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    id="panduan-modal-ok"
                    class="lp-azure-btn min-h-[44px] px-5 rounded-xl text-xs font-bold"
                >
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    @include('peminjam.partials.added-modal')
@endsection

@push('scripts')
    <script>
        (function () {
            const HERO_SLIDES = @json($heroSlidesJson);
            const SLIDE_INTERVAL_MS = 3000;
            const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            let currentSlideIdx = 0;
            let userPaused = reducedMotion;
            let slideTimer = null;
            let copySwapTimer = null;
            let lastPanduanTrigger = null;

            function bukaPanduan(trigger) {
                const panduanModal = document.getElementById('panduan-modal');
                if (!panduanModal) return;
                lastPanduanTrigger = trigger || document.activeElement;
                panduanModal.classList.remove('hidden');
                panduanModal.classList.add('flex');
                const closeBtn = document.getElementById('panduan-modal-close');
                if (closeBtn) closeBtn.focus();
            }

            function tutupPanduan() {
                const panduanModal = document.getElementById('panduan-modal');
                if (!panduanModal) return;
                panduanModal.classList.add('hidden');
                panduanModal.classList.remove('flex');
                if (lastPanduanTrigger && typeof lastPanduanTrigger.focus === 'function') {
                    lastPanduanTrigger.focus();
                }
            }

            function isSliderPaused() {
                return userPaused || document.hidden || HERO_SLIDES.length <= 1;
            }

            function stopSlideTimer() {
                if (slideTimer) {
                    clearTimeout(slideTimer);
                    slideTimer = null;
                }
            }

            function syncProgressBars(activeIdx) {
                const bars = document.querySelectorAll('[data-hero-tab-progress]');
                const paused = isSliderPaused();
                bars.forEach(function (bar) {
                    const barIdx = parseInt(bar.getAttribute('data-hero-tab-progress'), 10);
                    bar.classList.remove('is-running', 'is-paused');
                    if (barIdx === activeIdx) {
                        if (paused) {
                            bar.style.transform = 'scaleX(1)';
                        } else {
                            bar.style.transform = '';
                            void bar.offsetWidth;
                            bar.classList.add('is-running');
                        }
                    } else {
                        bar.style.transform = 'scaleX(0)';
                    }
                });
            }

            function scheduleNextSlide() {
                stopSlideTimer();
                if (isSliderPaused()) return;
                slideTimer = setTimeout(function () {
                    goToHeroSlide((currentSlideIdx + 1) % HERO_SLIDES.length, false);
                }, SLIDE_INTERVAL_MS);
            }

            function updateToggleUi() {
                const toggleBtn = document.getElementById('hero-slider-toggle');
                const labelEl = document.getElementById('hero-slider-toggle-label');
                const pauseIcon = document.getElementById('hero-icon-pause');
                const playIcon = document.getElementById('hero-icon-play');
                if (!toggleBtn) return;

                toggleBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
                toggleBtn.setAttribute(
                    'aria-label',
                    userPaused ? 'Putar pergantian gambar hero otomatis' : 'Jeda pergantian gambar hero otomatis'
                );
                if (labelEl) labelEl.textContent = userPaused ? 'Putar' : 'Jeda';
                if (pauseIcon) pauseIcon.classList.toggle('hidden', userPaused);
                if (playIcon) playIcon.classList.toggle('hidden', !userPaused);
            }

            function goToHeroSlide(nextIdx, syncSearchSelect) {
                if (!HERO_SLIDES.length) return;
                const safeIdx = ((nextIdx % HERO_SLIDES.length) + HERO_SLIDES.length) % HERO_SLIDES.length;
                const prevIdx = currentSlideIdx;
                currentSlideIdx = safeIdx;

                const slide = HERO_SLIDES[safeIdx];
                const slideEls = document.querySelectorAll('[data-hero-slide]');
                const tabEls = document.querySelectorAll('[data-hero-lab-tab]');
                const metaEl = document.getElementById('hero-slide-meta');
                const scriptEl = document.getElementById('hero-slide-script');
                const descEl = document.getElementById('hero-slide-desc');
                const counterEl = document.getElementById('hero-slide-counter');
                const selectKategori = document.getElementById('hero-search-kategori');

                slideEls.forEach(function (el) {
                    const idx = parseInt(el.getAttribute('data-hero-slide'), 10);
                    el.classList.remove('is-active', 'is-leaving');
                    if (idx === prevIdx && prevIdx !== safeIdx) el.classList.add('is-leaving');
                    if (idx === safeIdx) el.classList.add('is-active');
                });

                tabEls.forEach(function (tab) {
                    const idx = parseInt(tab.getAttribute('data-hero-slide-idx'), 10);
                    const isMatch = idx === safeIdx;
                    tab.setAttribute('aria-selected', isMatch ? 'true' : 'false');
                    tab.classList.toggle('is-active', isMatch);
                });

                if (syncSearchSelect && selectKategori) {
                    selectKategori.value = slide.kategori_id || '';
                }

                if (counterEl) {
                    counterEl.textContent = (safeIdx + 1) + '/' + HERO_SLIDES.length;
                }

                if (prevIdx !== safeIdx && metaEl && scriptEl && descEl) {
                    clearTimeout(copySwapTimer);
                    [metaEl, scriptEl, descEl].forEach(function (el) { el.classList.add('is-fading'); });
                    copySwapTimer = setTimeout(function () {
                        metaEl.textContent = slide.meta;
                        scriptEl.textContent = slide.script;
                        descEl.textContent = slide.desc;
                        [metaEl, scriptEl, descEl].forEach(function (el) { el.classList.remove('is-fading'); });
                    }, 150);
                }

                syncProgressBars(safeIdx);
                scheduleNextSlide();
            }

            function initPeminjamOrigamiDashboard() {
                const selectKategori = document.getElementById('hero-search-kategori');
                const toggleBtn = document.getElementById('hero-slider-toggle');

                document.querySelectorAll('[data-hero-lab-tab]').forEach(function (tab) {
                    if (tab.dataset.bound === '1') return;
                    tab.dataset.bound = '1';
                    tab.addEventListener('click', function () {
                        const idx = parseInt(tab.getAttribute('data-hero-slide-idx'), 10) || 0;
                        goToHeroSlide(idx, true);
                    });
                });

                if (selectKategori && selectKategori.dataset.bound !== '1') {
                    selectKategori.dataset.bound = '1';
                    selectKategori.addEventListener('change', function () {
                        const val = String(selectKategori.value || '');
                        const matched = HERO_SLIDES.find(function (s) { return s.kategori_id === val; });
                        if (matched) {
                            goToHeroSlide(matched.index, false);
                        }
                    });
                }

                if (toggleBtn && toggleBtn.dataset.bound !== '1') {
                    toggleBtn.dataset.bound = '1';
                    toggleBtn.addEventListener('click', function () {
                        userPaused = !userPaused;
                        updateToggleUi();
                        syncProgressBars(currentSlideIdx);
                        scheduleNextSlide();
                    });
                }

                const btnHeroPanduan = document.getElementById('hero-btn-panduan');
                const btnBukaPanduan = document.getElementById('btn-buka-panduan');
                const btnClosePanduan = document.getElementById('panduan-modal-close');
                const btnOkPanduan = document.getElementById('panduan-modal-ok');
                const panduanModal = document.getElementById('panduan-modal');

                if (btnHeroPanduan && btnHeroPanduan.dataset.bound !== '1') {
                    btnHeroPanduan.dataset.bound = '1';
                    btnHeroPanduan.addEventListener('click', function () { bukaPanduan(btnHeroPanduan); });
                }
                if (btnBukaPanduan && btnBukaPanduan.dataset.bound !== '1') {
                    btnBukaPanduan.dataset.bound = '1';
                    btnBukaPanduan.addEventListener('click', function () { bukaPanduan(btnBukaPanduan); });
                }
                if (btnClosePanduan && btnClosePanduan.dataset.bound !== '1') {
                    btnClosePanduan.dataset.bound = '1';
                    btnClosePanduan.addEventListener('click', tutupPanduan);
                }
                if (btnOkPanduan && btnOkPanduan.dataset.bound !== '1') {
                    btnOkPanduan.dataset.bound = '1';
                    btnOkPanduan.addEventListener('click', tutupPanduan);
                }
                if (panduanModal && panduanModal.dataset.bound !== '1') {
                    panduanModal.dataset.bound = '1';
                    panduanModal.addEventListener('click', function (event) {
                        if (event.target === panduanModal) tutupPanduan();
                    });
                }

                updateToggleUi();
                syncProgressBars(currentSlideIdx);
                scheduleNextSlide();
            }

            function onVisibilityChange() {
                if (document.hidden) {
                    stopSlideTimer();
                } else if (document.getElementById('peminjam-hero-stage')) {
                    syncProgressBars(currentSlideIdx);
                    scheduleNextSlide();
                }
            }

            function onEscKey(event) {
                const panduanModal = document.getElementById('panduan-modal');
                if (event.key === 'Escape' && panduanModal && !panduanModal.classList.contains('hidden')) {
                    tutupPanduan();
                }
            }

            document.addEventListener('visibilitychange', onVisibilityChange);
            document.addEventListener('keydown', onEscKey);
            document.addEventListener('turbo:before-cache', function () {
                stopSlideTimer();
                clearTimeout(copySwapTimer);
                tutupPanduan();
                document.removeEventListener('visibilitychange', onVisibilityChange);
                document.removeEventListener('keydown', onEscKey);
            }, { once: true });

            initPeminjamOrigamiDashboard();
        })();
    </script>
@endpush
