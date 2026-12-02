@extends('layouts.app')

@section('title', 'Tambah Alat Lab')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div>
            <nav class="text-xs text-[#6B7280] mb-1">
                <a href="{{ route('admin.alat.index') }}" class="hover:text-[#2563EB] transition">Manajemen Alat</a>
                <span class="mx-1.5">/</span>
                <span class="text-[#1F2937] font-medium">Tambah Alat</span>
            </nav>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-xl sm:text-2xl font-bold text-[#1F2937] tracking-tight">Tambah Alat Laboratorium</h1>
                <span class="px-2.5 py-0.5 rounded-full bg-[#2563EB] text-white text-[11px] font-semibold">Data Baru</span>
            </div>
        </div>
        <a
            href="{{ route('admin.alat.index') }}"
            class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full border border-[#E5E7EB] bg-white hover:border-[#1F2937] text-xs font-semibold text-[#1F2937] transition self-start sm:self-auto"
        >
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
            <span>Kembali</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Card Form Utama --}}
        <div class="lg:col-span-8 lp-card-3d bg-white border border-[#E5E7EB] rounded-2xl overflow-hidden">
            <div class="h-1.5 w-full bg-[#2563EB]"></div>

            <form method="POST" action="{{ route('admin.alat.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="p-6 space-y-5">
                    <div class="flex items-center gap-3 pb-4 border-b border-[#F3F4F6]">
                        <span class="w-10 h-10 rounded-xl bg-[#EFF6FF] text-[#2563EB] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                                <line x1="12" y1="22.08" x2="12" y2="12"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-[#1F2937]">Informasi Alat Lab</h2>
                            <p class="text-xs text-[#6B7280]">Lengkapi nama peralatan, kategori laboratorium, dan stok awal.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="nama_alat" class="block text-xs font-semibold text-[#1F2937] mb-1.5">Nama Alat</label>
                            <input
                                id="nama_alat"
                                type="text"
                                name="nama_alat"
                                value="{{ old('nama_alat') }}"
                                required
                                maxlength="150"
                                placeholder="Contoh: Mikroskop Monokuler"
                                class="w-full h-10 px-3.5 rounded-xl bg-[#F7F7F8] focus:bg-white border border-[#E5E7EB] text-sm text-[#1F2937] placeholder-[#6B7280] focus:border-[#2563EB] focus:outline-none transition"
                            >
                            @error('nama_alat')
                                <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="id_kategori" class="block text-xs font-semibold text-[#1F2937] mb-1.5">Kategori</label>
                            <select
                                id="id_kategori"
                                name="id_kategori"
                                required
                                class="w-full h-10 px-3.5 rounded-xl bg-white border border-[#E5E7EB] text-sm text-[#1F2937] focus:border-[#2563EB] focus:outline-none transition"
                            >
                                <option value="">Pilih kategori</option>
                                @foreach ($kategoris as $kat)
                                    <option value="{{ $kat->id_kategori }}" {{ (string) old('id_kategori') === (string) $kat->id_kategori ? 'selected' : '' }}>
                                        {{ $kat->nama_kategori }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_kategori')
                                <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="jumlah_tersedia" class="block text-xs font-semibold text-[#1F2937] mb-1.5">Jumlah Stok Tersedia</label>
                            <input
                                id="jumlah_tersedia"
                                type="number"
                                name="jumlah_tersedia"
                                value="{{ old('jumlah_tersedia', 0) }}"
                                min="0"
                                step="1"
                                required
                                class="w-full h-10 px-3.5 rounded-xl bg-[#F7F7F8] focus:bg-white border border-[#E5E7EB] text-sm font-semibold text-[#1F2937] focus:border-[#2563EB] focus:outline-none transition"
                            >
                            @error('jumlah_tersedia')
                                <p class="mt-1 text-xs text-[#DC2626]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @include('admin.alat._illustration_controls')
                </div>

                <div class="px-6 py-4 bg-[#F7F7F8] border-t border-[#E5E7EB] flex items-center justify-end gap-2.5">
                    <a
                        href="{{ route('admin.alat.index') }}"
                        class="inline-flex items-center h-9 px-5 rounded-full border border-[#E5E7EB] bg-white hover:border-[#1F2937] text-xs font-semibold text-[#1F2937] transition"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="lp-btn-red h-9 px-6 rounded-full bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-xs font-semibold transition"
                    >
                        Simpan Alat
                    </button>
                </div>
            </form>
        </div>

        {{-- Sidebar Preview Kartu Katalog --}}
        @include('admin.alat._preview_sidebar')
    </div>
@endsection
