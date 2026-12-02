@php
    $diKeranjang = (int) ($daftarPinjam[$alat->id_alat] ?? 0);
    $habis = $alat->jumlah_tersedia <= 0;
    $maksTercapai = !$habis && $diKeranjang >= $alat->jumlah_tersedia;
@endphp
<article
    style="--d: {{ $delayMs ?? 0 }}ms;"
    data-flip-id="alat-{{ $alat->id_alat }}"
    data-kat-id="{{ $alat->id_kategori }}"
    data-nama="{{ mb_strtolower($alat->nama_alat) }}"
    data-stok="{{ (int) $alat->jumlah_tersedia }}"
    data-cart-card="{{ $alat->id_alat }}"
    data-max-stok="{{ (int) $alat->jumlah_tersedia }}"
    class="lp-card bg-white border border-[#E5E7EB] rounded-xl p-4 flex flex-col justify-between"
>
    <div>
        <a
            href="{{ route('peminjam.katalog.show', $alat) }}"
            class="lp-illu-stage block bg-[#F7F7F8] rounded-xl h-40 flex items-center justify-center mb-3.5 relative group overflow-hidden"
        >
            <x-alat-illustration
                :alat-id="$alat->id_alat"
                :kategori="$alat->kategori?->nama_kategori ?? ''"
                :nama-alat="$alat->nama_alat"
                :fill="true"
                class="lp-illu-svg w-20 h-20"
            />
            <span
                data-cart-badge-pill
                class="{{ $diKeranjang > 0 ? '' : 'hidden' }} absolute top-2 right-2 z-10 px-2 py-0.5 rounded-full bg-[#1F2937] text-white text-[10px] font-semibold"
            >
                {{ $diKeranjang }} di daftar
            </span>
        </a>

        <p class="text-xs text-[#6B7280] truncate">
            {{ $alat->kategori?->nama_kategori ?? 'Umum' }}
        </p>

        <h3 class="mt-1">
            <a
                href="{{ route('peminjam.katalog.show', $alat) }}"
                class="text-sm font-semibold text-[#1F2937] hover:text-[#2563EB] transition line-clamp-2"
            >
                {{ $alat->nama_alat }}
            </a>
        </h3>
    </div>

    <div class="pt-3 mt-3.5 border-t border-[#E5E7EB] flex items-center justify-between gap-2">
        @if ($habis)
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEF2F2] text-[#DC2626]">
                Stok Habis
            </span>
        @else
            <span class="text-xs font-medium text-[#16A34A]">
                Stok: {{ $alat->jumlah_tersedia }} unit
            </span>
        @endif

        <form method="POST" action="{{ route('peminjam.daftar-pinjam.tambah') }}" data-async-cart-add="katalog">
            @csrf
            <input type="hidden" name="id_alat" value="{{ $alat->id_alat }}">
            <input type="hidden" name="jumlah" value="1">
            <button
                type="submit"
                @disabled($habis || $maksTercapai)
                title="{{ $habis ? 'Stok habis' : ($maksTercapai ? 'Maksimal stok sudah di Daftar Pinjam' : 'Tambah 1 unit ke Daftar Pinjam') }}"
                aria-label="Tambah {{ $alat->nama_alat }} ke Daftar Pinjam"
                class="lp-plus-btn w-9 h-9 rounded-full flex items-center justify-center {{ ($habis || $maksTercapai) ? 'bg-[#E5E7EB] text-[#6B7280] cursor-not-allowed' : 'bg-[#2563EB] hover:bg-[#1D4ED8] text-white' }}"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
            </button>
        </form>
    </div>
</article>
