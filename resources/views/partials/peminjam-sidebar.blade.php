@php
    $userInitial = mb_strtoupper(mb_substr($user?->username ?? 'U', 0, 1));
@endphp

<div
    id="lp-rail-backdrop"
    data-turbo-permanent
    class="no-print hidden fixed inset-0 z-[25] bg-slate-900/15 transition-opacity"
    aria-hidden="true"
></div>

<aside
    id="peminjam-capsule-rail"
    data-turbo-permanent
    data-bag-count="{{ $jumlahDaftarPinjam }}"
    class="no-print lp-peminjam-rail lp-rail-collapsed fixed left-2.5 sm:left-3.5 top-3.5 z-30 select-none"
    style="width: 70px; height: min(calc(100vh - 28px), {{ count($navItems) > 5 ? 580 : 540 }}px);"
    aria-label="Navigasi {{ $roleLabel }}"
>
    {{-- SVG Capsule Chassis with True Transparent Concave Cutout & Hairline Border --}}
    <svg
        id="lp-rail-svg"
        width="216"
        height="680"
        viewBox="0 0 216 680"
        class="absolute inset-0 overflow-visible pointer-events-none"
        style="filter: drop-shadow(0 2px 8px rgba(15, 23, 42, 0.06));"
        aria-hidden="true"
    >
        <defs>
            <clipPath id="lp-rail-clip">
                <path id="lp-rail-clip-path" d="" />
            </clipPath>
        </defs>
        <path id="lp-rail-body-path" d="" fill="#FFFFFF" />
        <rect id="lp-rail-bottom-cap" x="0" y="664" width="220" height="16" fill="#F1F5F9" clip-path="url(#lp-rail-clip)" />
        <path id="lp-rail-stroke-path" d="" fill="none" stroke="#E2E8F0" stroke-width="1.2" />
    </svg>

    {{-- Active Circle / Expanded Pill Indicator (Matte Cobalt, Zero Glow) --}}
    <div id="lp-rail-orb" class="lp-rail-orb" aria-hidden="true"></div>

    {{-- Inner Flex Layout --}}
    <div class="lp-rail-inner h-full flex flex-col justify-between py-3.5">
        {{-- Top: Expand / Collapse Toggle --}}
        <div>
            <button
                type="button"
                id="lp-rail-ham-btn"
                class="lp-rail-btn lp-rail-ham"
                aria-label="Perluas atau ciutkan menu navigasi"
                aria-expanded="false"
                aria-controls="peminjam-capsule-rail"
            >
                <span class="lp-rail-row-hover"></span>
                <span class="lp-rail-icon-slot">
                    <svg id="lp-rail-ham-open" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true">
                        <line x1="4" y1="7" x2="20" y2="7"/>
                        <line x1="4" y1="12" x2="20" y2="12"/>
                        <line x1="4" y1="17" x2="20" y2="17"/>
                    </svg>
                    <span id="lp-rail-brand-mark" class="hidden w-7 h-7 rounded-lg bg-white border border-[#E2ECF7] p-0.5 items-center justify-center overflow-hidden">
                        <img src="{{ asset('images/logo-alatkita.jpg') }}" alt="AlatKita" width="24" height="24" class="w-full h-full object-contain">
                    </span>
                </span>
                <span class="lp-rail-label flex items-center justify-between pr-3">
                    <span class="leading-tight min-w-0">
                        <span class="lp-rail-brand-title block text-xs font-bold truncate">AlatKita</span>
                        <span class="lp-rail-brand-sub block text-[10px] font-normal truncate">Menu {{ $roleLabel }}</span>
                    </span>
                    <span class="lp-rail-collapse-chip w-7 h-7 rounded-lg inline-flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="15 18 9 12 15 6"/>
                        </svg>
                    </span>
                </span>
                <span class="lp-rail-tip">Perluas Menu</span>
            </button>

            <div class="lp-rail-divider lp-rail-expanded-only mx-4 mt-2.5 h-px"></div>
        </div>

        {{-- Middle: Role Navigation Links --}}
        <nav class="flex-1 flex flex-col justify-start pt-2 {{ count($navItems) > 5 ? 'gap-1.5' : 'gap-2' }}" aria-label="Menu Utama {{ $roleLabel }}">
            @foreach ($navItems as $item)
                @php
                    $isBagItem = $item['route'] === 'peminjam.daftar-pinjam.index';
                    $isActive = (bool) $item['active'];
                @endphp
                <a
                    href="{{ route($item['route']) }}"
                    data-peminjam-rail-item
                    data-route-name="{{ $item['route'] }}"
                    data-active="{{ $isActive ? '1' : '0' }}"
                    aria-current="{{ $isActive ? 'page' : 'false' }}"
                    aria-label="{{ $item['label'] }}"
                    class="lp-rail-btn {{ $isActive ? 'is-active' : '' }}"
                >
                    <span class="lp-rail-row-hover"></span>
                    <span class="lp-rail-icon-slot">
                        <span class="relative inline-flex items-center justify-center">
                            @include('partials.nav-icon', ['icon' => $item['icon'], 'class' => 'w-[18px] h-[18px]'])
                            @if ($isBagItem)
                                <span
                                    data-rail-bag-collapsed
                                    class="lp-rail-badge-collapsed absolute -top-1.5 -right-2 min-w-[15px] h-[15px] px-1 rounded-full text-[10px] font-bold flex items-center justify-center leading-none {{ $jumlahDaftarPinjam > 0 ? '' : 'hidden' }} {{ $isActive ? 'bg-white text-[#2563EB]' : 'bg-[#2563EB] text-white' }}"
                                >
                                    {{ $jumlahDaftarPinjam }}
                                </span>
                            @endif
                        </span>
                    </span>
                    <span class="lp-rail-label flex items-center justify-between gap-2">
                        <span class="truncate">{{ $item['label'] }}</span>
                        @if ($isBagItem)
                            <span
                                data-rail-bag-inline
                                class="px-1.5 py-0.5 rounded-full text-[10px] font-bold leading-none shrink-0 {{ $jumlahDaftarPinjam > 0 ? '' : 'hidden' }} {{ $isActive ? 'bg-white text-[#2563EB]' : 'bg-[#2563EB] text-white' }}"
                            >
                                {{ $jumlahDaftarPinjam }}
                            </span>
                        @endif
                    </span>
                    <span class="lp-rail-tip" @if($isBagItem) data-rail-bag-tip @endif>
                        {{ $item['label'] }}@if($isBagItem && $jumlahDaftarPinjam > 0) ({{ $jumlahDaftarPinjam }})@endif
                    </span>
                </a>
            @endforeach
        </nav>

        {{-- Bottom: User Avatar & Logout --}}
        <div class="flex flex-col gap-1.5 pb-1">
            <div class="lp-rail-divider lp-rail-expanded-only mx-4 mb-1.5 h-px"></div>

            <button
                type="button"
                id="lp-rail-avatar-btn"
                class="lp-rail-btn"
                aria-label="Profil {{ $user?->username }}"
            >
                <span class="lp-rail-row-hover"></span>
                <span class="lp-rail-icon-slot">
                    <span class="lp-rail-avatar-ring w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold">
                        {{ $userInitial }}
                    </span>
                </span>
                <span class="lp-rail-label leading-tight">
                    <span class="lp-rail-user-name block text-xs font-semibold truncate">{{ $user?->username }}</span>
                    <span class="lp-rail-user-role block text-[11px] truncate">{{ $roleLabel }} Lab</span>
                </span>
                <span class="lp-rail-tip">{{ $user?->username }} ({{ $roleLabel }})</span>
            </button>

            <form method="POST" action="{{ route('logout') }}" data-turbo="false" class="w-full">
                @csrf
                <button
                    type="submit"
                    id="rail-logout-btn"
                    class="lp-rail-btn lp-rail-logout"
                    aria-label="Keluar"
                >
                    <span class="lp-rail-row-hover"></span>
                    <span class="lp-rail-icon-slot">
                        <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                    </span>
                    <span class="lp-rail-label font-medium">Keluar</span>
                    <span class="lp-rail-tip">Keluar</span>
                </button>
            </form>
        </div>
    </div>
</aside>
