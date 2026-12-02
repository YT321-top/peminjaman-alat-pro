@extends('layouts.app')

@section('title', 'Data Peminjaman')

@php
    $tabs = [
        'semua' => 'Semua',
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    $tabDots = [
        'menunggu' => 'bg-[#D97706] dark:bg-[#FCD34D]',
        'disetujui' => 'bg-[#0F6CD8] dark:bg-[#60A5FA]',
        'selesai' => 'bg-[#16A34A] dark:bg-[#34D399]',
        'ditolak' => 'bg-[#DC2626] dark:bg-[#FCA5A5]',
    ];

    $alatCatalog = $alats->map(fn ($a) => [
        'id' => (int) $a->id_alat,
        'nama' => $a->nama_alat,
        'kategori' => $a->kategori?->nama_kategori ?? 'Umum',
        'stok' => (int) $a->jumlah_tersedia,
    ])->values()->all();

    $oldModalMode = old('_modal_mode');
    $oldEditId = old('_edit_id');
    $oldItems = old('items');
    $reopenModal = $oldModalMode && ($errors->any() || session('error'));

    $preparedTransactions = $peminjamans->map(function ($pinjam) {
        $totalUnits = (int) $pinjam->detailPeminjaman->sum('jumlah_pinjam');
        $username = $pinjam->peminjam?->username ?? '-';
        $initial = mb_strtoupper(mb_substr($username, 0, 1));

        $statusConfig = match ($pinjam->status) {
            'menunggu' => [
                'label' => 'Menunggu',
                'pill' => 'bg-[#FEF3C7] text-[#92400E] dark:bg-[#78350F] dark:text-[#FEF3C7]',
                'dot' => 'bg-[#D97706] dark:bg-[#FCD34D]',
            ],
            'disetujui' => [
                'label' => 'Disetujui',
                'pill' => 'bg-[#EAF3FE] text-[#0B5CC0] dark:bg-[#1E3A8A] dark:text-[#DBEAFE]',
                'dot' => 'bg-[#0F6CD8] dark:bg-[#60A5FA]',
            ],
            'selesai' => [
                'label' => 'Selesai',
                'pill' => 'bg-[#D1FAE5] text-[#065F46] dark:bg-[#064E3B] dark:text-[#D1FAE5]',
                'dot' => 'bg-[#16A34A] dark:bg-[#34D399]',
            ],
            default => [
                'label' => 'Ditolak',
                'pill' => 'bg-[#FEE2E2] text-[#991B1B] dark:bg-[#7F1D1D] dark:text-[#FEE2E2]',
                'dot' => 'bg-[#DC2626] dark:bg-[#FCA5A5]',
            ],
        };

        $kembali = $pinjam->pengembalian;
        if ($kembali && $kembali->id_petugas !== null) {
            $footerNote = 'Kembali ' . ($kembali->tanggal_kembali?->format('d/m/Y') ?? '-');
            if ((int) $kembali->denda > 0) {
                $footerNote .= ' · Denda Rp ' . number_format((int) $kembali->denda, 0, ',', '.');
            }
        } elseif ($kembali) {
            $footerNote = 'Ajuan kembali ' . ($kembali->tanggal_kembali?->format('d/m/Y') ?? '-');
        } else {
            $footerNote = match ($pinjam->status) {
                'menunggu' => 'Menunggu persetujuan',
                'disetujui' => 'Sedang dipinjam',
                'ditolak' => 'Pengajuan ditolak',
                default => 'Selesai diproses',
            };
        }

        $trxPayload = [
            'id' => (int) $pinjam->id_peminjaman,
            'code' => '#PMJ-' . $pinjam->id_peminjaman,
            'id_user' => (int) $pinjam->id_user,
            'username' => $username,
            'id_petugas' => $pinjam->id_petugas ? (int) $pinjam->id_petugas : '',
            'tanggal_pinjam' => $pinjam->tanggal_pinjam?->toDateString() ?? today()->toDateString(),
            'status' => $pinjam->status,
            'update_url' => route('admin.peminjaman.update', $pinjam),
            'destroy_url' => route('admin.peminjaman.destroy', $pinjam),
            'items' => $pinjam->detailPeminjaman->map(fn ($d) => [
                'id_alat' => (int) $d->id_alat,
                'jumlah_pinjam' => (int) $d->jumlah_pinjam,
            ])->values()->all(),
        ];

        return [
            'model' => $pinjam,
            'totalUnits' => $totalUnits,
            'username' => $username,
            'initial' => $initial,
            'statusConfig' => $statusConfig,
            'footerNote' => $footerNote,
            'trxPayload' => $trxPayload,
        ];
    });
@endphp

@section('content')
    <div class="space-y-5 pb-8">
        {{-- Header Halaman --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pt-1">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-[#0B5CC0] lp-origami-accent tracking-wide">
                    Manajemen Transaksi
                </p>
                <h1 class="mt-1 text-2xl sm:text-[1.75rem] font-extrabold text-[#142642] lp-origami-ink tracking-tight leading-tight">
                    Data Peminjaman
                </h1>
                <p class="mt-1.5 text-xs sm:text-sm text-[#475D7A] lp-origami-muted">
                    Kelola <span class="lp-tabular font-semibold text-[#142642] lp-origami-ink">{{ number_format($counts['semua'] ?? 0) }}</span> transaksi peminjaman multi-alat dengan sinkronisasi stok otomatis.
                </p>
            </div>
            <div class="shrink-0">
                <button
                    type="button"
                    onclick="openCreateModal()"
                    class="lp-bento-btn-dark inline-flex items-center justify-center gap-2 min-h-[44px] px-5 rounded-full text-xs sm:text-sm font-bold"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    <span>Tambah Peminjaman</span>
                </button>
            </div>
        </div>

        {{-- Bar Kontrol Terpadu: Status Pill, Pencarian & Switcher Tampilan --}}
        <section aria-label="Filter dan Pencarian Data Peminjaman" class="lp-bento-card p-3 sm:p-4 flex flex-col xl:flex-row xl:items-center justify-between gap-3.5">
            <nav aria-label="Filter status peminjaman" class="lp-no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5 xl:pb-0 min-w-0">
                @foreach ($tabs as $key => $label)
                    @php
                        $isActive = $status === $key;
                        $params = array_filter([
                            'status' => $key !== 'semua' ? $key : null,
                            'q' => $q !== '' ? $q : null,
                        ], fn ($v) => $v !== null);
                    @endphp
                    <a
                        href="{{ route('admin.peminjaman.index', $params) }}"
                        class="lp-bento-tab {{ $isActive ? 'is-active' : '' }} min-h-[40px] px-3.5 rounded-full text-xs font-bold whitespace-nowrap inline-flex items-center gap-2 shrink-0"
                    >
                        @if (isset($tabDots[$key]))
                            <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $isActive ? 'bg-white' : $tabDots[$key] }}" aria-hidden="true"></span>
                        @endif
                        <span>{{ $label }}</span>
                        <span class="lp-tabular text-[11px] {{ $isActive ? 'opacity-90' : 'opacity-75' }}">
                            {{ $counts[$key] ?? 0 }}
                        </span>
                    </a>
                @endforeach
            </nav>

            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 shrink-0">
                <form method="GET" action="{{ route('admin.peminjaman.index') }}" class="flex items-center gap-2 w-full sm:w-auto min-w-0">
                    @if ($status !== 'semua')
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <div class="relative flex-1 sm:w-56 min-w-0">
                        <svg class="w-4 h-4 text-[#475D7A] lp-origami-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <line x1="20" y1="20" x2="16.2" y2="16.2"/>
                        </svg>
                        <input
                            id="filter-search-input"
                            type="search"
                            name="q"
                            value="{{ $q }}"
                            aria-label="Cari kode #PMJ atau username peminjam"
                            placeholder="Cari #PMJ atau username..."
                            class="w-full min-h-[42px] bg-[#F6FAFF] focus:bg-white text-xs sm:text-sm text-[#142642] placeholder-[#5B708B] pl-9 pr-3.5 rounded-full border border-[#DCE8F6] focus:border-[#0F6CD8] focus:outline-none transition"
                        >
                    </div>
                    <button
                        type="submit"
                        class="lp-bento-btn-dark min-h-[42px] px-4 rounded-full text-xs font-bold shrink-0"
                    >
                        Cari
                    </button>
                </form>

                {{-- Segmented Control: Mode Kartu vs Tabel --}}
                <div
                    role="radiogroup"
                    aria-label="Mode tampilan daftar peminjaman"
                    class="lp-pmj-seg-group self-start sm:self-auto inline-flex items-center gap-0.5 shrink-0"
                >
                    <button
                        type="button"
                        id="pmj-view-cards"
                        role="radio"
                        aria-checked="true"
                        data-pmj-view="cards"
                        class="lp-pmj-seg-btn is-active min-h-[36px] px-3 text-xs font-bold inline-flex items-center gap-1.5"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                            <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                            <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                            <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                        </svg>
                        <span>Kartu</span>
                    </button>
                    <button
                        type="button"
                        id="pmj-view-table"
                        role="radio"
                        aria-checked="false"
                        data-pmj-view="table"
                        class="lp-pmj-seg-btn min-h-[36px] px-3 text-xs font-bold inline-flex items-center gap-1.5"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="8" y1="6" x2="21" y2="6"/>
                            <line x1="8" y1="12" x2="21" y2="12"/>
                            <line x1="8" y1="18" x2="21" y2="18"/>
                            <line x1="3" y1="6" x2="3.01" y2="6"/>
                            <line x1="3" y1="12" x2="3.01" y2="12"/>
                            <line x1="3" y1="18" x2="3.01" y2="18"/>
                        </svg>
                        <span>Tabel</span>
                    </button>
                </div>
            </div>
        </section>

        {{-- Info Hasil Filter Aktif --}}
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[#475D7A] lp-origami-muted px-1">
            <div>
                Menampilkan <strong class="font-bold text-[#142642] lp-origami-ink lp-tabular">{{ $peminjamans->count() }}</strong>
                @if ($peminjamans->total() > $peminjamans->count())
                    dari <strong class="font-bold text-[#142642] lp-origami-ink lp-tabular">{{ $peminjamans->total() }}</strong>
                @endif
                transaksi peminjaman
                <span class="hidden sm:inline">
                    &bull; Status: <strong class="font-bold text-[#142642] lp-origami-ink">{{ $tabs[$status] ?? 'Semua' }}</strong>
                    @if ($q !== '')
                        &bull; Kata kunci: <strong class="font-bold text-[#142642] lp-origami-ink">"{{ $q }}"</strong>
                    @endif
                </span>
            </div>

            @if ($status !== 'semua' || $q !== '')
                <a
                    href="{{ route('admin.peminjaman.index') }}"
                    class="inline-flex items-center gap-1.5 min-h-[36px] text-[#0B5CC0] lp-origami-accent hover:underline font-bold"
                >
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="1 4 1 10 7 10"/>
                        <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                    </svg>
                    <span>Reset Filter</span>
                </a>
            @endif
        </div>

        @if ($peminjamans->isNotEmpty())
            {{-- Mode 1: Grid Kartu 3 Kolom Lega & Tenang --}}
            <section id="pmj-cards-view" aria-label="Daftar Kartu Transaksi Peminjaman" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                @foreach ($preparedTransactions as $entry)
                    @php
                        $pinjam = $entry['model'];
                        $sc = $entry['statusConfig'];
                    @endphp
                    <article class="lp-pmj-card min-w-0 p-5 flex flex-col justify-between">
                        <div>
                            {{-- Header Kartu: Kode Transaksi, Tanggal & Badge Status Lembut --}}
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h2 class="text-base font-extrabold text-[#142642] lp-origami-ink tracking-tight lp-tabular">
                                        #PMJ-{{ $pinjam->id_peminjaman }}
                                    </h2>
                                    <p class="mt-1 inline-flex items-center gap-1.5 text-xs text-[#475D7A] lp-origami-muted lp-tabular">
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="3" y="4" width="18" height="18" rx="2"/>
                                            <line x1="16" y1="2" x2="16" y2="6"/>
                                            <line x1="8" y1="2" x2="8" y2="6"/>
                                            <line x1="3" y1="10" x2="21" y2="10"/>
                                        </svg>
                                        <span>{{ $pinjam->tanggal_pinjam?->format('d M Y') }}</span>
                                    </p>
                                </div>

                                <span class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $sc['pill'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $sc['dot'] }}" aria-hidden="true"></span>
                                    <span>{{ $sc['label'] }}</span>
                                </span>
                            </div>

                            {{-- Identitas Peminjam & Petugas Penyetuju --}}
                            <div class="mt-4 flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-full bg-[#EAF3FE] lp-origami-surface-soft text-[#0B5CC0] lp-origami-accent text-xs font-extrabold flex items-center justify-center shrink-0">
                                    {{ $entry['initial'] }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-[#142642] lp-origami-ink truncate">
                                        {{ $entry['username'] }}
                                    </p>
                                    <p class="text-xs text-[#475D7A] lp-origami-muted truncate">
                                        Petugas:
                                        <strong class="font-semibold text-[#142642] lp-origami-ink">{{ $pinjam->petugas?->username ?? 'Belum diproses' }}</strong>
                                    </p>
                                </div>
                            </div>

                            {{-- Kotak Rincian Alat --}}
                            <div class="mt-4 lp-bento-soft-surface border rounded-2xl p-3.5">
                                <div class="flex items-center justify-between gap-2 text-[11px] font-bold tracking-wider text-[#475D7A] lp-origami-muted uppercase">
                                    <span>Rincian Alat</span>
                                    <span class="lp-tabular">{{ $entry['totalUnits'] }} unit</span>
                                </div>

                                <ul class="mt-2.5 space-y-2">
                                    @forelse ($pinjam->detailPeminjaman as $detail)
                                        <li class="flex items-center justify-between gap-2.5 text-xs sm:text-[13px]">
                                            <span class="text-[#142642] lp-origami-ink font-semibold truncate">
                                                {{ $detail->alat?->nama_alat ?? 'Alat tidak ditemukan' }}
                                            </span>
                                            <span class="lp-pmj-qty-chip shrink-0 px-2 py-0.5 rounded-md text-xs font-bold lp-tabular">
                                                {{ $detail->jumlah_pinjam }}x
                                            </span>
                                        </li>
                                    @empty
                                        <li class="py-1 text-xs text-[#475D7A] lp-origami-muted">Belum ada rincian alat.</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>

                        {{-- Footer Kartu: Status Pengembalian Nyata & Tombol Aksi Terpisah --}}
                        <div class="mt-4 pt-3.5 border-t border-[#EDF3FA] lp-origami-divider flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-medium text-[#475D7A] lp-origami-muted lp-tabular">
                                {{ $entry['footerNote'] }}
                            </span>

                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    data-trx='@json($entry['trxPayload'])'
                                    onclick="openEditModalFromButton(this)"
                                    class="lp-bento-btn-outline min-h-[38px] px-3.5 rounded-full text-xs font-bold"
                                >
                                    Edit
                                </button>

                                <button
                                    type="button"
                                    data-trx='@json($entry['trxPayload'])'
                                    onclick="openDeleteModalFromButton(this)"
                                    class="lp-pmj-btn-danger min-h-[38px] px-3.5 rounded-full text-xs font-bold"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>

            {{-- Mode 2: Tampilan Tabel Ringkas untuk Pemindaian Cepat --}}
            <section id="pmj-table-view" aria-label="Tabel Transaksi Peminjaman" class="hidden lp-bento-card min-w-0 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="lp-bento-soft-surface border-b border-[#EDF3FA] lp-origami-divider text-[11px] font-bold uppercase tracking-wider text-[#475D7A] lp-origami-muted">
                                <th class="px-5 py-3.5">Kode &amp; Tanggal</th>
                                <th class="px-5 py-3.5">Peminjam &amp; Petugas</th>
                                <th class="px-5 py-3.5">Rincian Alat</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EDF3FA] lp-origami-divider text-sm">
                            @foreach ($preparedTransactions as $entry)
                                @php
                                    $pinjam = $entry['model'];
                                    $sc = $entry['statusConfig'];
                                @endphp
                                <tr class="lp-tr-row">
                                    <td class="px-5 py-3.5 whitespace-nowrap align-top">
                                        <p class="font-extrabold text-[#142642] lp-origami-ink lp-tabular">#PMJ-{{ $pinjam->id_peminjaman }}</p>
                                        <p class="text-xs text-[#475D7A] lp-origami-muted lp-tabular mt-0.5">{{ $pinjam->tanggal_pinjam?->format('d/m/Y') }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap align-top">
                                        <p class="font-bold text-[#142642] lp-origami-ink">{{ $entry['username'] }}</p>
                                        <p class="text-xs text-[#475D7A] lp-origami-muted mt-0.5">
                                            Petugas: {{ $pinjam->petugas?->username ?? 'Belum diproses' }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-3.5 align-top">
                                        <ul class="space-y-1">
                                            @forelse ($pinjam->detailPeminjaman as $detail)
                                                <li class="text-xs text-[#142642] lp-origami-ink">
                                                    <span class="font-semibold">{{ $detail->alat?->nama_alat ?? 'Alat tidak ditemukan' }}</span>
                                                    <span class="text-[#475D7A] lp-origami-muted lp-tabular">({{ $detail->jumlah_pinjam }}x)</span>
                                                </li>
                                            @empty
                                                <li class="text-xs text-[#475D7A] lp-origami-muted">Belum ada rincian alat.</li>
                                            @endforelse
                                        </ul>
                                        <p class="text-[11px] text-[#475D7A] lp-origami-muted mt-1 lp-tabular">{{ $entry['footerNote'] }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap align-top">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold {{ $sc['pill'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $sc['dot'] }}" aria-hidden="true"></span>
                                            <span>{{ $sc['label'] }}</span>
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right align-top">
                                        <div class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                data-trx='@json($entry['trxPayload'])'
                                                onclick="openEditModalFromButton(this)"
                                                class="lp-bento-btn-outline min-h-[38px] px-3.5 rounded-full text-xs font-bold"
                                            >
                                                Edit
                                            </button>

                                            <button
                                                type="button"
                                                data-trx='@json($entry['trxPayload'])'
                                                onclick="openDeleteModalFromButton(this)"
                                                class="lp-pmj-btn-danger min-h-[38px] px-3.5 rounded-full text-xs font-bold"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            {{-- Empty State --}}
            <section class="lp-bento-card p-10 sm:p-12 text-center">
                <div class="w-14 h-14 rounded-full lp-bento-soft-surface border text-[#0B5CC0] lp-origami-accent flex items-center justify-center mx-auto mb-3.5">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <line x1="20" y1="20" x2="16.2" y2="16.2"/>
                    </svg>
                </div>
                <h2 class="text-base font-extrabold text-[#142642] lp-origami-ink">Transaksi peminjaman tidak ditemukan</h2>
                <p class="text-xs sm:text-sm text-[#475D7A] lp-origami-muted mt-1.5 max-w-md mx-auto leading-relaxed">
                    Tidak ada kode transaksi atau username peminjam yang cocok dengan kata kunci maupun filter status yang dipilih.
                </p>
                @if ($status !== 'semua' || $q !== '')
                    <a
                        href="{{ route('admin.peminjaman.index') }}"
                        class="lp-bento-btn-dark mt-5 inline-flex items-center justify-center min-h-[42px] px-5 rounded-full text-xs font-bold"
                    >
                        Tampilkan Semua Transaksi
                    </a>
                @else
                    <button
                        type="button"
                        onclick="openCreateModal()"
                        class="lp-bento-btn-dark mt-5 inline-flex items-center justify-center min-h-[42px] px-5 rounded-full text-xs font-bold"
                    >
                        + Tambah Peminjaman Pertama
                    </button>
                @endif
            </section>
        @endif

        {{-- Pagination --}}
        @if ($peminjamans->hasPages())
            <div class="pt-2">
                {{ $peminjamans->links() }}
            </div>
        @endif
    </div>

    {{-- ==================================================================
         MODAL FORM EDIT & TAMBAH PEMINJAMAN (max-w-[820px] max-h-[92vh])
         ================================================================== --}}
    <div
        id="form-modal"
        class="no-print fixed inset-0 z-50 hidden items-center justify-center bg-[#0B1120]/55 backdrop-blur-sm p-3 sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="form-modal-title"
    >
        <div class="lp-pmj-modal-surface relative rounded-[24px] shadow-2xl max-w-[820px] w-full max-h-[92vh] flex flex-col overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-[#EDF3FA] lp-origami-divider flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 id="form-modal-title" class="text-base font-extrabold text-[#142642] lp-origami-ink tracking-tight">
                        Tambah Peminjaman
                    </h2>
                    <span id="form-modal-subtitle" class="px-2.5 py-0.5 rounded-full bg-[#EAF3FE] lp-origami-surface-soft text-[#0B5CC0] lp-origami-accent text-[11px] font-bold">
                        Transaksi Baru
                    </span>
                </div>
                <button
                    type="button"
                    onclick="closeFormModal()"
                    title="Tutup Form"
                    aria-label="Tutup Form"
                    class="w-9 h-9 rounded-full lp-bento-btn-outline flex items-center justify-center shrink-0"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <form id="transaction-form" method="POST" action="{{ route('admin.peminjaman.store') }}" class="flex flex-col flex-1 min-h-0">
                @csrf
                <input type="hidden" name="_method" id="form-method-input" value="PUT" disabled>
                <input type="hidden" name="_modal_mode" id="form-modal-mode" value="create">
                <input type="hidden" name="_edit_id" id="form-edit-id" value="">

                <div id="form-modal-body" class="px-5 sm:px-6 py-4 space-y-4 overflow-y-auto flex-1">
                    @if ($reopenModal)
                        <div class="rounded-xl bg-[#FEF2F2] border border-[#FECACA] px-3.5 py-2.5 text-xs text-[#991B1B] dark:bg-[#7F1D1D] dark:border-[#B91C1C] dark:text-[#FEE2E2]">
                            @if (session('error'))
                                <p class="font-semibold">{{ session('error') }}</p>
                            @endif
                            @if ($errors->any())
                                <p class="font-semibold mb-1">Periksa kembali isian form:</p>
                                <ul class="list-disc list-inside space-y-0.5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif

                    {{-- Info Sinkronisasi Stok Otomatis --}}
                    <div class="lp-bento-soft-surface border rounded-xl px-3.5 py-2.5 text-xs text-[#475D7A] lp-origami-muted flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-[#0B5CC0] lp-origami-accent shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="16" x2="12" y2="12"/>
                            <line x1="12" y1="8" x2="12.01" y2="8"/>
                        </svg>
                        <span>
                            <strong class="font-bold text-[#142642] lp-origami-ink">Sinkronisasi Stok Otomatis:</strong>
                            Hanya status <span class="font-bold text-[#0B5CC0] lp-origami-accent">Disetujui</span> yang mengurangi
                            <code class="lp-pmj-qty-chip font-mono text-[11px] px-1.5 py-0.5 rounded">jumlah_tersedia</code>;
                            status lainnya tidak menahan stok.
                        </span>
                    </div>

                    {{-- Grid 4 Kolom Sejajar --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label for="form-peminjam" class="block text-xs font-bold text-[#142642] lp-origami-ink mb-1.5">Peminjam</label>
                            <select
                                id="form-peminjam"
                                name="id_user"
                                required
                                class="w-full h-10 rounded-xl border border-[#DCE8F6] bg-white px-2.5 text-xs font-semibold text-[#142642] focus:border-[#0F6CD8] focus:outline-none transition"
                            >
                                <option value="">Pilih peminjam</option>
                                @foreach ($peminjams as $u)
                                    <option value="{{ $u->id_user }}">{{ $u->username }} ({{ $u->role }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="form-approver" class="block text-xs font-bold text-[#142642] lp-origami-ink mb-1.5">
                                Petugas <span class="font-normal text-[#475D7A] lp-origami-muted">(Opsional)</span>
                            </label>
                            <select
                                id="form-approver"
                                name="id_petugas"
                                class="w-full h-10 rounded-xl border border-[#DCE8F6] bg-white px-2.5 text-xs font-semibold text-[#142642] focus:border-[#0F6CD8] focus:outline-none transition"
                            >
                                <option value="">Belum ada</option>
                                @foreach ($petugass as $ptg)
                                    <option value="{{ $ptg->id_user }}">{{ $ptg->username }} ({{ $ptg->role }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="form-tanggal" class="block text-xs font-bold text-[#142642] lp-origami-ink mb-1.5">Tanggal Pinjam</label>
                            <input
                                id="form-tanggal"
                                type="date"
                                name="tanggal_pinjam"
                                value="{{ today()->toDateString() }}"
                                required
                                class="w-full h-10 rounded-xl border border-[#DCE8F6] bg-white px-2.5 text-xs font-semibold text-[#142642] focus:border-[#0F6CD8] focus:outline-none transition"
                            >
                        </div>

                        <div>
                            <label for="form-status" class="block text-xs font-bold text-[#142642] lp-origami-ink mb-1.5">Status Peminjaman</label>
                            <select
                                id="form-status"
                                name="status"
                                required
                                class="w-full h-10 rounded-xl border border-[#DCE8F6] bg-white px-2.5 text-xs font-semibold text-[#142642] focus:border-[#0F6CD8] focus:outline-none transition"
                            >
                                <option value="menunggu">Menunggu</option>
                                <option value="disetujui">Disetujui</option>
                                <option value="selesai">Selesai</option>
                                <option value="ditolak">Ditolak</option>
                            </select>
                        </div>
                    </div>

                    {{-- Section Rincian Alat Dipinjam --}}
                    <div class="pt-3 border-t border-[#EDF3FA] lp-origami-divider">
                        <div class="flex items-center justify-between gap-2 mb-2.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-xs font-extrabold text-[#142642] lp-origami-ink">Rincian Alat Dipinjam</h3>
                                <span class="text-xs text-[#475D7A] lp-origami-muted hidden sm:inline">&bull; Pilih alat &amp; jumlah unit</span>
                            </div>
                            <button
                                type="button"
                                onclick="addToolRow()"
                                class="lp-bento-btn-outline inline-flex items-center gap-1.5 min-h-[36px] px-3.5 rounded-full text-xs font-bold shrink-0"
                            >
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="12" y1="5" x2="12" y2="19"/>
                                    <line x1="5" y1="12" x2="19" y2="12"/>
                                </svg>
                                <span>Tambah Baris</span>
                            </button>
                        </div>

                        <div id="tool-rows-container" class="grid grid-cols-1 md:grid-cols-2 gap-2.5"></div>
                    </div>
                </div>

                <div class="px-5 sm:px-6 py-3.5 lp-bento-soft-surface border-t border-[#EDF3FA] lp-origami-divider flex items-center justify-end gap-2.5 shrink-0">
                    <button
                        type="button"
                        onclick="closeFormModal()"
                        class="lp-bento-btn-outline min-h-[40px] px-4 rounded-full text-xs font-bold"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        id="form-submit-btn"
                        class="lp-bento-btn-dark min-h-[40px] px-5 rounded-full text-xs font-bold"
                    >
                        Simpan Peminjaman
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ==================================================================
         MODAL KONFIRMASI HAPUS TRANSAKSI
         ================================================================== --}}
    <div
        id="delete-modal"
        class="no-print fixed inset-0 z-[100] hidden items-center justify-center bg-[#0B1120]/55 backdrop-blur-sm p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-modal-title"
    >
        <div class="lp-modal-pop lp-pmj-modal-surface relative rounded-[24px] shadow-2xl max-w-[380px] w-full px-6 pt-6 pb-5 text-center">
            <button
                type="button"
                onclick="closeDeleteModal()"
                aria-label="Tutup Konfirmasi Hapus"
                class="lp-bento-btn-outline absolute top-3.5 right-3.5 w-9 h-9 rounded-full flex items-center justify-center"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>

            <div class="mx-auto w-14 h-14 rounded-full bg-[#FEE2E2] text-[#991B1B] dark:bg-[#7F1D1D] dark:text-[#FEE2E2] flex items-center justify-center" aria-hidden="true">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    <line x1="10" y1="11" x2="10" y2="17"/>
                    <line x1="14" y1="11" x2="14" y2="17"/>
                </svg>
            </div>

            <h3 id="delete-modal-title" class="mt-3.5 text-base font-extrabold text-[#142642] lp-origami-ink leading-snug">Hapus Transaksi?</h3>

            <p id="delete-modal-desc" class="mt-2 text-xs text-[#475D7A] lp-origami-muted leading-relaxed"></p>

            <p id="delete-stock-note" class="hidden mt-3 rounded-xl bg-[#FEF2F2] border border-[#FECACA] px-3 py-2 text-xs text-[#991B1B] dark:bg-[#7F1D1D] dark:border-[#B91C1C] dark:text-[#FEE2E2] leading-relaxed text-left">
                Transaksi ini berstatus <strong>Disetujui</strong>. Menghapus transaksi akan otomatis mengembalikan seluruh stok alat ke <code class="font-mono text-[11px]">jumlah_tersedia</code>.
            </p>

            <form id="delete-form" method="POST" action="" class="mt-5 flex flex-col items-center gap-2">
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="w-full min-h-[42px] px-6 rounded-full bg-[#DC2626] hover:bg-[#B91C1C] text-white text-xs font-bold shadow-sm transition"
                >
                    Ya, Hapus Data
                </button>
                <button
                    type="button"
                    onclick="closeDeleteModal()"
                    class="w-full min-h-[40px] px-4 rounded-full lp-bento-btn-outline text-xs font-bold"
                >
                    Batal
                </button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const alatCatalog = @json($alatCatalog);
            const storeUrl = @json(route('admin.peminjaman.store'));
            const updateBaseUrl = @json(url('/admin/peminjaman'));
            const todayStr = @json(today()->toDateString());
            const defaultPeminjamId = @json((string) ($peminjams->first()?->id_user ?? ''));

            let draftRows = [];

            const formModal = document.getElementById('form-modal');
            const formModalBody = document.getElementById('form-modal-body');
            const transactionForm = document.getElementById('transaction-form');
            const methodInput = document.getElementById('form-method-input');
            const modeInput = document.getElementById('form-modal-mode');
            const editIdInput = document.getElementById('form-edit-id');
            const modalTitle = document.getElementById('form-modal-title');
            const modalSubtitle = document.getElementById('form-modal-subtitle');
            const submitBtn = document.getElementById('form-submit-btn');

            const selectPeminjam = document.getElementById('form-peminjam');
            const selectApprover = document.getElementById('form-approver');
            const inputTanggal = document.getElementById('form-tanggal');
            const selectStatus = document.getElementById('form-status');
            const rowsContainer = document.getElementById('tool-rows-container');

            const deleteModal = document.getElementById('delete-modal');
            const deleteForm = document.getElementById('delete-form');
            const deleteTitle = document.getElementById('delete-modal-title');
            const deleteDesc = document.getElementById('delete-modal-desc');
            const deleteStockNote = document.getElementById('delete-stock-note');

            function ensureOptionExists(selectEl, value, label) {
                if (!value || !selectEl) return;
                const valStr = String(value);
                const exists = Array.from(selectEl.options).some(opt => opt.value === valStr);
                if (!exists) {
                    const opt = document.createElement('option');
                    opt.value = valStr;
                    opt.textContent = label;
                    selectEl.appendChild(opt);
                }
            }

            function renderToolRows() {
                if (!rowsContainer) return;
                rowsContainer.innerHTML = '';

                if (draftRows.length === 0) {
                    draftRows.push({
                        id_alat: alatCatalog.length > 0 ? String(alatCatalog[0].id) : '',
                        jumlah_pinjam: 1,
                    });
                }

                const disableDelete = draftRows.length <= 1;

                draftRows.forEach(function (row, idx) {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'flex items-center gap-2 lp-bento-soft-surface border rounded-xl p-2';

                    const selectWrap = document.createElement('div');
                    selectWrap.className = 'flex-1 min-w-0';

                    const select = document.createElement('select');
                    select.name = 'items[' + idx + '][id_alat]';
                    select.required = true;
                    select.setAttribute('aria-label', 'Alat Laboratorium');
                    select.className = 'w-full h-9 rounded-lg border border-[#DCE8F6] bg-white px-2.5 text-xs font-semibold text-[#142642] focus:border-[#0F6CD8] focus:outline-none transition';

                    const placeholder = document.createElement('option');
                    placeholder.value = '';
                    placeholder.textContent = 'Pilih alat';
                    select.appendChild(placeholder);

                    alatCatalog.forEach(function (alat) {
                        const opt = document.createElement('option');
                        opt.value = String(alat.id);
                        opt.textContent = alat.nama + ' (Stok: ' + alat.stok + ')';
                        if (String(row.id_alat) === String(alat.id)) {
                            opt.selected = true;
                        }
                        select.appendChild(opt);
                    });

                    select.addEventListener('change', function () {
                        draftRows[idx].id_alat = this.value;
                    });

                    selectWrap.appendChild(select);

                    const qtyInput = document.createElement('input');
                    qtyInput.type = 'number';
                    qtyInput.name = 'items[' + idx + '][jumlah_pinjam]';
                    qtyInput.min = '1';
                    qtyInput.max = '10000';
                    qtyInput.step = '1';
                    qtyInput.required = true;
                    qtyInput.value = String(Math.max(1, parseInt(row.jumlah_pinjam, 10) || 1));
                    qtyInput.title = 'Jumlah Unit';
                    qtyInput.setAttribute('aria-label', 'Jumlah Unit');
                    qtyInput.className = 'w-16 h-9 shrink-0 text-center rounded-lg border border-[#DCE8F6] bg-white px-1.5 text-xs font-bold text-[#142642] lp-tabular focus:border-[#0F6CD8] focus:outline-none transition';

                    qtyInput.addEventListener('input', function () {
                        const parsed = parseInt(this.value, 10);
                        draftRows[idx].jumlah_pinjam = !isNaN(parsed) && parsed > 0 ? parsed : 1;
                    });

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.title = disableDelete ? 'Minimal 1 baris alat' : 'Hapus Baris';
                    removeBtn.disabled = disableDelete;
                    removeBtn.textContent = 'Hapus';
                    removeBtn.className = disableDelete
                        ? 'shrink-0 h-9 px-2.5 rounded-lg border border-[#DCE8F6] bg-white text-[11px] font-semibold text-[#9CA3AF] opacity-60 cursor-not-allowed'
                        : 'lp-pmj-btn-danger shrink-0 h-9 px-2.5 rounded-lg text-[11px] font-bold';

                    removeBtn.addEventListener('click', function () {
                        if (draftRows.length <= 1) return;
                        draftRows.splice(idx, 1);
                        renderToolRows();
                    });

                    wrapper.appendChild(selectWrap);
                    wrapper.appendChild(qtyInput);
                    wrapper.appendChild(removeBtn);
                    rowsContainer.appendChild(wrapper);
                });
            }

            window.addToolRow = function () {
                const usedIds = draftRows.map(r => String(r.id_alat));
                const nextAlat = alatCatalog.find(a => !usedIds.includes(String(a.id))) || alatCatalog[0];
                draftRows.push({
                    id_alat: nextAlat ? String(nextAlat.id) : '',
                    jumlah_pinjam: 1,
                });
                renderToolRows();

                if (formModalBody) {
                    formModalBody.scrollTo({ top: formModalBody.scrollHeight, behavior: 'smooth' });
                }
            };

            function showFormModal() {
                if (!formModal) return;
                formModal.classList.remove('hidden');
                formModal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            }

            window.closeFormModal = function () {
                if (window.LpDropdown) window.LpDropdown.close();
                if (!formModal) return;
                formModal.classList.add('hidden');
                formModal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            };

            window.openCreateModal = function () {
                if (!transactionForm) return;
                transactionForm.action = storeUrl;
                methodInput.disabled = true;
                modeInput.value = 'create';
                editIdInput.value = '';

                modalTitle.textContent = 'Tambah Peminjaman';
                modalSubtitle.textContent = 'Transaksi Baru';
                submitBtn.textContent = 'Simpan Peminjaman';

                selectPeminjam.value = defaultPeminjamId;
                selectApprover.value = '';
                inputTanggal.value = todayStr;
                selectStatus.value = 'menunggu';

                draftRows = [
                    {
                        id_alat: alatCatalog.length > 0 ? String(alatCatalog[0].id) : '',
                        jumlah_pinjam: 1,
                    },
                ];
                renderToolRows();
                showFormModal();
            };

            window.openEditModalFromButton = function (btn) {
                const trx = JSON.parse(btn.getAttribute('data-trx'));
                openEditModal(trx);
            };

            function openEditModal(trx) {
                if (!transactionForm) return;
                transactionForm.action = trx.update_url;
                methodInput.disabled = false;
                methodInput.value = 'PUT';
                modeInput.value = 'edit';
                editIdInput.value = String(trx.id);

                modalTitle.textContent = 'Edit Peminjaman ' + trx.code;
                modalSubtitle.textContent = 'Mode Edit Transaksi';
                submitBtn.textContent = 'Simpan Perubahan';

                ensureOptionExists(selectPeminjam, trx.id_user, trx.username);
                selectPeminjam.value = String(trx.id_user || '');
                selectApprover.value = trx.id_petugas ? String(trx.id_petugas) : '';
                inputTanggal.value = trx.tanggal_pinjam || todayStr;
                selectStatus.value = trx.status || 'menunggu';

                draftRows = Array.isArray(trx.items) && trx.items.length > 0
                    ? trx.items.map(item => ({
                        id_alat: String(item.id_alat),
                        jumlah_pinjam: parseInt(item.jumlah_pinjam, 10) || 1,
                    }))
                    : [{ id_alat: alatCatalog.length > 0 ? String(alatCatalog[0].id) : '', jumlah_pinjam: 1 }];

                renderToolRows();
                showFormModal();
            }

            window.openDeleteModalFromButton = function (btn) {
                if (!deleteModal) return;
                const trx = JSON.parse(btn.getAttribute('data-trx'));
                deleteForm.action = trx.destroy_url;
                deleteTitle.textContent = 'Hapus Transaksi ' + trx.code + '?';

                deleteDesc.textContent = '';
                deleteDesc.appendChild(document.createTextNode('Apakah Anda yakin ingin menghapus data peminjaman '));
                const strongCode = document.createElement('strong');
                strongCode.className = 'text-[#142642] lp-origami-ink font-bold';
                strongCode.textContent = trx.code;
                deleteDesc.appendChild(strongCode);
                deleteDesc.appendChild(document.createTextNode(' milik '));
                const strongUser = document.createElement('strong');
                strongUser.className = 'text-[#142642] lp-origami-ink font-bold';
                strongUser.textContent = trx.username;
                deleteDesc.appendChild(strongUser);
                deleteDesc.appendChild(document.createTextNode('? Data yang dihapus tidak dapat dipulihkan.'));

                if (trx.status === 'disetujui') {
                    deleteStockNote.classList.remove('hidden');
                } else {
                    deleteStockNote.classList.add('hidden');
                }

                deleteModal.classList.remove('hidden');
                deleteModal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
            };

            window.closeDeleteModal = function () {
                if (!deleteModal) return;
                deleteModal.classList.add('hidden');
                deleteModal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            };

            if (formModal) {
                formModal.addEventListener('click', function (e) {
                    if (e.target === formModal) closeFormModal();
                });
            }

            if (deleteModal) {
                deleteModal.addEventListener('click', function (e) {
                    if (e.target === deleteModal) closeDeleteModal();
                });
            }

            function onEscKey(e) {
                if (e.key === 'Escape' && formModal && document.body.contains(formModal)) {
                    if (!formModal.classList.contains('hidden')) closeFormModal();
                    if (deleteModal && !deleteModal.classList.contains('hidden')) closeDeleteModal();
                }
            }
            document.addEventListener('keydown', onEscKey);
            document.addEventListener('turbo:before-cache', function () {
                closeFormModal();
                closeDeleteModal();
                document.removeEventListener('keydown', onEscKey);
            }, { once: true });

            function initPmjViewSwitcher() {
                const cardsView = document.getElementById('pmj-cards-view');
                const tableView = document.getElementById('pmj-table-view');
                const buttons = document.querySelectorAll('[data-pmj-view]');
                if (!cardsView || !tableView || !buttons.length) return;

                function applyView(mode, animateSwitch) {
                    const useTable = mode === 'table';
                    cardsView.classList.toggle('hidden', useTable);
                    tableView.classList.toggle('hidden', !useTable);

                    buttons.forEach(function (btn) {
                        const active = btn.getAttribute('data-pmj-view') === (useTable ? 'table' : 'cards');
                        btn.classList.toggle('is-active', active);
                        btn.setAttribute('aria-checked', active ? 'true' : 'false');
                    });

                    if (animateSwitch) {
                        const revealedEls = useTable
                            ? [tableView]
                            : Array.from(cardsView.querySelectorAll('.lp-pmj-card'));
                        revealedEls.forEach(function (el) {
                            el.classList.remove('lp-revealed', 'is-visible', 'lp-reveal');
                            delete el.dataset.lpRevealPending;
                        });
                        document.dispatchEvent(new CustomEvent('lp:reveal-refresh'));
                    }
                }

                let savedMode = 'cards';
                try {
                    const stored = localStorage.getItem('lp-admin-peminjaman-view');
                    if (stored === 'table' || stored === 'cards') {
                        savedMode = stored;
                    }
                } catch (e) {}
                applyView(savedMode, false);
                if (savedMode === 'table') {
                    document.dispatchEvent(new CustomEvent('lp:reveal-refresh'));
                }

                buttons.forEach(function (btn, idx) {
                    if (btn.dataset.bound === '1') return;
                    btn.dataset.bound = '1';

                    btn.addEventListener('click', function () {
                        const nextMode = btn.getAttribute('data-pmj-view') || 'cards';
                        applyView(nextMode, true);
                        try {
                            localStorage.setItem('lp-admin-peminjaman-view', nextMode);
                        } catch (e) {}
                    });

                    btn.addEventListener('keydown', function (e) {
                        if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
                        e.preventDefault();
                        const nextIdx = (idx + (e.key === 'ArrowRight' ? 1 : buttons.length - 1)) % buttons.length;
                        const nextBtn = buttons[nextIdx];
                        nextBtn.focus();
                        nextBtn.click();
                    });
                });
            }

            initPmjViewSwitcher();

            @if ($reopenModal)
                (function () {
                    const prevMode = @json($oldModalMode);
                    const prevEditId = @json($oldEditId);
                    const prevUser = @json((string) old('id_user', ''));
                    const prevApprover = @json((string) old('id_petugas', ''));
                    const prevTanggal = @json((string) old('tanggal_pinjam', today()->toDateString()));
                    const prevStatus = @json((string) old('status', 'menunggu'));
                    const prevItems = @json(is_array($oldItems) ? array_values($oldItems) : []);

                    if (prevMode === 'edit' && prevEditId) {
                        transactionForm.action = updateBaseUrl + '/' + prevEditId;
                        methodInput.disabled = false;
                        methodInput.value = 'PUT';
                        modeInput.value = 'edit';
                        editIdInput.value = String(prevEditId);
                        modalTitle.textContent = 'Edit Peminjaman #PMJ-' + prevEditId;
                        modalSubtitle.textContent = 'Mode Edit Transaksi';
                        submitBtn.textContent = 'Simpan Perubahan';
                    } else {
                        transactionForm.action = storeUrl;
                        methodInput.disabled = true;
                        modeInput.value = 'create';
                        editIdInput.value = '';
                        modalTitle.textContent = 'Tambah Peminjaman';
                        modalSubtitle.textContent = 'Transaksi Baru';
                        submitBtn.textContent = 'Simpan Peminjaman';
                    }

                    selectPeminjam.value = prevUser;
                    selectApprover.value = prevApprover;
                    inputTanggal.value = prevTanggal;
                    selectStatus.value = prevStatus;

                    draftRows = prevItems.length > 0
                        ? prevItems.map(item => ({
                            id_alat: String(item.id_alat || ''),
                            jumlah_pinjam: parseInt(item.jumlah_pinjam, 10) || 1,
                        }))
                        : [{ id_alat: alatCatalog.length > 0 ? String(alatCatalog[0].id) : '', jumlah_pinjam: 1 }];

                    renderToolRows();
                    showFormModal();
                })();
            @endif
        })();
    </script>
@endpush
