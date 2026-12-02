<!DOCTYPE html>
<html lang="id" data-turbo-prefetch="true">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | AlatKita</title>
    <script>
        (function () {
            document.documentElement.classList.add('lp-js');
            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }
            try {
                var navEntries = performance.getEntriesByType ? performance.getEntriesByType('navigation') : [];
                if (navEntries.length && navEntries[0].type === 'reload' && !window.location.hash) {
                    window.scrollTo(0, 0);
                }
            } catch (e) {}
            try {
                if (localStorage.getItem('lp-pro-theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;600&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;600&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    </noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F1F6FC] text-[#142642] antialiased">
@php
    $user = auth()->user();
    $role = $user?->role;

    $daftarPinjam = session('daftar_pinjam', []);
    $jumlahDaftarPinjam = is_array($daftarPinjam) ? array_sum(array_map('intval', $daftarPinjam)) : 0;
    $homeRoute = match ($role) {
        'peminjam' => route('peminjam.dashboard'),
        'petugas' => route('petugas.dashboard'),
        'admin' => route('admin.dashboard'),
        default => route('dashboard'),
    };

    if ($role === 'admin') {
        $navItems = [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => request()->routeIs('dashboard', 'admin.dashboard'), 'icon' => 'dashboard'],
            ['label' => 'User', 'route' => 'admin.users.index', 'active' => request()->routeIs('admin.users.*'), 'icon' => 'users'],
            ['label' => 'Kategori', 'route' => 'admin.kategori.index', 'active' => request()->routeIs('admin.kategori.*'), 'icon' => 'tag'],
            ['label' => 'Alat', 'route' => 'admin.alat.index', 'active' => request()->routeIs('admin.alat.*'), 'icon' => 'box'],
            ['label' => 'Peminjaman', 'route' => 'admin.peminjaman.index', 'active' => request()->routeIs('admin.peminjaman.*'), 'icon' => 'clipboard'],
            ['label' => 'Pengembalian', 'route' => 'admin.pengembalian.index', 'active' => request()->routeIs('admin.pengembalian.*'), 'icon' => 'return'],
            ['label' => 'Log Aktivitas', 'route' => 'admin.log-aktivitas.index', 'active' => request()->routeIs('admin.log-aktivitas.*'), 'icon' => 'clock'],
        ];
        $searchAction = match (true) {
            request()->routeIs('admin.users.*') => route('admin.users.index'),
            request()->routeIs('admin.kategori.*') => route('admin.kategori.index'),
            request()->routeIs('admin.peminjaman.*') => route('admin.peminjaman.index'),
            request()->routeIs('admin.pengembalian.*') => route('admin.pengembalian.index'),
            request()->routeIs('admin.log-aktivitas.*') => route('admin.log-aktivitas.index'),
            default => route('admin.alat.index'),
        };
        $searchPlaceholder = match (true) {
            request()->routeIs('admin.users.*') => 'Cari username pengguna...',
            request()->routeIs('admin.kategori.*') => 'Cari nama kategori laboratorium...',
            request()->routeIs('admin.peminjaman.*') => 'Cari kode #PMJ atau username peminjam...',
            request()->routeIs('admin.pengembalian.*') => 'Cari kode #PMJ atau username peminjam...',
            request()->routeIs('admin.log-aktivitas.*') => 'Cari teks aktivitas atau username...',
            default => 'Cari alat laboratorium atau inventaris...',
        };
    } elseif ($role === 'petugas') {
        $navItems = [
            ['label' => 'Dashboard', 'route' => 'petugas.dashboard', 'active' => request()->routeIs('dashboard', 'petugas.dashboard'), 'icon' => 'dashboard'],
            ['label' => 'Persetujuan', 'route' => 'petugas.persetujuan.index', 'active' => request()->routeIs('petugas.persetujuan.*', 'petugas.peminjaman'), 'icon' => 'check'],
            ['label' => 'Pengembalian', 'route' => 'petugas.pengembalian.index', 'active' => request()->routeIs('petugas.pengembalian.*'), 'icon' => 'return'],
            ['label' => 'Laporan', 'route' => 'petugas.laporan.index', 'active' => request()->routeIs('petugas.laporan.*'), 'icon' => 'report'],
        ];
        $searchAction = request()->routeIs('petugas.pengembalian.*')
            ? route('petugas.pengembalian.index')
            : route('petugas.persetujuan.index');
        $searchPlaceholder = 'Cari kode #PMJ atau username peminjam...';
    } else {
        $navItems = [
            ['label' => 'Dashboard', 'route' => 'peminjam.dashboard', 'active' => request()->routeIs('dashboard', 'peminjam.dashboard'), 'icon' => 'dashboard'],
            ['label' => 'Katalog Alat', 'route' => 'peminjam.katalog.index', 'active' => request()->routeIs('peminjam.katalog.*'), 'icon' => 'box'],
            ['label' => 'Daftar Pinjam', 'route' => 'peminjam.daftar-pinjam.index', 'active' => request()->routeIs('peminjam.daftar-pinjam.*'), 'icon' => 'bag'],
            ['label' => 'Peminjaman Saya', 'route' => 'peminjam.peminjaman-saya.index', 'active' => request()->routeIs('peminjam.peminjaman-saya.*'), 'icon' => 'clipboard'],
        ];
        $searchAction = route('peminjam.katalog.index');
        $searchPlaceholder = 'Cari peralatan lab (mikroskop, multimeter, proyektor)...';
    }

    $roleLabel = match ($role) {
        'admin' => 'Admin',
        'petugas' => 'Petugas',
        default => 'Peminjam',
    };
@endphp

    @include('partials.peminjam-sidebar')

    {{-- Top Header --}}
    <header class="no-print sticky top-0 z-20 bg-white/95 backdrop-blur-sm border-b border-[#D8E7F8] pl-[76px] sm:pl-[88px]">
        {{-- Baris Utama: Logo, Search Bar Tengah, Aksi Kanan --}}
        <div class="max-w-7xl mx-auto px-3 sm:px-6 h-16 flex items-center justify-between gap-2 sm:gap-4 min-w-0">
            {{-- Kiri: Logo AlatKita --}}
            <a href="{{ $homeRoute }}" class="flex items-center gap-2 sm:gap-2.5 min-w-0 shrink">
                <img
                    src="{{ asset('images/logo-alatkita.jpg') }}"
                    alt="Logo AlatKita"
                    width="36"
                    height="36"
                    class="w-9 h-9 rounded-lg object-contain bg-white border border-[#E2ECF7] p-0.5 shadow-sm shrink-0"
                >
                <div class="leading-none min-w-0">
                    <span class="text-sm sm:text-base font-bold tracking-tight text-[#1F2937] whitespace-nowrap">Alat<span class="text-[#2563EB]">Kita</span></span>
                    <span class="hidden sm:block text-[11px] text-[#6B7280] mt-0.5">Inventaris Lab Sekolah</span>
                </div>
            </a>

            {{-- Kanan: Search Ekspandabel, Theme Toggle, Badge Daftar Pinjam (Peminjam), Profil User & Logout --}}
            @php
                $userInitial = mb_strtoupper(mb_substr($user?->username ?? 'U', 0, 1));
                $roleBadgeColor = match ($role) {
                    'admin' => 'bg-[#0F172A] text-white',
                    'petugas' => 'bg-[#2563EB] text-white',
                    default => 'bg-[#1E293B] text-white',
                };
                $hasSearchQuery = filled(request('q'));
            @endphp
            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                <form
                    id="header-expand-search"
                    action="{{ $searchAction }}"
                    method="GET"
                    data-expanded="{{ $hasSearchQuery ? '1' : '0' }}"
                    class="lp-expand-search relative flex items-center h-9 rounded-full border overflow-hidden shrink-0 {{ $hasSearchQuery ? 'w-[260px] md:w-[320px] lg:w-[360px] bg-white border-[#2563EB] ring-2 ring-[#2563EB]/15' : 'w-9 bg-[#F7F7F8] border-[#E5E7EB] hover:border-[#CBD5E1]' }}"
                >
                    <button
                        type="button"
                        id="header-expand-search-trigger"
                        title="Cari ({{ $searchPlaceholder }})"
                        aria-label="Buka pencarian"
                        class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 cursor-pointer transition-colors {{ $hasSearchQuery ? 'text-[#2563EB]' : 'text-[#4B5563] hover:text-[#2563EB]' }}"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <line x1="20" y1="20" x2="16.2" y2="16.2"/>
                        </svg>
                    </button>

                    <div
                        id="header-expand-search-fields"
                        class="lp-expand-fields flex items-center flex-1 min-w-0 pr-1.5 {{ $hasSearchQuery ? 'opacity-100' : 'opacity-0 pointer-events-none' }}"
                    >
                        <input
                            id="global-search-input"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="{{ $searchPlaceholder }}"
                            class="w-full bg-transparent text-xs sm:text-sm text-[#1F2937] placeholder-[#6B7280] focus:outline-none pr-1.5"
                        >
                        <button
                            type="button"
                            id="header-expand-search-close"
                            title="Tutup pencarian (Esc)"
                            aria-label="Tutup pencarian"
                            class="w-6 h-6 rounded-full flex items-center justify-center text-[#6B7280] hover:text-[#1F2937] hover:bg-[#F3F4F6] shrink-0 cursor-pointer transition-colors"
                        >
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                <line x1="18" y1="6" x2="6" y2="18"/>
                                <line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </button>
                    </div>
                </form>

                {{-- Toggle Dark / Light Mode --}}
                <button
                    type="button"
                    id="theme-toggle-btn"
                    title="Ubah Tema Gelap / Terang"
                    aria-label="Ubah Tema Gelap atau Terang"
                    class="w-9 h-9 rounded-full border border-[#E5E7EB] bg-[#F7F7F8] hover:bg-white hover:border-[#2563EB] text-[#4B5563] hover:text-[#2563EB] inline-flex items-center justify-center transition-colors cursor-pointer shrink-0"
                >
                    <svg id="theme-icon-sun" class="w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>
                    </svg>
                    <svg id="theme-icon-moon" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
                    </svg>
                </button>

                @if ($role === 'peminjam')
                    <a
                        href="{{ route('peminjam.daftar-pinjam.index') }}"
                        class="relative hidden sm:inline-flex items-center justify-center w-9 h-9 rounded-full border border-[#E5E7EB] bg-white text-[#1F2937] hover:border-[#2563EB] hover:text-[#2563EB] transition-colors"
                        title="Daftar Pinjam"
                        aria-label="Daftar Pinjam"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <path d="M16 10a4 4 0 0 1-8 0"/>
                        </svg>
                        <span data-header-bag-count class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#2563EB] text-white text-[10px] font-bold flex items-center justify-center">
                            {{ $jumlahDaftarPinjam }}
                        </span>
                    </a>
                @endif

                <div class="relative" id="account-menu-wrapper">
                    <button
                        type="button"
                        id="account-menu-trigger"
                        aria-haspopup="menu"
                        aria-expanded="false"
                        aria-label="Menu akun {{ $user?->username }}"
                        class="flex items-center gap-1.5 sm:gap-2 pl-1 pr-2 sm:pl-1.5 sm:pr-3 py-1 rounded-full bg-[#F7F7F8] border border-[#E5E7EB] hover:bg-white hover:border-[#CBD5E1] transition-colors cursor-pointer"
                    >
                        <span class="w-7 h-7 rounded-full text-xs font-bold flex items-center justify-center shrink-0 {{ $roleBadgeColor }}">
                            {{ $userInitial }}
                        </span>
                        <span class="hidden sm:inline-block text-xs font-semibold text-[#1F2937] max-w-[96px] md:max-w-[130px] truncate">{{ $user?->username }}</span>
                        <span class="hidden md:inline-block px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $roleBadgeColor }}">{{ $roleLabel }}</span>
                        <svg id="account-menu-chevron" class="w-3.5 h-3.5 text-[#6B7280] shrink-0 transition-transform duration-150" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>

                    <div
                        id="account-menu-popover"
                        role="menu"
                        class="hidden lp-dd-menu absolute right-0 mt-1.5 w-52 bg-white rounded-xl border border-[#E5E7EB] shadow-lg p-1.5 z-50"
                    >
                        <div class="px-2.5 py-2 border-b border-[#F3F4F6] mb-1">
                            <p class="text-xs font-bold text-[#1F2937] truncate">{{ $user?->username }}</p>
                            <p class="text-[11px] text-[#6B7280]">Masuk sebagai {{ $roleLabel }}</p>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" data-turbo="false">
                            @csrf
                            <button
                                type="submit"
                                role="menuitem"
                                class="w-full px-2.5 py-2 rounded-lg text-left text-xs font-semibold text-[#DC2626] hover:bg-[#FEF2F2] flex items-center gap-2 transition-colors cursor-pointer"
                            >
                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                    <polyline points="16 17 21 12 16 7"/>
                                    <line x1="21" y1="12" x2="9" y2="12"/>
                                </svg>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </header>

    {{-- Area Konten Utama --}}
    <main class="pl-[76px] sm:pl-[88px] min-h-[calc(100vh-4rem)] bg-[#F1F6FC]">
        @yield('hero')
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6">
            {{-- Notifikasi Toast Mengambang --}}
            @include('partials.toast')

            @yield('content')
        </div>
    </main>
    <script>
        (function () {
            var mainEl = document.querySelector('main');
            if (!mainEl) return;
            mainEl.querySelectorAll('.lp-card-3d, .lp-card, .lp-card-lg, .lp-panel-lg, .lp-bento-kpi, .lp-bento-card, .lp-pmj-card, article, section').forEach(function (el) {
                if (el.closest('.fixed, [role="dialog"], .no-reveal') || el.classList.contains('hidden')) return;
                if (el.tagName === 'SECTION' && !el.classList.contains('lp-panel-lg') && !el.classList.contains('lp-bento-card') && el.querySelector('.lp-card-3d, .lp-card, .lp-card-lg, .lp-panel-lg, .lp-bento-kpi, .lp-bento-card, .lp-pmj-card, article')) return;
                el.classList.add('lp-reveal');
            });
        })();
    </script>

    <script>
        (function () {
            function setAccountMenu(open) {
                const accTrigger = document.getElementById('account-menu-trigger');
                const accPopover = document.getElementById('account-menu-popover');
                const accChevron = document.getElementById('account-menu-chevron');
                if (!accTrigger || !accPopover) return;
                accTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    accPopover.classList.remove('hidden');
                    accTrigger.classList.remove('bg-[#F7F7F8]', 'border-[#E5E7EB]', 'hover:border-[#CBD5E1]');
                    accTrigger.classList.add('bg-white', 'border-[#2563EB]', 'ring-2', 'ring-[#2563EB]/15');
                    if (accChevron) {
                        accChevron.classList.add('rotate-180', 'text-[#2563EB]');
                        accChevron.classList.remove('text-[#6B7280]');
                    }
                } else {
                    accPopover.classList.add('hidden');
                    accTrigger.classList.add('bg-[#F7F7F8]', 'border-[#E5E7EB]', 'hover:border-[#CBD5E1]');
                    accTrigger.classList.remove('bg-white', 'border-[#2563EB]', 'ring-2', 'ring-[#2563EB]/15');
                    if (accChevron) {
                        accChevron.classList.remove('rotate-180', 'text-[#2563EB]');
                        accChevron.classList.add('text-[#6B7280]');
                    }
                }
            }

            function syncThemeIcons() {
                const isDark = document.documentElement.classList.contains('dark');
                const sun = document.getElementById('theme-icon-sun');
                const moon = document.getElementById('theme-icon-moon');
                if (sun) sun.classList.toggle('hidden', !isDark);
                if (moon) moon.classList.toggle('hidden', isDark);
            }

            function initLayoutShell() {
                const accTrigger = document.getElementById('account-menu-trigger');
                const accPopover = document.getElementById('account-menu-popover');
                const themeBtn = document.getElementById('theme-toggle-btn');

                syncThemeIcons();

                if (themeBtn && themeBtn.dataset.bound !== '1') {
                    themeBtn.dataset.bound = '1';
                    themeBtn.addEventListener('click', function () {
                        document.documentElement.classList.add('lp-theme-switching');
                        const isDark = document.documentElement.classList.toggle('dark');
                        try {
                            localStorage.setItem('lp-pro-theme', isDark ? 'dark' : 'light');
                        } catch (e) {}
                        syncThemeIcons();
                        void document.documentElement.offsetHeight;
                        document.documentElement.classList.remove('lp-theme-switching');
                    });
                }

                if (accTrigger && accPopover && accTrigger.dataset.bound !== '1') {
                    accTrigger.dataset.bound = '1';
                    accTrigger.addEventListener('click', function (e) {
                        e.stopPropagation();
                        const isOpen = !accPopover.classList.contains('hidden');
                        setAccountMenu(!isOpen);
                    });
                }
            }

            if (!window.__lpShellGlobalBound) {
                window.__lpShellGlobalBound = true;

                document.addEventListener('click', function (e) {
                    const accWrapper = document.getElementById('account-menu-wrapper');
                    const accPopover = document.getElementById('account-menu-popover');
                    if (accWrapper && accPopover && !accWrapper.contains(e.target) && !accPopover.classList.contains('hidden')) {
                        setAccountMenu(false);
                    }
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key !== 'Escape') return;
                    const accPopover = document.getElementById('account-menu-popover');
                    const accTrigger = document.getElementById('account-menu-trigger');
                    if (accPopover && !accPopover.classList.contains('hidden')) {
                        setAccountMenu(false);
                        if (accTrigger) accTrigger.focus();
                    }
                });

                document.addEventListener('turbo:before-cache', function () {
                    setAccountMenu(false);
                });

                document.addEventListener('turbo:load', initLayoutShell);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initLayoutShell, { once: true });
            } else {
                initLayoutShell();
            }
        })();
    </script>
    @include('partials.confirm-dialog')
    @include('partials.quick-search-modal')
    @stack('scripts')
</body>
</html>
