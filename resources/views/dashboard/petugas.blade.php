@extends('layouts.app')

@section('title', 'Dashboard Petugas')

@php
    $ringkasanPtg = $ringkasanPetugas ?? [
        'selesai_bulan_ini' => 0,
        'total_alat' => 0,
        'total_unit_tersedia' => 0,
        'total_selesai' => 0,
    ];

    $chartItems = $chartMingguanPetugas ?? [];
    $chartMeta = $chartPetugasMeta ?? [
        'max_raw' => 0,
        'y_max' => 4,
        'y_ticks' => [4, 3, 2, 1, 0],
        'has_data' => false,
        'peak_index' => 0,
    ];
    $peakIdx = (int) ($chartMeta['peak_index'] ?? 0);
    $activeChart = $chartItems[$peakIdx] ?? ($chartItems[0] ?? null);
    $daftarDipinjam = $sedangDipinjamTerbaru ?? collect();
@endphp

@section('content')
    <div class="space-y-6 pb-8">
        {{-- Baris 1 Bento: Header Ringkas + 5 Kartu KPI Vertikal --}}
        <section aria-label="Ringkasan Statistik Petugas" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch pt-1">
            <div class="lg:col-span-3 flex flex-col justify-center py-1">
                <p class="text-xs font-semibold text-[#0B5CC0] lp-origami-accent tracking-wide">
                    Halo, {{ auth()->user()->username }}
                </p>
                <h1 class="mt-1 text-2xl sm:text-[1.75rem] font-extrabold tracking-tight text-[#142642] lp-origami-ink leading-tight">
                    Dashboard Petugas
                </h1>
                <p class="mt-2 text-xs sm:text-sm text-[#475D7A] lp-origami-muted leading-relaxed">
                    Pantau <span class="lp-tabular font-semibold text-[#142642] lp-origami-ink">{{ number_format($stats['antrean_menunggu']) }}</span> pengajuan menunggu, verifikasi pengembalian fisik, dan rekap denda bulan ini.
                </p>
                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                    <a
                        href="{{ route('petugas.laporan.index') }}"
                        class="lp-bento-btn-dark inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-full text-xs font-bold"
                    >
                        <span>Buka Laporan</span>
                    </a>
                </div>
            </div>

            <div class="lg:col-span-9 grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-x-3.5 gap-y-5 sm:gap-4 pb-3">
                <a
                    href="{{ route('petugas.pengembalian.index', ['tab' => 'dipinjam']) }}"
                    class="lp-bento-kpi min-w-0 min-h-[154px] px-3.5 py-5 flex flex-col items-center justify-between text-center"
                >
                    <span class="lp-bento-kpi-icon w-11 h-11 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                            <rect x="9" y="3" width="6" height="4" rx="1"/>
                        </svg>
                    </span>
                    <div class="mt-3 min-w-0 w-full">
                        <p class="text-2xl font-extrabold text-[#142642] lp-origami-ink lp-tabular leading-none">
                            {{ number_format($stats['sedang_dipinjam']) }}
                        </p>
                        <p class="mt-2 text-xs font-semibold text-[#475D7A] lp-origami-muted">
                            Sedang Dipinjam
                        </p>
                    </div>
                </a>

                <a
                    href="{{ route('petugas.pengembalian.index', ['tab' => 'verifikasi']) }}"
                    class="lp-bento-kpi min-w-0 min-h-[154px] px-3.5 py-5 flex flex-col items-center justify-between text-center"
                >
                    <span class="lp-bento-kpi-icon w-11 h-11 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="9 14 4 9 9 4"/>
                            <path d="M20 20v-7a4 4 0 0 0-4-4H4"/>
                        </svg>
                    </span>
                    <div class="mt-3 min-w-0 w-full">
                        <p class="text-2xl font-extrabold text-[#142642] lp-origami-ink lp-tabular leading-none">
                            {{ number_format($stats['menunggu_verifikasi']) }}
                        </p>
                        <p class="mt-2 text-xs font-semibold text-[#475D7A] lp-origami-muted">
                            Verifikasi Kembali
                        </p>
                    </div>
                </a>

                <a
                    href="{{ route('petugas.persetujuan.index', ['status' => 'menunggu']) }}"
                    class="lp-bento-kpi lp-bento-kpi--featured min-w-0 min-h-[154px] px-3.5 py-5 flex flex-col items-center justify-between text-center"
                >
                    <span class="lp-bento-kpi-icon w-11 h-11 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <polyline points="12 7 12 12 15 14"/>
                        </svg>
                    </span>
                    <div class="mt-3 mb-2 min-w-0 w-full">
                        <p class="text-2xl font-extrabold text-[#142642] lp-origami-ink lp-tabular leading-none">
                            {{ number_format($stats['antrean_menunggu']) }}
                        </p>
                        <p class="mt-2 text-xs font-bold text-[#142642] lp-origami-ink">
                            Pengajuan Menunggu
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
                    href="{{ route('petugas.pengembalian.index', ['tab' => 'selesai']) }}"
                    class="lp-bento-kpi min-w-0 min-h-[154px] px-3.5 py-5 flex flex-col items-center justify-between text-center"
                >
                    <span class="lp-bento-kpi-icon w-11 h-11 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                    </span>
                    <div class="mt-3 min-w-0 w-full">
                        <p class="text-2xl font-extrabold text-[#142642] lp-origami-ink lp-tabular leading-none">
                            {{ number_format($ringkasanPtg['selesai_bulan_ini']) }}
                        </p>
                        <p class="mt-2 text-xs font-semibold text-[#475D7A] lp-origami-muted">
                            Selesai Bulan Ini
                        </p>
                    </div>
                </a>

                <a
                    href="{{ route('petugas.laporan.index') }}"
                    class="lp-bento-kpi col-span-2 sm:col-span-1 min-w-0 min-h-[154px] px-3 py-5 flex flex-col items-center justify-between text-center"
                >
                    <span class="lp-bento-kpi-icon w-11 h-11 rounded-full flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="8" y1="13" x2="16" y2="13"/>
                            <line x1="8" y1="17" x2="13" y2="17"/>
                        </svg>
                    </span>
                    <div class="mt-3 min-w-0 w-full">
                        <p class="text-lg sm:text-xl font-extrabold text-[#142642] lp-origami-ink lp-tabular leading-none whitespace-nowrap">
                            Rp {{ number_format($stats['total_denda_bulan_ini'], 0, ',', '.') }}
                        </p>
                        <p class="mt-2 text-xs font-semibold text-[#475D7A] lp-origami-muted">
                            Denda Bulan Ini
                        </p>
                    </div>
                </a>
            </div>
        </section>

        {{-- Baris 2 Bento: 7:5 Split Analitik Transaksi Mingguan & Tindak Lanjut Pengembalian --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            {{-- Kiri (7 Kolom): Grafik Batang Vertikal 6 Minggu Terakhir --}}
            <section aria-label="Grafik Aktivitas Peminjaman 6 Minggu Terakhir" class="lg:col-span-7 min-w-0 lp-bento-card p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-base sm:text-lg font-extrabold text-[#142642] lp-origami-ink">
                                Aktivitas 6 Minggu Terakhir
                            </h2>
                            <p class="text-xs text-[#475D7A] lp-origami-muted mt-0.5">
                                Perbandingan pengajuan peminjaman masuk dan pengembalian terverifikasi.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-[#475D7A] lp-origami-muted shrink-0">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#142642] dark:bg-[#F1F5F9]" aria-hidden="true"></span>
                                <span>Pengajuan Masuk</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#6488B8] dark:bg-[#3B82F6]" aria-hidden="true"></span>
                                <span>Selesai Kembali</span>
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
                                                data-petugas-chart-col
                                                data-chart-title="{{ $col['full_label'] }}"
                                                data-chart-primary="{{ $col['primary'] }}"
                                                data-chart-secondary="{{ $col['secondary'] }}"
                                                aria-pressed="{{ $isPeak ? 'true' : 'false' }}"
                                                aria-label="Periode {{ $col['full_label'] }}: {{ $col['primary'] }} pengajuan masuk, {{ $col['secondary'] }} selesai kembali"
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
                            <p class="text-sm font-bold text-[#142642] lp-origami-ink">Belum ada transaksi dalam 6 minggu terakhir</p>
                            <p class="text-xs text-[#475D7A] lp-origami-muted mt-1">Grafik aktivitas mingguan akan muncul otomatis saat pengajuan baru tercatat.</p>
                        </div>
                    @endif
                </div>

                <div class="mt-5 pt-3.5 border-t border-[#EDF3FA] lp-origami-divider flex flex-wrap items-center justify-between gap-2 text-xs">
                    <p id="petugas-chart-readout" aria-live="polite" class="text-[#475D7A] lp-origami-muted">
                        @if ($activeChart)
                            <span class="font-bold text-[#142642] lp-origami-ink">{{ $activeChart['full_label'] }}</span>:
                            <span class="lp-tabular font-semibold text-[#142642] lp-origami-ink">{{ number_format($activeChart['primary']) }} pengajuan</span>,
                            <span class="lp-tabular font-semibold text-[#0B5CC0] lp-origami-accent">{{ number_format($activeChart['secondary']) }} selesai</span>
                        @else
                            Ringkasan transaksi mingguan laboratorium.
                        @endif
                    </p>
                    <a
                        href="{{ route('petugas.laporan.index') }}"
                        class="font-bold text-[#0B5CC0] lp-origami-accent hover:underline inline-flex items-center min-h-[36px] shrink-0"
                    >
                        Lihat Laporan &rarr;
                    </a>
                </div>
            </section>

            {{-- Kanan (5 Kolom): Kartu Tindak Lanjut Pengembalian (Verifikasi Fisik / Sedang Dipinjam) --}}
            <section aria-label="Tindak Lanjut Pengembalian" class="lg:col-span-5 min-w-0 lp-bento-card p-5 sm:p-6 flex flex-col justify-between">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                        <h2 class="text-base sm:text-lg font-extrabold text-[#142642] lp-origami-ink">
                            Tindak Lanjut
                        </h2>

                        <div class="inline-flex items-center gap-1.5" role="tablist" aria-label="Kategori tindak lanjut petugas">
                            <button
                                type="button"
                                role="tab"
                                id="petugas-tab-verifikasi"
                                data-petugas-followup-tab="verifikasi"
                                aria-selected="true"
                                aria-controls="petugas-panel-verifikasi"
                                class="lp-bento-tab is-active min-h-[38px] px-3 rounded-full text-xs font-bold inline-flex items-center gap-1.5"
                            >
                                <span>Verifikasi</span>
                                <span class="lp-tabular">({{ $menungguVerifikasiKembali->count() }})</span>
                            </button>
                            <button
                                type="button"
                                role="tab"
                                id="petugas-tab-dipinjam"
                                data-petugas-followup-tab="dipinjam"
                                aria-selected="false"
                                aria-controls="petugas-panel-dipinjam"
                                class="lp-bento-tab min-h-[38px] px-3 rounded-full text-xs font-bold inline-flex items-center gap-1.5"
                            >
                                <span>Dipinjam</span>
                                <span class="lp-tabular">({{ $daftarDipinjam->count() }})</span>
                            </button>
                        </div>
                    </div>

                    {{-- Panel 1: Menunggu Verifikasi Fisik Pengembalian --}}
                    <div id="petugas-panel-verifikasi" role="tabpanel" aria-labelledby="petugas-tab-verifikasi" class="mt-4 divide-y divide-[#EDF3FA] lp-origami-divider">
                        @forelse ($menungguVerifikasiKembali->take(4) as $item)
                            @php
                                $initialBorrower = mb_strtoupper(mb_substr($item->peminjam?->username ?? 'P', 0, 1));
                                $alatPertama = $item->detailPeminjaman->first()?->alat?->nama_alat ?? 'Alat Lab';
                                $jumlahJenis = $item->detailPeminjaman->count();
                                $ringkasAlat = $jumlahJenis > 1 ? "{$alatPertama} (+" . ($jumlahJenis - 1) . ")" : $alatPertama;
                            @endphp
                            <div class="lp-bento-row py-2.5 px-2.5 -mx-2.5 flex items-center justify-between gap-3 min-h-[60px]">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="lp-bento-row-thumb w-10 h-10 rounded-full bg-[#FEF3C7] border border-[#FDE68A] dark:border-[#92400E] text-[#92400E] dark:bg-[#78350F] dark:text-[#FEF3C7] font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $initialBorrower }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="lp-bento-row-title text-sm font-bold text-[#142642] lp-origami-ink truncate">
                                            <span class="lp-tabular">#PMJ-{{ $item->id_peminjaman }}</span> &middot; {{ $item->peminjam?->username ?? '-' }}
                                        </p>
                                        <p class="text-xs text-[#475D7A] lp-origami-muted truncate">
                                            {{ $ringkasAlat }} &middot; Ajuan {{ $item->pengembalian?->tanggal_kembali?->format('d/m/Y') ?? '-' }}
                                        </p>
                                    </div>
                                </div>
                                <a
                                    href="{{ route('petugas.pengembalian.index', ['tab' => 'verifikasi', 'q' => '#PMJ-' . $item->id_peminjaman]) }}"
                                    class="lp-bento-row-badge lp-bento-btn-dark shrink-0 inline-flex items-center justify-center min-h-[40px] px-3.5 rounded-full text-xs font-bold"
                                >
                                    Verifikasi
                                </a>
                            </div>
                        @empty
                            <div class="lp-bento-soft-surface border rounded-2xl px-4 py-10 text-center">
                                <p class="text-sm font-bold text-[#142642] lp-origami-ink">Tidak ada verifikasi tertunda</p>
                                <p class="text-xs text-[#475D7A] lp-origami-muted mt-1">Semua pengajuan pengembalian dari peminjam sudah dicek fisik.</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Panel 2: Peminjaman Aktif yang Sedang Dipinjam --}}
                    <div id="petugas-panel-dipinjam" role="tabpanel" aria-labelledby="petugas-tab-dipinjam" class="mt-4 divide-y divide-[#EDF3FA] lp-origami-divider hidden">
                        @forelse ($daftarDipinjam->take(4) as $item)
                            @php
                                $initialBorrower = mb_strtoupper(mb_substr($item->peminjam?->username ?? 'P', 0, 1));
                                $alatPertama = $item->detailPeminjaman->first()?->alat?->nama_alat ?? 'Alat Lab';
                                $jumlahJenis = $item->detailPeminjaman->count();
                                $ringkasAlat = $jumlahJenis > 1 ? "{$alatPertama} (+" . ($jumlahJenis - 1) . ")" : $alatPertama;
                            @endphp
                            <div class="lp-bento-row py-2.5 px-2.5 -mx-2.5 flex items-center justify-between gap-3 min-h-[60px]">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="lp-bento-row-thumb w-10 h-10 rounded-full bg-[#EAF3FE] lp-origami-surface-soft border border-[#DCE8F6] text-[#0B5CC0] lp-origami-accent font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $initialBorrower }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="lp-bento-row-title text-sm font-bold text-[#142642] lp-origami-ink truncate">
                                            <span class="lp-tabular">#PMJ-{{ $item->id_peminjaman }}</span> &middot; {{ $item->peminjam?->username ?? '-' }}
                                        </p>
                                        <p class="text-xs text-[#475D7A] lp-origami-muted lp-tabular truncate">
                                            {{ $ringkasAlat }} &middot; Pinjam {{ $item->tanggal_pinjam?->format('d/m/Y') ?? '-' }}
                                        </p>
                                    </div>
                                </div>
                                <a
                                    href="{{ route('petugas.pengembalian.index', ['tab' => 'dipinjam', 'q' => '#PMJ-' . $item->id_peminjaman]) }}"
                                    class="lp-bento-row-badge lp-bento-btn-outline shrink-0 inline-flex items-center justify-center min-h-[40px] px-3.5 rounded-full text-xs font-bold"
                                >
                                    Cek
                                </a>
                            </div>
                        @empty
                            <div class="lp-bento-soft-surface border rounded-2xl px-4 py-10 text-center">
                                <p class="text-sm font-bold text-[#142642] lp-origami-ink">Belum ada alat yang sedang dipinjam</p>
                                <p class="text-xs text-[#475D7A] lp-origami-muted mt-1">Semua alat laboratorium saat ini berada di ruang penyimpanan.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="mt-5 pt-3.5 border-t border-[#EDF3FA] lp-origami-divider flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-[#475D7A] lp-origami-muted lp-tabular">
                        Tarif denda telat: <strong class="text-[#142642] lp-origami-ink">Rp 2.000/hari</strong>
                    </span>
                    <a href="{{ route('petugas.pengembalian.index') }}" class="font-bold text-[#0B5CC0] lp-origami-accent hover:underline inline-flex items-center min-h-[36px]">
                        Buka Pengembalian &rarr;
                    </a>
                </div>
            </section>
        </div>

        {{-- Baris 3 Bento: Tabel Full-Width Antrean Peminjaman Menunggu + Ekspor Laporan --}}
        <section aria-label="Antrean Peminjaman Menunggu" class="lp-bento-card min-w-0 overflow-hidden">
            <div class="px-5 sm:px-6 py-4 sm:py-5 border-b border-[#EDF3FA] lp-origami-divider flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-extrabold text-[#142642] lp-origami-ink">
                        Antrean Peminjaman Menunggu
                    </h2>
                    <p class="text-xs text-[#475D7A] lp-origami-muted mt-0.5">
                        Periksa kecukupan stok alat sebelum menyetujui permohonan peminjaman.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <select
                        id="petugas-queue-stock-filter"
                        aria-label="Filter antrean berdasarkan kesiapan stok"
                        class="w-full sm:w-44 h-10 rounded-xl border border-[#DCE8F6] bg-white px-3 text-xs font-semibold text-[#142642]"
                    >
                        <option value="semua">Semua Antrean</option>
                        <option value="siap">Stok Siap</option>
                        <option value="kurang">Stok Kurang</option>
                    </select>

                    <a
                        href="{{ route('petugas.persetujuan.index', ['status' => 'menunggu']) }}"
                        class="lp-bento-btn-outline inline-flex items-center justify-center min-h-[44px] px-4 rounded-full text-xs font-bold whitespace-nowrap"
                    >
                        Kelola Persetujuan
                    </a>

                    <a
                        href="{{ route('petugas.laporan.export-csv') }}"
                        data-turbo="false"
                        class="lp-bento-btn-dark inline-flex items-center justify-center min-h-[44px] px-4 rounded-full text-xs font-bold whitespace-nowrap"
                    >
                        Export CSV
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="lp-bento-soft-surface border-b border-[#EDF3FA] lp-origami-divider text-[11px] font-bold uppercase tracking-wider text-[#475D7A] lp-origami-muted">
                            <th class="px-5 sm:px-6 py-3">Kode</th>
                            <th class="px-5 sm:px-6 py-3">Peminjam</th>
                            <th class="px-5 sm:px-6 py-3">Tanggal Pinjam</th>
                            <th class="px-5 sm:px-6 py-3">Rincian Alat</th>
                            <th class="px-5 sm:px-6 py-3">Status</th>
                            <th class="px-5 sm:px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="petugas-queue-tbody" class="divide-y divide-[#EDF3FA] lp-origami-divider text-sm">
                        @forelse ($antreanMenunggu as $pinjam)
                            @php
                                $adaStokKurang = $pinjam->detailPeminjaman->contains(
                                    fn ($detail) => $detail->jumlah_pinjam > (int) ($detail->alat?->jumlah_tersedia ?? 0)
                                );
                            @endphp
                            <tr class="lp-tr-row" data-stock-state="{{ $adaStokKurang ? 'kurang' : 'siap' }}">
                                <td class="px-5 sm:px-6 py-3.5 font-bold text-[#142642] lp-origami-ink whitespace-nowrap lp-tabular">
                                    #PMJ-{{ $pinjam->id_peminjaman }}
                                </td>
                                <td class="px-5 sm:px-6 py-3.5 font-semibold text-[#142642] lp-origami-ink whitespace-nowrap">
                                    {{ $pinjam->peminjam?->username ?? '-' }}
                                </td>
                                <td class="px-5 sm:px-6 py-3.5 text-xs text-[#475D7A] lp-origami-muted whitespace-nowrap lp-tabular">
                                    {{ $pinjam->tanggal_pinjam?->format('d/m/Y') }}
                                </td>
                                <td class="px-5 sm:px-6 py-3.5">
                                    <ul class="space-y-1">
                                        @foreach ($pinjam->detailPeminjaman as $detail)
                                            @php
                                                $stok = (int) ($detail->alat?->jumlah_tersedia ?? 0);
                                                $stokKurang = $detail->jumlah_pinjam > $stok;
                                            @endphp
                                            <li class="text-xs text-[#142642] lp-origami-ink">
                                                <span class="font-semibold">{{ $detail->alat?->nama_alat ?? '-' }}</span>
                                                <span class="{{ $stokKurang ? 'text-[#B91C1C] dark:text-[#FCA5A5] font-bold' : 'text-[#475D7A] lp-origami-muted' }} lp-tabular">
                                                    ({{ $detail->jumlah_pinjam }} unit, stok: {{ $stok }}{{ $stokKurang ? ', stok kurang' : '' }})
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="px-5 sm:px-6 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#FEF3C7] text-[#92400E] dark:bg-[#78350F] dark:text-[#FEF3C7]">
                                        Menunggu
                                    </span>
                                </td>
                                <td class="px-5 sm:px-6 py-3.5 text-right whitespace-nowrap">
                                    <a
                                        href="{{ route('petugas.persetujuan.index', ['status' => 'menunggu', 'q' => '#PMJ-' . $pinjam->id_peminjaman]) }}"
                                        class="lp-bento-btn-dark inline-flex items-center justify-center min-h-[40px] px-4 rounded-full text-xs font-bold"
                                    >
                                        Tinjau
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 sm:px-6 py-10 text-center text-sm text-[#475D7A] lp-origami-muted">
                                    Tidak ada pengajuan peminjaman yang menunggu persetujuan.
                                </td>
                            </tr>
                        @endforelse
                        <tr id="petugas-queue-filter-empty" class="hidden">
                            <td colspan="6" class="px-5 sm:px-6 py-8 text-center text-sm text-[#475D7A] lp-origami-muted">
                                Tidak ada antrean yang cocok dengan filter stok saat ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            function initPetugasBento() {
                var cols = document.querySelectorAll('[data-petugas-chart-col]');
                var readout = document.getElementById('petugas-chart-readout');

                function activateCol(col) {
                    cols.forEach(function (other) {
                        var active = other === col;
                        other.classList.toggle('is-active', active);
                        other.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });

                    var title = col.getAttribute('data-chart-title') || '';
                    var primary = col.getAttribute('data-chart-primary') || '0';
                    var secondary = col.getAttribute('data-chart-secondary') || '0';

                    if (readout) {
                        readout.innerHTML = '';
                        var strongTitle = document.createElement('span');
                        strongTitle.className = 'font-bold text-[#142642] lp-origami-ink';
                        strongTitle.textContent = title;
                        readout.appendChild(strongTitle);
                        readout.appendChild(document.createTextNode(': '));

                        var spanPrim = document.createElement('span');
                        spanPrim.className = 'lp-tabular font-semibold text-[#142642] lp-origami-ink';
                        spanPrim.textContent = primary + ' pengajuan';
                        readout.appendChild(spanPrim);
                        readout.appendChild(document.createTextNode(', '));

                        var spanSec = document.createElement('span');
                        spanSec.className = 'lp-tabular font-semibold text-[#0B5CC0] lp-origami-accent';
                        spanSec.textContent = secondary + ' selesai';
                        readout.appendChild(spanSec);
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

                var followupTabs = document.querySelectorAll('[data-petugas-followup-tab]');
                var panelVerifikasi = document.getElementById('petugas-panel-verifikasi');
                var panelDipinjam = document.getElementById('petugas-panel-dipinjam');

                followupTabs.forEach(function (tab) {
                    if (tab.dataset.bound === '1') return;
                    tab.dataset.bound = '1';
                    tab.addEventListener('click', function () {
                        var target = tab.getAttribute('data-petugas-followup-tab');
                        followupTabs.forEach(function (other) {
                            var active = other === tab;
                            other.classList.toggle('is-active', active);
                            other.setAttribute('aria-selected', active ? 'true' : 'false');
                        });
                        if (panelVerifikasi) {
                            panelVerifikasi.classList.toggle('hidden', target !== 'verifikasi');
                            if (target === 'verifikasi') {
                                panelVerifikasi.classList.remove('lp-bento-panel-enter');
                                void panelVerifikasi.offsetWidth;
                                panelVerifikasi.classList.add('lp-bento-panel-enter');
                            }
                        }
                        if (panelDipinjam) {
                            panelDipinjam.classList.toggle('hidden', target !== 'dipinjam');
                            if (target === 'dipinjam') {
                                panelDipinjam.classList.remove('lp-bento-panel-enter');
                                void panelDipinjam.offsetWidth;
                                panelDipinjam.classList.add('lp-bento-panel-enter');
                            }
                        }
                    });
                });

                var stockFilter = document.getElementById('petugas-queue-stock-filter');
                var emptyRow = document.getElementById('petugas-queue-filter-empty');
                var queueRows = document.querySelectorAll('#petugas-queue-tbody tr[data-stock-state]');

                if (stockFilter && stockFilter.dataset.bound !== '1') {
                    stockFilter.dataset.bound = '1';
                    stockFilter.addEventListener('change', function () {
                        var selected = stockFilter.value;
                        var visibleCount = 0;

                        queueRows.forEach(function (row) {
                            var state = row.getAttribute('data-stock-state');
                            var show = selected === 'semua' || state === selected;
                            row.classList.toggle('hidden', !show);
                            if (show) visibleCount++;
                        });

                        if (emptyRow) {
                            emptyRow.classList.toggle('hidden', visibleCount > 0 || queueRows.length === 0);
                        }
                    });
                }
            }

            if (!window.__lpPetugasBentoTurboBound) {
                window.__lpPetugasBentoTurboBound = true;
                document.addEventListener('turbo:load', initPetugasBento);
            }

            initPetugasBento();
        })();
    </script>
@endpush
