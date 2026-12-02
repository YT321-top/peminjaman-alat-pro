@extends('layouts.app')

@section('title', 'Daftar Pinjam')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-xl font-bold text-[#1F2937]">Daftar Pinjam</h1>
            <p class="text-sm text-[#6B7280] mt-0.5">Periksa kembali alat dan jumlah yang akan diajukan peminjaman.</p>
        </div>
        <a
            href="{{ route('peminjam.katalog.index') }}"
            class="inline-flex items-center justify-center h-9 px-4 rounded-full border border-[#E5E7EB] bg-white hover:border-[#1F2937] text-xs font-semibold text-[#1F2937] transition"
        >
            Lanjut Pilih Alat
        </a>
    </div>

    @if (empty($items))
        <div class="lp-card-lg bg-white border border-[#E5E7EB] rounded-xl p-10 text-center max-w-2xl mx-auto">
            <div class="w-16 h-16 rounded-xl bg-[#F7F7F8] border border-[#E5E7EB] mx-auto flex items-center justify-center mb-4">
                <svg class="w-7 h-7 text-[#6B7280]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <path d="M16 10a4 4 0 0 1-8 0"/>
                </svg>
            </div>
            <h2 class="text-base font-bold text-[#1F2937]">Daftar Pinjam Masih Kosong</h2>
            <p class="text-sm text-[#6B7280] mt-1">Pilih satu atau beberapa alat laboratorium dari katalog untuk mulai mengajukan peminjaman.</p>
            <a
                href="{{ route('peminjam.katalog.index') }}"
                class="mt-5 inline-flex items-center h-10 px-6 rounded-full bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-xs font-semibold transition"
            >
                Buka Katalog Alat
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Kiri (8 kolom): Daftar Item Alat Terpilih --}}
            <section class="lp-panel-lg lg:col-span-8 bg-white border border-[#E5E7EB] rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-[#E5E7EB] flex items-center justify-between">
                    <h2 id="daftar-total-jenis-top" class="text-sm font-bold text-[#1F2937]">Alat Terpilih ({{ $totalJenis }} jenis)</h2>
                    <span id="daftar-total-unit-top" class="text-xs text-[#6B7280]">Total {{ $totalUnit }} unit</span>
                </div>

                <div class="divide-y divide-[#E5E7EB]">
                    @foreach ($items as $item)
                        @php
                            $alat = $item['alat'];
                            $qty = $item['jumlah_pinjam'];
                            $melebihi = $item['melebihi_stok'];
                        @endphp
                        <div
                            data-cart-item
                            data-alat-id="{{ $alat->id_alat }}"
                            data-update-url="{{ route('peminjam.daftar-pinjam.update', $alat) }}"
                            data-max-stok="{{ (int) $alat->jumlah_tersedia }}"
                            data-synced-qty="{{ $qty }}"
                            class="lp-sub-item p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                        >
                            <div class="flex items-center gap-4 min-w-0">
                                <a
                                    href="{{ route('peminjam.katalog.show', $alat) }}"
                                    class="w-16 h-16 rounded-lg bg-[#F7F7F8] border border-[#E5E7EB] flex items-center justify-center shrink-0 overflow-hidden"
                                >
                                    <x-alat-illustration
                                        :alat-id="$alat->id_alat"
                                        :kategori="$alat->kategori?->nama_kategori ?? ''"
                                        :nama-alat="$alat->nama_alat"
                                        :fill="true"
                                        class="lp-mini-svg w-12 h-12"
                                    />
                                </a>
                                <div class="min-w-0">
                                    <p class="text-[11px] uppercase tracking-wider text-[#6B7280]">
                                        {{ $alat->kategori?->nama_kategori ?? 'Umum' }}
                                    </p>
                                    <a
                                        href="{{ route('peminjam.katalog.show', $alat) }}"
                                        class="text-sm font-semibold text-[#1F2937] hover:text-[#2563EB] transition block truncate mt-0.5"
                                    >
                                        {{ $alat->nama_alat }}
                                    </a>
                                    <p
                                        data-stock-status
                                        class="text-xs mt-1 {{ $melebihi ? 'font-medium text-[#DC2626]' : 'text-[#16A34A]' }}"
                                    >
                                        @if ($melebihi)
                                            Stok tersedia saat ini hanya {{ $alat->jumlah_tersedia }} unit. Sesuaikan jumlah sebelum mengajukan.
                                        @else
                                            Stok tersedia: {{ $alat->jumlah_tersedia }} unit
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                {{-- Stepper - 1 + (Instan tanpa reload, sinkron di latar belakang) --}}
                                <div class="flex items-center border border-[#E5E7EB] rounded-lg bg-white overflow-hidden">
                                    <button
                                        type="button"
                                        data-qty-minus
                                        @disabled($qty <= 1)
                                        class="w-8 h-9 flex items-center justify-center text-sm font-bold text-[#1F2937] hover:bg-[#F7F7F8] disabled:text-[#9CA3AF] disabled:cursor-not-allowed transition"
                                        aria-label="Kurangi jumlah"
                                    >
                                        -
                                    </button>

                                    <input
                                        type="number"
                                        data-qty-input
                                        value="{{ $qty }}"
                                        min="1"
                                        max="{{ max(1, $alat->jumlah_tersedia) }}"
                                        aria-label="Jumlah {{ $alat->nama_alat }}"
                                        class="w-12 h-9 text-center text-xs font-semibold text-[#1F2937] border-x border-[#E5E7EB] focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                    >

                                    <button
                                        type="button"
                                        data-qty-plus
                                        @disabled($qty >= $alat->jumlah_tersedia)
                                        class="w-8 h-9 flex items-center justify-center text-sm font-bold text-[#1F2937] hover:bg-[#F7F7F8] disabled:text-[#9CA3AF] disabled:cursor-not-allowed transition"
                                        aria-label="Tambah jumlah"
                                    >
                                        +
                                    </button>
                                </div>

                                {{-- Hapus Item --}}
                                <form method="POST" action="{{ route('peminjam.daftar-pinjam.hapus', $alat) }}" data-async-cart-remove>
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="h-9 px-3 rounded-lg border border-[#E5E7EB] text-xs font-medium text-[#6B7280] hover:border-[#DC2626] hover:text-[#DC2626] transition"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Kanan (4 kolom): Panel Ringkasan & Submit Pengajuan --}}
            <aside style="--d: 90ms;" class="lp-card-lg lg:col-span-4 bg-white border border-[#E5E7EB] rounded-xl p-5">
                <h2 class="text-sm font-bold text-[#1F2937] pb-3 border-b border-[#E5E7EB]">Ringkasan Pengajuan</h2>

                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-xs text-[#6B7280]">Total Jenis Alat</dt>
                        <dd id="daftar-total-jenis-summary" class="text-xs font-semibold text-[#1F2937]">{{ $totalJenis }} jenis</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-xs text-[#6B7280]">Total Unit Dipinjam</dt>
                        <dd id="daftar-total-unit-summary" class="text-xs font-semibold text-[#1F2937]">{{ $totalUnit }} unit</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-xs text-[#6B7280]">Batas Pinjam Standar</dt>
                        <dd class="text-xs font-semibold text-[#1F2937]">3 hari</dd>
                    </div>
                </dl>

                <form id="daftar-ajukan-form" method="POST" action="{{ route('peminjam.daftar-pinjam.ajukan') }}" class="mt-5 pt-4 border-t border-[#E5E7EB] space-y-4">
                    @csrf

                    <div>
                        <label for="tanggal_pinjam" class="block text-xs font-semibold text-[#1F2937] mb-1.5">
                            Tanggal Pinjam
                        </label>
                        <input
                            id="tanggal_pinjam"
                            type="date"
                            name="tanggal_pinjam"
                            value="{{ old('tanggal_pinjam', now()->toDateString()) }}"
                            min="{{ now()->toDateString() }}"
                            required
                            class="w-full h-10 px-3 rounded-lg border border-[#E5E7EB] text-sm text-[#1F2937] focus:border-[#2563EB] focus:outline-none transition"
                        >
                        @error('tanggal_pinjam')
                            <p class="text-xs text-[#DC2626] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <p
                        id="daftar-melebihi-banner"
                        class="{{ $adaMelebihiStok ? '' : 'hidden' }} text-xs text-[#DC2626] bg-[#FEF2F2] border border-[#FECACA] rounded-lg px-3 py-2"
                    >
                        Ada item yang melebihi stok tersedia. Sesuaikan jumlah terlebih dahulu.
                    </p>

                    <button
                        id="daftar-ajukan-btn"
                        type="submit"
                        @disabled($adaMelebihiStok)
                        class="lp-btn-red w-full h-10 rounded-full text-xs font-semibold {{ $adaMelebihiStok ? 'bg-[#E5E7EB] text-[#6B7280] cursor-not-allowed' : 'bg-[#2563EB] hover:bg-[#1D4ED8] text-white' }}"
                    >
                        Ajukan Peminjaman
                    </button>

                    <a
                        href="{{ route('peminjam.katalog.index') }}"
                        class="w-full h-10 rounded-full border border-[#E5E7EB] bg-white hover:border-[#1F2937] text-xs font-semibold text-[#1F2937] flex items-center justify-center transition"
                    >
                        Lanjut Pilih Alat
                    </a>
                </form>
            </aside>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            const DEBOUNCE_MS = 280;
            const pendingTimers = new Map();
            const dirtyRows = new Map();

            function getCsrfToken() {
                const meta = document.querySelector('meta[name="csrf-token"]');
                return meta ? meta.getAttribute('content') : '';
            }

            function syncRow(row, keepalive) {
                const url = row.getAttribute('data-update-url');
                const input = row.querySelector('[data-qty-input]');
                if (!url || !input) return Promise.resolve();

                const maxStok = Math.max(1, parseInt(row.getAttribute('data-max-stok') || '1', 10) || 1);
                let qty = parseInt(input.value, 10);
                if (Number.isNaN(qty) || qty < 1) qty = 1;
                if (qty > maxStok) qty = maxStok;

                const lastSynced = parseInt(row.getAttribute('data-synced-qty') || '0', 10);
                dirtyRows.delete(row);
                if (qty === lastSynced) return Promise.resolve();

                row.setAttribute('data-synced-qty', String(qty));

                return fetch(url, {
                    method: 'PATCH',
                    keepalive: !!keepalive,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ jumlah: qty }),
                })
                    .then(function (res) {
                        return res.json().catch(function () { return null; }).then(function (data) {
                            return { ok: res.ok, data: data };
                        });
                    })
                    .then(function (result) {
                        if (!result.ok) {
                            row.setAttribute('data-synced-qty', String(lastSynced));
                            if (result.data && typeof result.data.max_stok === 'number') {
                                row.setAttribute('data-max-stok', String(result.data.max_stok));
                            }
                            if (result.data && result.data.message && typeof window.lpToast === 'function') {
                                window.lpToast('error', result.data.message);
                            }
                        }
                    })
                    .catch(function () {
                        row.setAttribute('data-synced-qty', String(lastSynced));
                    });
            }

            function flushAllPending(keepalive) {
                pendingTimers.forEach(function (timerId) {
                    window.clearTimeout(timerId);
                });
                pendingTimers.clear();

                const tasks = [];
                dirtyRows.forEach(function (_val, row) {
                    tasks.push(syncRow(row, keepalive));
                });
                return Promise.all(tasks);
            }

            function recalculateTotals() {
                const rows = Array.from(document.querySelectorAll('[data-cart-item]'));
                if (!rows.length) return;

                let totalUnit = 0;
                let adaMelebihi = false;

                rows.forEach(function (row) {
                    const input = row.querySelector('[data-qty-input]');
                    const minusBtn = row.querySelector('[data-qty-minus]');
                    const plusBtn = row.querySelector('[data-qty-plus]');
                    const statusEl = row.querySelector('[data-stock-status]');
                    const maxStok = parseInt(row.getAttribute('data-max-stok') || '0', 10) || 0;

                    let qty = parseInt(input ? input.value : '1', 10);
                    if (Number.isNaN(qty) || qty < 1) qty = 1;

                    totalUnit += qty;
                    const melebihi = qty > maxStok;
                    if (melebihi) adaMelebihi = true;

                    if (minusBtn) minusBtn.disabled = qty <= 1;
                    if (plusBtn) plusBtn.disabled = qty >= maxStok;

                    if (statusEl) {
                        statusEl.className = 'text-xs mt-1 ' + (melebihi ? 'font-medium text-[#DC2626]' : 'text-[#16A34A]');
                        statusEl.textContent = melebihi
                            ? 'Stok tersedia saat ini hanya ' + maxStok + ' unit. Sesuaikan jumlah sebelum mengajukan.'
                            : 'Stok tersedia: ' + maxStok + ' unit';
                    }
                });

                const jenisTopEl = document.getElementById('daftar-total-jenis-top');
                const jenisSumEl = document.getElementById('daftar-total-jenis-summary');
                const topEl = document.getElementById('daftar-total-unit-top');
                const sumEl = document.getElementById('daftar-total-unit-summary');
                const bannerEl = document.getElementById('daftar-melebihi-banner');
                const submitBtn = document.getElementById('daftar-ajukan-btn');

                if (jenisTopEl) jenisTopEl.textContent = 'Alat Terpilih (' + rows.length + ' jenis)';
                if (jenisSumEl) jenisSumEl.textContent = rows.length + ' jenis';
                if (topEl) topEl.textContent = 'Total ' + totalUnit + ' unit';
                if (sumEl) sumEl.textContent = totalUnit + ' unit';
                if (bannerEl) bannerEl.classList.toggle('hidden', !adaMelebihi);

                if (submitBtn) {
                    submitBtn.disabled = adaMelebihi;
                    submitBtn.classList.toggle('bg-[#E5E7EB]', adaMelebihi);
                    submitBtn.classList.toggle('text-[#6B7280]', adaMelebihi);
                    submitBtn.classList.toggle('cursor-not-allowed', adaMelebihi);
                    submitBtn.classList.toggle('bg-[#2563EB]', !adaMelebihi);
                    submitBtn.classList.toggle('hover:bg-[#1D4ED8]', !adaMelebihi);
                    submitBtn.classList.toggle('text-white', !adaMelebihi);
                }

                window.dispatchEvent(new CustomEvent('lp:bag-count', { detail: { count: totalUnit } }));
            }

            function scheduleRowSync(row) {
                dirtyRows.set(row, true);
                const prevTimer = pendingTimers.get(row);
                if (prevTimer) window.clearTimeout(prevTimer);
                const timerId = window.setTimeout(function () {
                    pendingTimers.delete(row);
                    syncRow(row, false);
                }, DEBOUNCE_MS);
                pendingTimers.set(row, timerId);
            }

            function initDaftarPinjamStepper() {
                const rows = document.querySelectorAll('[data-cart-item]');
                if (!rows.length) return;

                rows.forEach(function (row) {
                    if (row.dataset.stepperBound === '1') return;
                    row.dataset.stepperBound = '1';

                    const input = row.querySelector('[data-qty-input]');
                    const minusBtn = row.querySelector('[data-qty-minus]');
                    const plusBtn = row.querySelector('[data-qty-plus]');
                    const maxStok = Math.max(1, parseInt(row.getAttribute('data-max-stok') || '1', 10) || 1);

                    function applyQty(nextQty) {
                        const clamped = Math.max(1, Math.min(maxStok, nextQty));
                        if (input) input.value = String(clamped);
                        recalculateTotals();
                        scheduleRowSync(row);
                    }

                    if (minusBtn) {
                        minusBtn.addEventListener('click', function () {
                            const cur = parseInt(input ? input.value : '1', 10) || 1;
                            applyQty(cur - 1);
                        });
                    }

                    if (plusBtn) {
                        plusBtn.addEventListener('click', function () {
                            const cur = parseInt(input ? input.value : '1', 10) || 1;
                            applyQty(cur + 1);
                        });
                    }

                    if (input) {
                        input.addEventListener('input', function () {
                            const raw = parseInt(input.value, 10);
                            if (!Number.isNaN(raw) && raw >= 1) {
                                recalculateTotals();
                                scheduleRowSync(row);
                            }
                        });

                        input.addEventListener('change', function () {
                            const raw = parseInt(input.value, 10);
                            applyQty(Number.isNaN(raw) ? 1 : raw);
                        });
                    }
                });

                const ajukanForm = document.getElementById('daftar-ajukan-form');
                if (ajukanForm && ajukanForm.dataset.flushBound !== '1') {
                    ajukanForm.dataset.flushBound = '1';
                    ajukanForm.addEventListener('submit', function (event) {
                        if (ajukanForm.dataset.flushed === '1') return;
                        if (dirtyRows.size === 0 && pendingTimers.size === 0) return;
                        event.preventDefault();
                        flushAllPending(false).finally(function () {
                            ajukanForm.dataset.flushed = '1';
                            if (typeof ajukanForm.requestSubmit === 'function') {
                                ajukanForm.requestSubmit();
                            } else {
                                ajukanForm.submit();
                            }
                        });
                    });
                }
            }

            window.__lpDaftarFlush = flushAllPending;
            window.__lpDaftarInit = initDaftarPinjamStepper;
            window.__lpDaftarRecalculate = recalculateTotals;

            if (!window.__lpDaftarStepperBound) {
                window.__lpDaftarStepperBound = true;
                document.addEventListener('turbo:before-visit', function () {
                    if (typeof window.__lpDaftarFlush === 'function') {
                        window.__lpDaftarFlush(true);
                    }
                });
                window.addEventListener('pagehide', function () {
                    if (typeof window.__lpDaftarFlush === 'function') {
                        window.__lpDaftarFlush(true);
                    }
                });
                document.addEventListener('turbo:load', function () {
                    if (typeof window.__lpDaftarInit === 'function') {
                        window.__lpDaftarInit();
                    }
                });
            }

            initDaftarPinjamStepper();
        })();
    </script>
@endpush
