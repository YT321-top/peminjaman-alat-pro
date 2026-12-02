@extends('layouts.app')

@section('title', 'Katalog Alat Lab')

@section('content')
    {{-- Bar Kategori Lab Cepat (Gaya Aments Bersih) --}}
    <section class="mb-6" aria-label="Kategori Laboratorium">
        <div class="flex items-center justify-between mb-3">
            <h1 class="text-xl font-bold text-[#1F2937]">Katalog Alat Laboratorium</h1>
            <a
                href="{{ route('peminjam.daftar-pinjam.index') }}"
                class="text-xs font-semibold text-[#2563EB] hover:text-[#1D4ED8] transition"
            >
                Buka Daftar Pinjam
            </a>
        </div>

        <div
            id="katalog-top-track"
            data-turbo-prefetch="false"
            data-liquid-track="katalog-top"
            data-liquid-group="katalog"
            data-liquid-mode="card"
            class="no-reveal lp-liquid-track relative grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3"
        >
            <div data-liquid-hover-glider class="lp-liquid-hover-glider" aria-hidden="true"></div>
            @php
                $baseParams = array_filter([
                    'q' => $q ?: null,
                    'ketersediaan' => $ketersediaan !== 'semua' ? $ketersediaan : null,
                    'sort' => $sort !== 'nama_asc' ? $sort : null,
                ]);
            @endphp

            <a
                href="{{ route('peminjam.katalog.index', $baseParams) }}"
                data-liquid-link="katalog"
                data-liquid-item
                data-liquid-key="all"
                data-active="{{ !$kategoriAktif ? '1' : '0' }}"
                class="lp-card relative rounded-xl border px-3.5 py-3 flex items-center gap-3"
            >
                <span class="lp-kat-icon-box relative z-10 w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-transform duration-200">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                    </svg>
                </span>
                <div class="relative z-10 min-w-0">
                    <p class="text-xs font-semibold truncate">Semua Alat</p>
                    <p class="lp-kat-sub text-[11px]">{{ $totalSemuaAlat }} alat</p>
                </div>
            </a>

            @foreach ($kategoris as $kat)
                @php
                    $isAktif = $kategoriAktif && $kategoriAktif->id_kategori === $kat->id_kategori;
                    $katUrl = route('peminjam.katalog.index', array_merge($baseParams, ['kategori' => $kat->id_kategori]));
                @endphp
                <a
                    href="{{ $katUrl }}"
                    data-liquid-link="katalog"
                    data-liquid-item
                    data-liquid-key="{{ $kat->id_kategori }}"
                    data-active="{{ $isAktif ? '1' : '0' }}"
                    class="lp-card relative rounded-xl border px-3.5 py-3 flex items-center gap-3"
                >
                    <span class="lp-kat-illu-box relative z-10 w-8 h-8 rounded-lg flex items-center justify-center shrink-0 overflow-hidden transition-transform duration-300">
                        <x-alat-illustration :kategori-id="$kat->id_kategori" :kategori="$kat->nama_kategori" class="lp-illu-svg w-6 h-6" />
                    </span>
                    <div class="relative z-10 min-w-0">
                        <p class="text-xs font-semibold truncate">{{ $kat->nama_kategori }}</p>
                        <p class="lp-kat-sub text-[11px]">{{ $kat->alat_count }} alat</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Tata Letak 2 Kolom: Sidebar Filter Kiri + Grid Katalog Kanan --}}
    <div class="flex flex-col lg:flex-row gap-6 items-start">
        {{-- Sidebar Filter Kiri (Sticky mengikuti scroll di desktop) --}}
        <aside class="w-full lg:w-64 shrink-0 lg:sticky lg:top-[5.25rem] lg:max-h-[calc(100vh-6.25rem)] lg:overflow-y-auto rounded-xl">
            <div class="lp-panel-lg bg-white border border-[#E5E7EB] rounded-xl p-5 space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-[#E5E7EB]">
                <h2 class="text-sm font-bold text-[#1F2937]">Filter Katalog</h2>
                <span data-liquid-sync="katalog-reset-top" data-liquid-group="katalog">
                    @if ($kategoriAktif || $ketersediaan !== 'semua' || $q !== '' || $sort !== 'nama_asc')
                        <a
                            href="{{ route('peminjam.katalog.index') }}"
                            data-liquid-link="katalog"
                            class="text-xs font-semibold text-[#2563EB] hover:text-[#1D4ED8] transition"
                        >
                            Reset
                        </a>
                    @endif
                </span>
            </div>

            {{-- Filter Kategori --}}
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-2.5">Kategori Lab</p>
                <ul
                    id="katalog-side-track"
                    data-turbo-prefetch="false"
                    data-liquid-track="katalog-side"
                    data-liquid-group="katalog"
                    data-liquid-mode="pill"
                    class="lp-liquid-track relative space-y-1"
                >
                    <li id="katalog-side-liquid" data-liquid-glider class="lp-liquid-glider lp-liquid-glider--pill" aria-hidden="true"></li>
                    <li>
                        <a
                            href="{{ route('peminjam.katalog.index', $baseParams) }}"
                            data-liquid-link="katalog"
                            data-liquid-item
                            data-liquid-key="all"
                            data-active="{{ !$kategoriAktif ? '1' : '0' }}"
                            class="relative flex items-center justify-between px-3 py-2 rounded-lg text-xs transition"
                        >
                            <span class="relative z-10">Semua Kategori</span>
                            <span class="lp-kat-count relative z-10 text-[11px]">{{ $totalSemuaAlat }}</span>
                        </a>
                    </li>
                    @foreach ($kategoris as $kat)
                        @php
                            $isAktif = $kategoriAktif && $kategoriAktif->id_kategori === $kat->id_kategori;
                        @endphp
                        <li>
                            <a
                                href="{{ route('peminjam.katalog.index', array_merge($baseParams, ['kategori' => $kat->id_kategori])) }}"
                                data-liquid-link="katalog"
                                data-liquid-item
                                data-liquid-key="{{ $kat->id_kategori }}"
                                data-active="{{ $isAktif ? '1' : '0' }}"
                                class="relative flex items-center justify-between px-3 py-2 rounded-lg text-xs transition"
                            >
                                <span class="relative z-10 truncate pr-2">{{ $kat->nama_kategori }}</span>
                                <span class="lp-kat-count relative z-10 text-[11px] shrink-0">{{ $kat->alat_count }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Filter Ketersediaan --}}
            <div class="pt-4 border-t border-[#E5E7EB]">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#6B7280] mb-2.5">Ketersediaan Stok</p>
                <form method="GET" action="{{ route('peminjam.katalog.index') }}" data-liquid-form="katalog" class="space-y-2">
                    <div data-liquid-sync="katalog-stock-hiddens" data-liquid-group="katalog" class="hidden">
                        @if ($kategoriAktif)
                            <input type="hidden" name="kategori" value="{{ $kategoriAktif->id_kategori }}">
                        @endif
                        @if ($q !== '')
                            <input type="hidden" name="q" value="{{ $q }}">
                        @endif
                        @if ($sort !== 'nama_asc')
                            <input type="hidden" name="sort" value="{{ $sort }}">
                        @endif
                    </div>

                    <label class="flex items-center gap-2.5 px-2 py-1.5 rounded-lg hover:bg-[#F7F7F8] cursor-pointer text-xs text-[#1F2937]">
                        <input
                            type="radio"
                            name="ketersediaan"
                            value="semua"
                            onchange="this.form.requestSubmit()"
                            {{ $ketersediaan === 'semua' ? 'checked' : '' }}
                            class="accent-[#2563EB]"
                        >
                        <span>Semua Alat</span>
                    </label>

                    <label class="flex items-center gap-2.5 px-2 py-1.5 rounded-lg hover:bg-[#F7F7F8] cursor-pointer text-xs text-[#1F2937]">
                        <input
                            type="radio"
                            name="ketersediaan"
                            value="tersedia"
                            onchange="this.form.requestSubmit()"
                            {{ $ketersediaan === 'tersedia' ? 'checked' : '' }}
                            class="accent-[#2563EB]"
                        >
                        <span>Tersedia saja</span>
                    </label>
                </form>
            </div>

            <div class="pt-4 border-t border-[#E5E7EB]">
                <a
                    href="{{ route('peminjam.katalog.index') }}"
                    data-liquid-link="katalog"
                    class="w-full h-9 rounded-lg border border-[#E5E7EB] bg-white hover:border-[#1F2937] text-xs font-semibold text-[#1F2937] flex items-center justify-center transition"
                >
                    Reset Filter
                </a>
            </div>
            </div>
        </aside>

        {{-- Area Kanan: Toolbar Pencarian + Grid Kartu Alat --}}
        <div class="flex-1 min-w-0 w-full">
            <div class="lp-panel-lg bg-white border border-[#E5E7EB] rounded-xl p-4 mb-5">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div data-liquid-sync="katalog-heading" data-liquid-group="katalog">
                        <h2 class="text-base font-bold text-[#1F2937]">
                            {{ $kategoriAktif ? $kategoriAktif->nama_kategori : 'Semua Peralatan Lab' }}
                        </h2>
                        <p class="text-xs text-[#6B7280] mt-0.5">
                            Menampilkan {{ $alats->total() }} alat
                            @if ($q !== '')
                                untuk pencarian "<span class="font-semibold text-[#1F2937]">{{ $q }}</span>"
                            @endif
                        </p>
                    </div>

                    <form method="GET" action="{{ route('peminjam.katalog.index') }}" data-liquid-form="katalog" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <div data-liquid-sync="katalog-form-hiddens" data-liquid-group="katalog" class="hidden">
                            @if ($kategoriAktif)
                                <input type="hidden" name="kategori" value="{{ $kategoriAktif->id_kategori }}">
                            @endif
                            @if ($ketersediaan !== 'semua')
                                <input type="hidden" name="ketersediaan" value="{{ $ketersediaan }}">
                            @endif
                        </div>

                        <div class="relative">
                            <svg class="w-4 h-4 text-[#6B7280] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="7"/>
                                <line x1="20" y1="20" x2="16.2" y2="16.2"/>
                            </svg>
                            <input
                                type="search"
                                name="q"
                                value="{{ $q }}"
                                placeholder="Cari nama alat lab..."
                                class="w-full sm:w-56 h-9 pl-9 pr-3 rounded-lg bg-[#F7F7F8] border border-[#E5E7EB] text-xs text-[#1F2937] placeholder-[#6B7280] focus:bg-white focus:border-[#2563EB] focus:outline-none transition"
                            >
                        </div>

                        <select
                            name="sort"
                            onchange="this.form.requestSubmit()"
                            aria-label="Urutkan alat"
                            class="w-full sm:w-40 shrink-0 h-9 px-3 rounded-lg bg-white border border-[#E5E7EB] text-xs font-medium text-[#1F2937] focus:border-[#2563EB] focus:outline-none transition"
                        >
                            <option value="nama_asc" {{ $sort === 'nama_asc' ? 'selected' : '' }}>Nama A - Z</option>
                            <option value="nama_desc" {{ $sort === 'nama_desc' ? 'selected' : '' }}>Nama Z - A</option>
                            <option value="stok_desc" {{ $sort === 'stok_desc' ? 'selected' : '' }}>Stok Terbanyak</option>
                        </select>

                        <button
                            type="submit"
                            class="h-9 px-4 rounded-lg bg-[#1F2937] hover:bg-[#111827] text-white text-xs font-semibold transition"
                        >
                            Cari
                        </button>
                    </form>
                </div>
            </div>

            {{-- Grid Kartu Alat 3-4 Kolom (Instan Client-Side FLIP Swap) --}}
            <div data-liquid-results="katalog" data-katalog-base-url="{{ route('peminjam.katalog.index') }}" class="lp-liquid-results">
                <div data-katalog-grid class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                @forelse ($alats as $alat)
                    @include('peminjam.katalog._card', [
                        'alat' => $alat,
                        'daftarPinjam' => $daftarPinjam,
                        'delayMs' => min($loop->index, 11) * 40,
                    ])
                @empty
                    <div class="col-span-full bg-white border border-[#E5E7EB] rounded-xl p-4">
                        <x-empty-state
                            icon="search"
                            title="Tidak ada alat laboratorium yang sesuai filter."
                            description="Coba ubah kata kunci pencarian atau reset filter kategori."
                            primary-label="Tampilkan Semua Alat"
                            :primary-href="route('peminjam.katalog.index')"
                        />
                    </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if ($alats->hasPages())
                <div data-katalog-pagination class="mt-6">
                    {{ $alats->links() }}
                </div>
            @endif
            </div>
        </div>
    </div>

    @if (isset($poolAlats) && $poolAlats->isNotEmpty())
        <template id="katalog-all-cards">
            @foreach ($poolAlats as $alat)
                @include('peminjam.katalog._card', [
                    'alat' => $alat,
                    'daftarPinjam' => $daftarPinjam,
                    'delayMs' => 0,
                ])
            @endforeach
        </template>
        <template id="katalog-empty-tpl">
            <div class="col-span-full bg-white border border-[#E5E7EB] rounded-xl p-4">
                <x-empty-state
                    icon="search"
                    title="Tidak ada alat laboratorium yang sesuai filter."
                    description="Coba ubah kata kunci pencarian atau reset filter kategori."
                    primary-label="Tampilkan Semua Alat"
                    :primary-href="route('peminjam.katalog.index')"
                />
            </div>
        </template>
    @endif

    @include('peminjam.partials.added-modal')
@endsection
