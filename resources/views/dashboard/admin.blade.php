@extends('layouts.app')

@section('title', 'Dashboard Admin')

@php
    $ringkasanInv = $ringkasanInventaris ?? [
        'total_kategori' => 0,
        'total_unit' => 0,
        'total_peminjaman' => 0,
        'total_selesai' => 0,
        'total_denda' => 0,
        'alat_kritis' => $alatStokMenipis->count(),
    ];

    $chartItems = $chartLabInventaris ?? [];
    $chartMeta = $chartAdminMeta ?? [
        'max_raw' => 0,
        'y_max' => 4,
        'y_ticks' => [4, 3, 2, 1, 0],
        'has_data' => false,
        'peak_index' => 0,
    ];
    $peakIdx = (int) ($chartMeta['peak_index'] ?? 0);
    $activeChart = $chartItems[$peakIdx] ?? ($chartItems[0] ?? null);
    $daftarMenungguAdmin = $antreanMenungguAdmin ?? collect();
@endphp

@section('content')
    <div class="space-y-6 pb-8">
        {{-- Baris 1 Bento: Header Ringkas + 5 Kartu KPI Vertikal --}}
        <section aria-label="Ringkasan Statistik Admin" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch pt-1">
            <div class="lg:col-span-3 flex flex-col justify-center py-1">
                <p class="text-xs font-semibold text-[#0B5CC0] lp-origami-accent tracking-wide">
                    Halo, {{ auth()->user()->username }}
                </p>
                <h1 class="mt-1 text-2xl sm:text-[1.75rem] font-extrabold tracking-tight text-[#142642] lp-origami-ink leading-tight">
                    Dashboard Admin
                </h1>
                <p class="mt-2 text-xs sm:text-sm text-[#475D7A] lp-origami-muted leading-relaxed">
                    Ringkasan <span class="lp-tabular font-semibold text-[#142642] lp-origami-ink">{{ number_format($ringkasanInv['total_unit']) }}</span> unit alat,
                    <span class="lp-tabular font-semibold text-[#142642] lp-origami-ink">{{ number_format($ringkasanInv['total_kategori']) }}</span> ruang lab, dan aktivitas sistem.
                </p>
                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                    <a
                        href="{{ route('admin.alat.create') }}"
                        class="lp-bento-btn-dark inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-full text-xs font-bold"
                    >
                        <span>+ Tambah Alat</span>
                    </a>
                </div>
            </div>

            <div class="lg:col-span-9 grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-x-3.5 gap-y-5 sm:gap-4 pb-3">
                <a
                    href="{{ route('admin.users.index') }}"
                    class="lp-bento-kpi min-w-0 min-h-[154px] px-3.5 py-5 flex flex-col items-center justify-between text-center"
                >
                    <span class="lp-bento-kpi-icon w-11 h-11 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </span>
                    <div class="mt-3 min-w-0 w-full">
                        <p class="text-2xl font-extrabold text-[#142642] lp-origami-ink lp-tabular leading-none">
                            {{ number_format($stats['total_user']) }}
                        </p>
                        <p class="mt-2 text-xs font-semibold text-[#475D7A] lp-origami-muted">
                            Total User
                        </p>
                    </div>
                </a>

                <a
                    href="{{ route('admin.alat.index') }}"
                    class="lp-bento-kpi min-w-0 min-h-[154px] px-3.5 py-5 flex flex-col items-center justify-between text-center"
                >
                    <span class="lp-bento-kpi-icon w-11 h-11 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                            <line x1="12" y1="22.08" x2="12" y2="12"/>
                        </svg>
                    </span>
                    <div class="mt-3 min-w-0 w-full">
                        <p class="text-2xl font-extrabold text-[#142642] lp-origami-ink lp-tabular leading-none">
                            {{ number_format($stats['total_alat']) }}
                        </p>
                        <p class="mt-2 text-xs font-semibold text-[#475D7A] lp-origami-muted">
                            Total Alat
                        </p>
                    </div>
                </a>

                <a
                    href="{{ route('admin.peminjaman.index', ['status' => 'disetujui']) }}"
                    class="lp-bento-kpi lp-bento-kpi--featured min-w-0 min-h-[154px] px-3.5 py-5 flex flex-col items-center justify-between text-center"
                >
                    <span class="lp-bento-kpi-icon w-11 h-11 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                            <rect x="9" y="3" width="6" height="4" rx="1"/>
                        </svg>
                    </span>
                    <div class="mt-3 mb-2 min-w-0 w-full">
                        <p class="text-2xl font-extrabold text-[#142642] lp-origami-ink lp-tabular leading-none">
                            {{ number_format($stats['sedang_dipinjam']) }}
                        </p>
                        <p class="mt-2 text-xs font-bold text-[#142642] lp-origami-ink">
                            Sedang Dipinjam
                        </p>
                    </div>
                    <span class="lp-bento-kpi-jump" aria-hidden="true">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="7" y1="17" x2="17" y2="7"/>
                            <polyline points="8 7 17 7 17 16"/>
                        </svg>
                    </span>
                </a>

                <a
                    href="{{ route('admin.peminjaman.index', ['status' => 'menunggu']) }}"
                    class="lp-bento-kpi min-w-0 min-h-[154px] px-3.5 py-5 flex flex-col items-center justify-between text-center"
                >
                    <span class="lp-bento-kpi-icon w-11 h-11 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <polyline points="12 7 12 12 15 14"/>
                        </svg>
                    </span>
                    <div class="mt-3 min-w-0 w-full">
                        <p class="text-2xl font-extrabold text-[#142642] lp-origami-ink lp-tabular leading-none">
                            {{ number_format($stats['menunggu_persetujuan']) }}
                        </p>
                        <p class="mt-2 text-xs font-semibold text-[#475D7A] lp-origami-muted">
                            Menunggu Proses
                        </p>
                    </div>
                </a>

                <a
                    href="{{ route('admin.pengembalian.index') }}"
                    class="lp-bento-kpi col-span-2 sm:col-span-1 min-w-0 min-h-[154px] px-3.5 py-5 flex flex-col items-center justify-between text-center"
                >
                    <span class="lp-bento-kpi-icon w-11 h-11 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                    </span>
                    <div class="mt-3 min-w-0 w-full">
                        <p class="text-2xl font-extrabold text-[#142642] lp-origami-ink lp-tabular leading-none">
                            {{ number_format($ringkasanInv['total_selesai']) }}
                        </p>
                        <p class="mt-2 text-xs font-semibold text-[#475D7A] lp-origami-muted">
                            Selesai Kembali
                        </p>
                    </div>
                </a>
            </div>
        </section>

        {{-- Baris 2 Bento: 7:5 Split Analitik Inventaris Lab & Antrean Prioritas --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            {{-- Kiri (7 Kolom): Grafik Batang Vertikal Per Ruang Lab --}}
            <section aria-label="Grafik Inventaris Per Ruang Lab" class="lg:col-span-7 min-w-0 lp-bento-card p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base sm:text-lg font-extrabold text-[#142642] lp-origami-ink">
                                Stok Tersedia vs Unit Dipinjam
                            </h2>
                            <p class="text-xs text-[#475D7A] lp-origami-muted mt-0.5">
                                Distribusi inventaris dan riwayat peminjaman per ruang lab.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-[#475D7A] lp-origami-muted shrink-0">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#142642] dark:bg-[#F1F5F9]" aria-hidden="true"></span>
                                <span>Unit Tersedia</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#6488B8] dark:bg-[#3B82F6]" aria-hidden="true"></span>
                                <span>Unit Dipinjam</span>
                            </span>
                        </div>
                    </div>

                    @if ($chartMeta['has_data'] && count($chartItems) > 0)
                        <div class="mt-4 pt-9">
                            <div class="flex items-stretch h-[168px]">
                                {{-- Sumbu Y --}}
                                <div class="w-8 shrink-0 flex flex-col justify-between items-end pr-2.5 text-[11px] font-semibold text-[#475D7A] lp-origami-muted lp-tabular leading-none select-none" aria-hidden="true">
                                    @foreach ($chartMeta['y_ticks'] as $tick)
                                        <span>{{ number_format($tick) }}</span>
                                    @endforeach
                                </div>

                                {{-- Area Batang + Garis Grid --}}
                                <div class="flex-1 min-w-0 relative">
                                    <div class="absolute inset-0 flex flex-col justify-between pointer-events-none" aria-hidden="true">
                                        @foreach ($chartMeta['y_ticks'] as $tick)
                                            <div class="lp-bento-gridline border-t w-full"></div>
                                        @endforeach
                                    </div>

                                    <div class="relative z-[2] h-full flex items-end justify-between gap-1.5 sm:gap-3 px-1">
                                        @foreach ($chartItems as $idx => $col)
                                            @php
                                                $isPeak = ($idx === $peakIdx);
                                                $yMax = max(1, (int) $chartMeta['y_max']);
                                                $primaryPct = $col['primary'] > 0 ? max(8, min(100, round(($col['primary'] / $yMax) * 100, 1))) : 0;
                                                $secondaryPct = $col['secondary'] > 0 ? max(8, min(100, round(($col['secondary'] / $yMax) * 100, 1))) : 0;
                                            @endphp
                                            <button
                                                type="button"
                                                data-admin-chart-col
                                                data-chart-title="{{ $col['full_label'] }}"
                                                data-chart-primary="{{ $col['primary'] }}"
                                                data-chart-secondary="{{ $col['secondary'] }}"
                                                data-chart-meta="{{ $col['meta'] }}"
                                                data-chart-url="{{ $col['url'] }}"
                                                aria-pressed="{{ $isPeak ? 'true' : 'false' }}"
                                                aria-label="{{ $col['full_label'] }}: {{ $col['primary'] }} unit tersedia, {{ $col['secondary'] }} unit dipinjam"
                                                class="lp-bento-col flex-1 min-w-0 h-full flex items-end justify-center gap-1.5 {{ $isPeak ? 'is-active' : '' }}"
                                            >
                                                <span class="lp-bento-callout -top-9 px-2.5 py-1 rounded-full text-[11px] font-bold lp-tabular shadow-sm">
                                                    {{ number_format($col['primary']) }} / {{ number_format($col['secondary']) }}
                                                </span>

                                                <span class="h-full flex flex-col items-center justify-end gap-1">
                                                    <span class="lp-bento-dot" aria-hidden="true"></span>
                                                    <span
                                                        class="lp-bento-bar-primary block {{ $col['primary'] === 0 ? 'opacity-30' : '' }}"
                                                        style="--bar-d: {{ 150 + ($idx * 65) }}ms; height: {{ $col['primary'] > 0 ? $primaryPct . '%' : '3px' }};"
                                                    ></span>
                                                </span>

                                                <span class="h-full flex items-end">
                                                    <span
                                                        class="lp-bento-bar-secondary block {{ $col['secondary'] === 0 ? 'opacity-30' : '' }}"
                                                        style="--bar-d: {{ 190 + ($idx * 65) }}ms; height: {{ $col['secondary'] > 0 ? $secondaryPct . '%' : '3px' }};"
                                                    ></span>
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- Label Sumbu X --}}
                            <div class="pl-8 flex items-start justify-between gap-1.5 sm:gap-3 px-1 mt-2.5">
                                @foreach ($chartItems as $col)
                                    <span class="flex-1 min-w-0 text-center text-[11px] font-semibold text-[#475D7A] lp-origami-muted truncate">
                                        {{ $col['label'] }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="mt-5 lp-bento-soft-surface border rounded-2xl px-5 py-12 text-center">
                            <p class="text-sm font-bold text-[#142642] lp-origami-ink">Belum ada data statistik lab</p>
                            <p class="text-xs text-[#475D7A] lp-origami-muted mt-1">Tambahkan kategori dan unit alat terlebih dahulu untuk melihat grafik.</p>
                        </div>
                    @endif
                </div>

                <div class="mt-5 pt-3.5 border-t border-[#EDF3FA] lp-origami-divider flex flex-wrap items-center justify-between gap-2 text-xs">
                    <p id="admin-chart-readout" aria-live="polite" class="text-[#475D7A] lp-origami-muted">
                        @if ($activeChart)
                            <span class="font-bold text-[#142642] lp-origami-ink">{{ $activeChart['full_label'] }}</span>:
                            <span class="lp-tabular font-semibold text-[#142642] lp-origami-ink">{{ number_format($activeChart['primary']) }} tersedia</span>,
                            <span class="lp-tabular font-semibold text-[#0B5CC0] lp-origami-accent">{{ number_format($activeChart['secondary']) }} dipinjam</span>
                            <span>({{ $activeChart['meta'] }})</span>
                        @else
                            Ringkasan kategori laboratorium sekolah.
                        @endif
                    </p>
                    <a
                        id="admin-chart-drilldown"
                        href="{{ $activeChart['url'] ?? route('admin.kategori.index') }}"
                        class="font-bold text-[#0B5CC0] lp-origami-accent hover:underline inline-flex items-center min-h-[36px] shrink-0"
                    >
                        Lihat Alat Lab &rarr;
                    </a>
                </div>
            </section>

            {{-- Kanan (5 Kolom): Kartu Prioritas Perlu Perhatian (Tab Stok Menipis / Pengajuan Menunggu) --}}
            <section aria-label="Daftar Prioritas Admin" class="lg:col-span-5 min-w-0 lp-bento-card p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                        <h2 class="text-base sm:text-lg font-extrabold text-[#142642] lp-origami-ink">
                            Perlu Perhatian
                        </h2>

                        <div class="inline-flex items-center gap-1.5" role="tablist" aria-label="Kategori daftar prioritas admin">
                            <button
                                type="button"
                                role="tab"
                                id="admin-tab-stok"
                                data-admin-queue-tab="stok"
                                aria-selected="true"
                                aria-controls="admin-panel-stok"
                                class="lp-bento-tab is-active min-h-[38px] px-3 rounded-full text-xs font-bold inline-flex items-center gap-1.5"
                            >
                                <span>Stok Menipis</span>
                                <span class="lp-tabular">({{ $alatStokMenipis->count() }})</span>
                            </button>
                            <button
                                type="button"
                                role="tab"
                                id="admin-tab-menunggu"
                                data-admin-queue-tab="menunggu"
                                aria-selected="false"
                                aria-controls="admin-panel-menunggu"
                                class="lp-bento-tab min-h-[38px] px-3 rounded-full text-xs font-bold inline-flex items-center gap-1.5"
                            >
                                <span>Menunggu</span>
                                <span class="lp-tabular">({{ $daftarMenungguAdmin->count() }})</span>
                            </button>
                        </div>
                    </div>

                    {{-- Panel 1: Alat Stok Menipis --}}
                    <div id="admin-panel-stok" role="tabpanel" aria-labelledby="admin-tab-stok" class="mt-4 divide-y divide-[#EDF3FA] lp-origami-divider">
                        @forelse ($alatStokMenipis->take(4) as $alat)
                            <a
                                href="{{ route('admin.alat.edit', $alat) }}"
                                class="lp-bento-row py-2.5 px-2.5 -mx-2.5 flex items-center justify-between gap-3 min-h-[56px]"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="lp-bento-row-thumb w-10 h-10 rounded-full bg-[#EAF3FE] lp-origami-surface-soft border border-[#DCE8F6] flex items-center justify-center shrink-0 overflow-hidden">
                                        <x-alat-illustration
                                            :alat-id="$alat->id_alat"
                                            :kategori="$alat->kategori?->nama_kategori ?? ''"
                                            :nama-alat="$alat->nama_alat"
                                            :fill="true"
                                            class="w-full h-full object-cover"
                                        />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="lp-bento-row-title text-sm font-bold text-[#142642] lp-origami-ink truncate">{{ $alat->nama_alat }}</p>
                                        <p class="text-xs text-[#475D7A] lp-origami-muted truncate">{{ $alat->kategori?->nama_kategori ?? '-' }}</p>
                                    </div>
                                </div>
                                <span class="lp-bento-row-badge shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold lp-tabular {{ $alat->jumlah_tersedia === 0 ? 'bg-[#FEE2E2] text-[#991B1B] dark:bg-[#7F1D1D] dark:text-[#FEE2E2]' : 'bg-[#FEF3C7] text-[#92400E] dark:bg-[#78350F] dark:text-[#FEF3C7]' }}">
                                    {{ $alat->jumlah_tersedia === 0 ? 'Habis' : $alat->jumlah_tersedia . ' unit' }}
                                </span>
                            </a>
                        @empty
                            <div class="lp-bento-soft-surface border rounded-2xl px-4 py-10 text-center">
                                <p class="text-sm font-bold text-[#142642] lp-origami-ink">Stok alat aman</p>
                                <p class="text-xs text-[#475D7A] lp-origami-muted mt-1">Tidak ada alat dengan stok 3 unit atau kurang.</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Panel 2: Peminjaman Menunggu Persetujuan --}}
                    <div id="admin-panel-menunggu" role="tabpanel" aria-labelledby="admin-tab-menunggu" class="mt-4 divide-y divide-[#EDF3FA] lp-origami-divider hidden">
                        @forelse ($daftarMenungguAdmin->take(4) as $pinjam)
                            @php
                                $totalItemPinjam = $pinjam->detailPeminjaman->sum('jumlah_pinjam');
                                $initialBorrower = mb_strtoupper(mb_substr($pinjam->peminjam?->username ?? 'P', 0, 1));
                            @endphp
                            <a
                                href="{{ route('admin.peminjaman.index', ['status' => 'menunggu', 'q' => '#PMJ-' . $pinjam->id_peminjaman]) }}"
                                class="lp-bento-row py-2.5 px-2.5 -mx-2.5 flex items-center justify-between gap-3 min-h-[56px]"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="lp-bento-row-thumb w-10 h-10 rounded-full bg-[#EAF3FE] lp-origami-surface-soft border border-[#DCE8F6] text-[#0B5CC0] lp-origami-accent font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $initialBorrower }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="lp-bento-row-title text-sm font-bold text-[#142642] lp-origami-ink truncate">
                                            <span class="lp-tabular">#PMJ-{{ $pinjam->id_peminjaman }}</span> &middot; {{ $pinjam->peminjam?->username ?? '-' }}
                                        </p>
                                        <p class="text-xs text-[#475D7A] lp-origami-muted lp-tabular truncate">
                                            {{ $pinjam->tanggal_pinjam?->format('d M Y') }} &middot; {{ $totalItemPinjam }} unit diajukan
                                        </p>
                                    </div>
                                </div>
                                <span class="lp-bento-row-badge shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#FEF3C7] text-[#92400E] dark:bg-[#78350F] dark:text-[#FEF3C7]">
                                    Menunggu
                                </span>
                            </a>
                        @empty
                            <div class="lp-bento-soft-surface border rounded-2xl px-4 py-10 text-center">
                                <p class="text-sm font-bold text-[#142642] lp-origami-ink">Antrean persetujuan kosong</p>
                                <p class="text-xs text-[#475D7A] lp-origami-muted mt-1">Belum ada pengajuan peminjaman baru yang menunggu diproses.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="mt-5 pt-3.5 border-t border-[#EDF3FA] lp-origami-divider flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-[#475D7A] lp-origami-muted lp-tabular">
                        Denda tercatat: <strong class="text-[#142642] lp-origami-ink">Rp {{ number_format($ringkasanInv['total_denda'], 0, ',', '.') }}</strong>
                    </span>
                    <a href="{{ route('admin.peminjaman.create') }}" class="font-bold text-[#0B5CC0] lp-origami-accent hover:underline inline-flex items-center min-h-[36px]">
                        + Catat Peminjaman
                    </a>
                </div>
            </section>
        </div>

        {{-- Baris 3 Bento: Tabel Full-Width Log Aktivitas + Akses Cepat Modul Admin --}}
        <section aria-label="Log Aktivitas dan Pintasan Modul Admin" class="lp-bento-card min-w-0 overflow-hidden">
            <div class="px-5 sm:px-6 py-4 sm:py-5 border-b border-[#EDF3FA] lp-origami-divider flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-extrabold text-[#142642] lp-origami-ink">
                        Log Aktivitas Terbaru
                    </h2>
                    <p class="text-xs text-[#475D7A] lp-origami-muted mt-0.5">
                        Catatan perubahan data master, persetujuan, dan pengembalian alat di sistem.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <select
                        id="admin-log-role-filter"
                        aria-label="Filter log berdasarkan peran"
                        class="w-full sm:w-44 h-10 rounded-xl border border-[#DCE8F6] bg-white px-3 text-xs font-semibold text-[#142642]"
                    >
                        <option value="semua">Semua Peran</option>
                        <option value="admin">Admin</option>
                        <option value="petugas">Petugas</option>
                        <option value="peminjam">Peminjam</option>
                    </select>

                    <a
                        href="{{ route('admin.log-aktivitas.index') }}"
                        class="lp-bento-btn-dark inline-flex items-center justify-center min-h-[44px] px-4 rounded-full text-xs font-bold whitespace-nowrap"
                    >
                        Lihat Semua
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="lp-bento-soft-surface border-b border-[#EDF3FA] lp-origami-divider text-[11px] font-bold uppercase tracking-wider text-[#475D7A] lp-origami-muted">
                            <th class="px-5 sm:px-6 py-3">Waktu</th>
                            <th class="px-5 sm:px-6 py-3">Pengguna</th>
                            <th class="px-5 sm:px-6 py-3">Peran</th>
                            <th class="px-5 sm:px-6 py-3">Aktivitas</th>
                        </tr>
                    </thead>
                    <tbody id="admin-log-tbody" class="divide-y divide-[#EDF3FA] lp-origami-divider text-sm">
                        @forelse ($logTerbaru as $log)
                            @php
                                $logRole = $log->user?->role ?? 'lainnya';
                                $roleBadge = match ($logRole) {
                                    'admin' => 'bg-[#EAF3FE] text-[#0B5CC0] dark:bg-[#1E3A8A] dark:text-[#DBEAFE]',
                                    'petugas' => 'bg-[#D1FAE5] text-[#065F46] dark:bg-[#064E3B] dark:text-[#D1FAE5]',
                                    'peminjam' => 'bg-[#FEF3C7] text-[#92400E] dark:bg-[#78350F] dark:text-[#FEF3C7]',
                                    default => 'bg-[#F1F6FC] text-[#475D7A] dark:bg-[#1E293B] dark:text-[#CBD5E1]',
                                };
                            @endphp
                            <tr class="lp-tr-row" data-log-role="{{ $logRole }}">
                                <td class="px-5 sm:px-6 py-3.5 text-xs text-[#475D7A] lp-origami-muted whitespace-nowrap lp-tabular">
                                    {{ $log->waktu?->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-5 sm:px-6 py-3.5 whitespace-nowrap font-bold text-[#142642] lp-origami-ink">
                                    {{ $log->user?->username ?? '-' }}
                                </td>
                                <td class="px-5 sm:px-6 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $roleBadge }}">
                                        {{ $logRole }}
                                    </span>
                                </td>
                                <td class="px-5 sm:px-6 py-3.5 text-xs sm:text-sm text-[#142642] lp-origami-ink">
                                    {{ $log->aksi }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 sm:px-6 py-10 text-center text-sm text-[#475D7A] lp-origami-muted">
                                    Belum ada catatan aktivitas tersimpan.
                                </td>
                            </tr>
                        @endforelse
                        <tr id="admin-log-filter-empty" class="hidden">
                            <td colspan="4" class="px-5 sm:px-6 py-8 text-center text-sm text-[#475D7A] lp-origami-muted">
                                Tidak ada log terbaru untuk peran yang dipilih.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="px-5 sm:px-6 py-3.5 border-t border-[#EDF3FA] lp-origami-divider lp-bento-soft-surface flex flex-wrap items-center justify-between gap-2.5">
                <span class="text-xs font-bold text-[#475D7A] lp-origami-muted">Akses Modul Master:</span>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.users.index') }}" class="lp-bento-btn-outline min-h-[44px] px-3.5 rounded-full text-xs font-semibold inline-flex items-center">
                        Data User
                    </a>
                    <a href="{{ route('admin.kategori.index') }}" class="lp-bento-btn-outline min-h-[44px] px-3.5 rounded-full text-xs font-semibold inline-flex items-center">
                        Kategori Lab
                    </a>
                    <a href="{{ route('admin.alat.index') }}" class="lp-bento-btn-outline min-h-[44px] px-3.5 rounded-full text-xs font-semibold inline-flex items-center">
                        Data Alat
                    </a>
                    <a href="{{ route('admin.peminjaman.index') }}" class="lp-bento-btn-outline min-h-[44px] px-3.5 rounded-full text-xs font-semibold inline-flex items-center">
                        Peminjaman
                    </a>
                    <a href="{{ route('admin.pengembalian.index') }}" class="lp-bento-btn-outline min-h-[44px] px-3.5 rounded-full text-xs font-semibold inline-flex items-center">
                        Pengembalian
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            function initAdminBento() {
                var cols = document.querySelectorAll('[data-admin-chart-col]');
                var readout = document.getElementById('admin-chart-readout');
                var drilldown = document.getElementById('admin-chart-drilldown');

                function activateCol(col) {
                    cols.forEach(function (other) {
                        var active = other === col;
                        other.classList.toggle('is-active', active);
                        other.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });

                    var title = col.getAttribute('data-chart-title') || '';
                    var primary = col.getAttribute('data-chart-primary') || '0';
                    var secondary = col.getAttribute('data-chart-secondary') || '0';
                    var meta = col.getAttribute('data-chart-meta') || '';
                    var url = col.getAttribute('data-chart-url');

                    if (readout) {
                        readout.innerHTML = '';
                        var strongTitle = document.createElement('span');
                        strongTitle.className = 'font-bold text-[#142642] lp-origami-ink';
                        strongTitle.textContent = title;
                        readout.appendChild(strongTitle);
                        readout.appendChild(document.createTextNode(': '));

                        var spanPrim = document.createElement('span');
                        spanPrim.className = 'lp-tabular font-semibold text-[#142642] lp-origami-ink';
                        spanPrim.textContent = primary + ' tersedia';
                        readout.appendChild(spanPrim);
                        readout.appendChild(document.createTextNode(', '));

                        var spanSec = document.createElement('span');
                        spanSec.className = 'lp-tabular font-semibold text-[#0B5CC0] lp-origami-accent';
                        spanSec.textContent = secondary + ' dipinjam';
                        readout.appendChild(spanSec);

                        if (meta) {
                            readout.appendChild(document.createTextNode(' (' + meta + ')'));
                        }
                    }

                    if (drilldown && url) {
                        drilldown.setAttribute('href', url);
                    }
                }

                cols.forEach(function (col) {
                    if (col.dataset.bound === '1') return;
                    col.dataset.bound = '1';
                    col.addEventListener('click', function () {
                        activateCol(col);
                    });
                    col.addEventListener('mouseenter', function () {
                        activateCol(col);
                    });
                    col.addEventListener('focus', function () {
                        activateCol(col);
                    });
                });

                var queueTabs = document.querySelectorAll('[data-admin-queue-tab]');
                var panelStok = document.getElementById('admin-panel-stok');
                var panelMenunggu = document.getElementById('admin-panel-menunggu');

                queueTabs.forEach(function (tab) {
                    if (tab.dataset.bound === '1') return;
                    tab.dataset.bound = '1';
                    tab.addEventListener('click', function () {
                        var target = tab.getAttribute('data-admin-queue-tab');
                        queueTabs.forEach(function (other) {
                            var active = other === tab;
                            other.classList.toggle('is-active', active);
                            other.setAttribute('aria-selected', active ? 'true' : 'false');
                        });
                        if (panelStok) {
                            panelStok.classList.toggle('hidden', target !== 'stok');
                            if (target === 'stok') {
                                panelStok.classList.remove('lp-bento-panel-enter');
                                void panelStok.offsetWidth;
                                panelStok.classList.add('lp-bento-panel-enter');
                            }
                        }
                        if (panelMenunggu) {
                            panelMenunggu.classList.toggle('hidden', target !== 'menunggu');
                            if (target === 'menunggu') {
                                panelMenunggu.classList.remove('lp-bento-panel-enter');
                                void panelMenunggu.offsetWidth;
                                panelMenunggu.classList.add('lp-bento-panel-enter');
                            }
                        }
                    });
                });

                var roleFilter = document.getElementById('admin-log-role-filter');
                var emptyRow = document.getElementById('admin-log-filter-empty');
                var logRows = document.querySelectorAll('#admin-log-tbody tr[data-log-role]');

                if (roleFilter && roleFilter.dataset.bound !== '1') {
                    roleFilter.dataset.bound = '1';
                    roleFilter.addEventListener('change', function () {
                        var selected = roleFilter.value;
                        var visibleCount = 0;

                        logRows.forEach(function (row) {
                            var rowRole = row.getAttribute('data-log-role');
                            var show = selected === 'semua' || rowRole === selected;
                            row.classList.toggle('hidden', !show);
                            if (show) visibleCount++;
                        });

                        if (emptyRow) {
                            emptyRow.classList.toggle('hidden', visibleCount > 0 || logRows.length === 0);
                        }
                    });
                }
            }

            if (!window.__lpAdminBentoTurboBound) {
                window.__lpAdminBentoTurboBound = true;
                document.addEventListener('turbo:load', initAdminBento);
            }

            initAdminBento();
        })();
    </script>
@endpush
