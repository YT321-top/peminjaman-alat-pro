@php
    $hasError = $errors->any() || session()->has('error');
    $errorMessage = $errors->first() ?: session('error');
    $statusMessage = session('status');
    $activeRoleTab = in_array(old('role_tab'), ['peminjam', 'petugas', 'admin'], true)
        ? old('role_tab')
        : 'peminjam';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="turbo-visit-control" content="reload">
    <title>Masuk | AlatKita</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    </noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        @keyframes cardShake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-6px); }
            40%, 80% { transform: translateX(6px); }
        }

        .animate-shake {
            animation: cardShake 0.4s ease-in-out;
        }

        .lp-login-backdrop {
            background: linear-gradient(128deg, #E2EEFC 0%, #F1F6FC 48%, #E6F0FD 100%);
        }

        /* Curved dome geometry matching reference: right half-circle on desktop, top arc on mobile */
        .lp-login-dome {
            position: relative;
            overflow: hidden;
        }

        @media (min-width: 768px) {
            .lp-login-dome {
                border-top-left-radius: 240px 50%;
                border-bottom-left-radius: 240px 50%;
            }
        }

        /* Clockwise revolving dial mechanics */
        .lp-dial-rotator {
            transition: transform 780ms cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }

        .lp-dial-counter {
            transition: transform 780ms cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }

        .lp-dial-hand {
            transform-origin: 50% 50%;
            transition: transform 780ms cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }

        .lp-role-art {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transform: rotate(-76deg) scale(0.76);
            transition:
                opacity 520ms cubic-bezier(0.22, 1, 0.36, 1),
                transform 760ms cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }

        .lp-role-art.is-active {
            opacity: 1;
            pointer-events: auto;
            transform: rotate(0deg) scale(1);
            z-index: 3;
        }

        .lp-role-art.is-exiting {
            opacity: 0;
            transform: rotate(76deg) scale(0.76);
            z-index: 2;
        }

        .lp-role-art.no-anim {
            transition: none !important;
        }

        .lp-copy-fade {
            transition: opacity 280ms ease, transform 320ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .lp-copy-fade.is-fading {
            opacity: 0;
            transform: translateY(6px);
        }

        @media (prefers-reduced-motion: reduce) {
            .animate-shake {
                animation: none !important;
            }
            .lp-dial-rotator,
            .lp-dial-counter,
            .lp-dial-hand,
            .lp-copy-fade {
                transition: none !important;
            }
            .lp-role-art {
                transition: opacity 150ms linear !important;
                transform: none !important;
            }
            .lp-role-art.is-exiting {
                transform: none !important;
            }
        }
    </style>
</head>
<body class="lp-login-backdrop min-h-[100dvh] text-[#142642] font-sans antialiased flex items-center justify-center p-2.5 sm:p-4">

    {{-- Toast Feedback --}}
    <div id="toast-container" class="fixed bottom-4 right-4 z-50 flex flex-col gap-2 pointer-events-none" aria-live="polite"></div>

    {{-- Modal Bantuan Akun & Kata Sandi --}}
    <div
        id="help-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-[#0B1120]/50 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="help-modal-title"
    >
        <div class="lp-paper-card w-full max-w-md rounded-2xl p-6">
            <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-[#E6F0FB] pr-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-[#EAF3FE] text-[#0B5CC0] flex items-center justify-center shrink-0">
                        <svg id="help-modal-icon-key" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z"/>
                            <circle cx="16.5" cy="7.5" r=".5" fill="currentColor"/>
                        </svg>
                        <svg id="help-modal-icon-user" class="w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <line x1="19" x2="19" y1="8" y2="14"/>
                            <line x1="22" x2="16" y1="11" y2="11"/>
                        </svg>
                    </span>
                    <h2 id="help-modal-title" class="text-base font-extrabold text-[#142642]">Lupa Kata Sandi?</h2>
                </div>

                <button
                    type="button"
                    id="help-modal-close"
                    aria-label="Tutup dialog bantuan"
                    class="min-w-[44px] min-h-[44px] -mr-2 -mt-2 rounded-xl text-[#475D7A] hover:text-[#142642] hover:bg-[#EAF3FE] inline-flex items-center justify-center transition-colors"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"/>
                        <path d="m6 6 12 12"/>
                    </svg>
                </button>
            </div>

            <div id="help-modal-body" class="py-4 space-y-2.5 text-sm text-[#475D7A] leading-relaxed">
                <p>
                    Pengaturan ulang kata sandi dilakukan langsung oleh <strong class="text-[#142642]">Admin Laboratorium</strong> untuk menjaga keamanan inventaris sekolah.
                </p>
                <div class="bg-[#F4F9FF] border border-[#DCE9F8] rounded-xl p-3.5 text-xs text-[#475D7A]">
                    Silakan temui petugas laboran di ruang <strong class="text-[#142642]">Lab Utama</strong> dengan menyertakan NIS/NIP dan username Anda.
                </div>
            </div>

            <div class="pt-3 border-t border-[#E6F0FB] flex justify-end">
                <button
                    type="button"
                    id="help-modal-ok"
                    class="lp-azure-btn min-h-[44px] px-5 rounded-xl text-xs font-bold"
                >
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    {{-- Kontainer Split Utama: Form Kiri + Kubah Lingkaran Putar Kanan (Mobile: Kubah Atas + Kartu Putih Bawah) --}}
    <main
        id="login-shell"
        class="w-full max-w-[980px] bg-white rounded-[26px] sm:rounded-[32px] border border-[#D8E7F8] shadow-[0_28px_64px_-28px_rgba(13,104,208,0.24)] overflow-hidden grid grid-cols-1 md:grid-cols-12 {{ $hasError ? 'animate-shake' : '' }}"
    >
        {{-- PANEL FORM (Kiri di Desktop, Bawah Menumpuk di Mobile) --}}
        <section class="order-2 md:order-1 md:col-span-6 relative z-20 -mt-6 md:mt-0 rounded-t-[26px] md:rounded-none bg-white px-6 sm:px-8 lg:px-10 py-6 md:py-6 flex flex-col justify-center">
            <div class="w-full max-w-[380px] mx-auto">
                {{-- Identitas Brand --}}
                <div class="flex items-center gap-2.5">
                    <img
                        src="{{ asset('images/logo-alatkita.jpg') }}"
                        alt="Logo AlatKita"
                        width="36"
                        height="36"
                        class="w-9 h-9 rounded-xl object-contain bg-white border border-[#DCE9F8] p-0.5 shadow-sm shrink-0"
                    >
                    <div class="leading-tight">
                        <span class="block text-sm sm:text-base font-extrabold tracking-tight text-[#142642]">
                            Alat<span class="text-[#0F6CD8]">Kita</span>
                        </span>
                        <span class="block text-[11px] font-medium text-[#475D7A]">Inventaris Lab Sekolah</span>
                    </div>
                </div>

                {{-- Judul Form --}}
                <div class="mt-3.5">
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#142642] leading-tight">
                        Masuk ke Akun Anda
                    </h1>
                    <p class="text-xs text-[#475D7A] mt-0.5">
                        Pilih peran akses lalu masukkan username dan kata sandi.
                    </p>
                </div>

                {{-- Pemilih 3 Role (Memutar Dial Kanan Searah Jarum Jam) --}}
                <div
                    class="mt-3.5 bg-[#F1F6FC] p-1 rounded-xl border border-[#DCE9F8] relative grid grid-cols-3"
                    role="tablist"
                    aria-label="Pilih peran akun"
                >
                    <div
                        id="role-pill-slider"
                        class="absolute top-1 bottom-1 left-1 w-[calc(33.333%-2.67px)] bg-white rounded-lg border border-[#D8E7F8] shadow-sm transition-transform duration-300 ease-out pointer-events-none"
                        aria-hidden="true"
                    ></div>

                    <button
                        type="button"
                        role="tab"
                        id="tab-peminjam"
                        data-role-btn="peminjam"
                        aria-selected="{{ $activeRoleTab === 'peminjam' ? 'true' : 'false' }}"
                        class="relative z-10 min-h-[44px] text-xs font-bold transition-colors flex items-center justify-center gap-1.5 rounded-lg"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                        <span>Peminjam</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        id="tab-petugas"
                        data-role-btn="petugas"
                        aria-selected="{{ $activeRoleTab === 'petugas' ? 'true' : 'false' }}"
                        class="relative z-10 min-h-[44px] text-xs font-bold transition-colors flex items-center justify-center gap-1.5 rounded-lg"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="8" height="4" x="8" y="2" rx="1"/>
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                            <path d="m9 14 2 2 4-4"/>
                        </svg>
                        <span>Petugas</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        id="tab-admin"
                        data-role-btn="admin"
                        aria-selected="{{ $activeRoleTab === 'admin' ? 'true' : 'false' }}"
                        class="relative z-10 min-h-[44px] text-xs font-bold transition-colors flex items-center justify-center gap-1.5 rounded-lg"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                        </svg>
                        <span>Admin</span>
                    </button>
                </div>

                {{-- Banner Status / Validasi Error --}}
                @if ($hasError)
                    <div id="login-alert" class="mt-4 rounded-xl px-3.5 py-2.5 text-xs font-semibold flex items-start gap-2 border bg-[#FEF2F2] border-[#FECACA] text-[#991B1B]" role="alert">
                        <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" x2="12" y1="8" y2="12"/>
                            <line x1="12" x2="12.01" y1="16" y2="16"/>
                        </svg>
                        <span id="login-alert-text" class="leading-relaxed">{{ $errorMessage }}</span>
                    </div>
                @elseif ($statusMessage)
                    <div id="login-alert" class="mt-4 rounded-xl px-3.5 py-2.5 text-xs font-semibold flex items-start gap-2 border bg-[#F0FDF4] border-[#BBF7D0] text-[#166534]" role="status">
                        <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                        <span id="login-alert-text" class="leading-relaxed">{{ $statusMessage }}</span>
                    </div>
                @else
                    <div id="login-alert" class="hidden mt-4 rounded-xl px-3.5 py-2.5 text-xs font-semibold flex items-start gap-2 border">
                        <span id="login-alert-text" class="leading-relaxed"></span>
                    </div>
                @endif

                {{-- Form Masuk --}}
                <form id="login-form" method="POST" action="{{ route('login.post') }}" novalidate class="mt-3.5 space-y-2.5">
                    @csrf
                    <input type="hidden" id="role_tab" name="role_tab" value="{{ $activeRoleTab }}">

                    <div>
                        <label for="username" class="block text-xs font-bold text-[#142642] mb-1">
                            Username
                        </label>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            value="{{ old('username') }}"
                            autocomplete="username"
                            required
                            placeholder="Username peminjam (mis. peminjam)"
                            class="w-full min-h-[42px] rounded-xl bg-[#F1F6FC] hover:bg-[#EAF3FE] focus:bg-white border border-[#DCE9F8] focus:border-[#0F6CD8] px-3.5 text-sm font-medium text-[#142642] placeholder-[#5B708B] transition-colors"
                        >
                        <p id="username-error" class="hidden mt-1 text-xs font-medium text-[#DC2626]" role="alert"></p>
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold text-[#142642] mb-1">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                required
                                placeholder="Masukkan kata sandi"
                                class="w-full min-h-[42px] rounded-xl bg-[#F1F6FC] hover:bg-[#EAF3FE] focus:bg-white border border-[#DCE9F8] focus:border-[#0F6CD8] pl-3.5 pr-12 text-sm font-medium text-[#142642] placeholder-[#5B708B] transition-colors"
                            >
                            <button
                                type="button"
                                id="btn-toggle-password"
                                title="Tampilkan atau sembunyikan kata sandi"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                aria-pressed="false"
                                class="absolute right-1 top-1/2 -translate-y-1/2 min-w-[40px] min-h-[40px] rounded-lg text-[#475D7A] hover:text-[#142642] inline-flex items-center justify-center transition-colors"
                            >
                                <svg id="eye-icon-off" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                                    <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                                    <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                                    <path d="m2 2 20 20"/>
                                </svg>
                                <svg id="eye-icon-on" class="w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                        <p id="password-error" class="hidden mt-1 text-xs font-medium text-[#DC2626]" role="alert"></p>
                        <div class="mt-1.5 text-right">
                            <button
                                type="button"
                                id="btn-forgot-password"
                                class="text-xs font-semibold text-[#0B5CC0] hover:underline"
                            >
                                Lupa kata sandi?
                            </button>
                        </div>
                    </div>

                    <div class="pt-0.5">
                        <button
                            type="submit"
                            id="login-submit-btn"
                            class="lp-azure-btn w-full min-h-[44px] px-5 rounded-xl text-sm font-bold"
                        >
                            Masuk sebagai Peminjam
                        </button>
                    </div>
                </form>

                {{-- Isi Cepat Akun Demo (Khusus Lingkungan Local) --}}
                @env('local')
                    <div class="mt-3">
                        <div class="relative flex items-center justify-center">
                            <div class="absolute inset-x-0 top-1/2 -translate-y-1/2 border-t border-[#E6F0FB]" aria-hidden="true"></div>
                            <span class="relative bg-white px-3 text-[11px] font-semibold text-[#475D7A] whitespace-nowrap">
                                Atau isi cepat akun demo
                            </span>
                        </div>

                        <div class="mt-2 grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                data-demo-role="peminjam"
                                class="min-h-[40px] px-2 rounded-xl border border-[#DCE9F8] bg-[#F8FBFF] hover:bg-[#EAF3FE] hover:border-[#0F6CD8] text-xs font-bold text-[#142642] transition-colors"
                            >
                                Peminjam
                            </button>
                            <button
                                type="button"
                                data-demo-role="petugas"
                                class="min-h-[40px] px-2 rounded-xl border border-[#DCE9F8] bg-[#F8FBFF] hover:bg-[#EAF3FE] hover:border-[#0F6CD8] text-xs font-bold text-[#142642] transition-colors"
                            >
                                Petugas
                            </button>
                            <button
                                type="button"
                                data-demo-role="admin"
                                class="min-h-[40px] px-2 rounded-xl border border-[#DCE9F8] bg-[#F8FBFF] hover:bg-[#EAF3FE] hover:border-[#0F6CD8] text-xs font-bold text-[#142642] transition-colors"
                            >
                                Admin
                            </button>
                        </div>
                    </div>
                @endenv

                <p class="mt-3 text-center text-xs text-[#475D7A]">
                    Belum punya akun laboratorium?
                    <button
                        type="button"
                        id="btn-register-help"
                        class="font-bold text-[#0B5CC0] hover:underline"
                    >
                        Hubungi Admin
                    </button>
                </p>
            </div>
        </section>

        {{-- PANEL KUBAH LINGKARAN PUTAR SEARAH JARUM JAM (Kanan di Desktop, Atas di Mobile) --}}
        <section
            id="visual-showcase"
            class="lp-login-dome order-1 md:order-2 md:col-span-6 min-h-[280px] sm:min-h-[320px] md:min-h-[500px] text-white flex flex-col items-center justify-between px-6 md:pl-16 md:pr-7 pt-5 pb-11 md:py-6 select-none"
            aria-label="Visual Peran Akses AlatKita"
        >
            {{-- 3 Lapisan Latar Biru Sesuai Role (Crossfade Mulus) --}}
            <div id="bg-peminjam" class="absolute inset-0 transition-opacity duration-700 opacity-100 pointer-events-none" style="background: radial-gradient(circle at 38% 36%, #2993F5 0%, #0F6CD8 48%, #0A49A8 100%);"></div>
            <div id="bg-petugas" class="absolute inset-0 transition-opacity duration-700 opacity-0 pointer-events-none" style="background: radial-gradient(circle at 38% 36%, #21A1D4 0%, #0D6D9E 50%, #094870 100%);"></div>
            <div id="bg-admin" class="absolute inset-0 transition-opacity duration-700 opacity-0 pointer-events-none" style="background: radial-gradient(circle at 38% 36%, #2563B8 0%, #17386E 52%, #0F2142 100%);"></div>

            {{-- Ornamen Daun Origami Sudut Kanan Atas & Bawah (Selaras Referensi) --}}
            <svg class="absolute top-0 right-0 w-36 h-36 sm:w-44 sm:h-44 opacity-20 pointer-events-none" viewBox="0 0 180 180" fill="none" aria-hidden="true">
                <polygon points="180,0 74,0 132,58 180,44" fill="#FFFFFF"/>
                <polygon points="180,44 132,58 152,118 180,104" fill="#93C5FD"/>
                <polygon points="132,58 74,0 98,84" fill="#DBEAFE"/>
                <polygon points="152,118 132,58 108,118" fill="#FFFFFF" opacity="0.7"/>
            </svg>
            <svg class="absolute bottom-0 right-0 w-32 h-32 sm:w-40 sm:h-40 opacity-20 pointer-events-none" viewBox="0 0 160 160" fill="none" aria-hidden="true">
                <polygon points="160,160 66,160 112,102 160,118" fill="#FFFFFF"/>
                <polygon points="160,118 112,102 134,54 160,72" fill="#93C5FD"/>
                <polygon points="112,102 66,160 88,92" fill="#DBEAFE"/>
            </svg>

            {{-- Header Role di Atas Kubah (Tetap di dalam Area Biru pada Desktop & Mobile) --}}
            <div class="relative z-10 w-full flex items-center justify-between md:justify-end md:gap-4">
                <span id="dial-role-label" class="text-xs font-bold tracking-wide text-[#E0F2FE]">
                    01 · Akses Peminjam
                </span>

                <div class="flex items-center gap-1.5" role="group" aria-label="Pilih visual peran pada dial">
                    <button type="button" data-dial-dot="peminjam" aria-label="Putar ke Peminjam" class="h-2 w-6 rounded-full bg-white transition-all duration-300"></button>
                    <button type="button" data-dial-dot="petugas" aria-label="Putar ke Petugas" class="h-2 w-2 rounded-full bg-white/45 hover:bg-white/80 transition-all duration-300"></button>
                    <button type="button" data-dial-dot="admin" aria-label="Putar ke Admin" class="h-2 w-2 rounded-full bg-white/45 hover:bg-white/80 transition-all duration-300"></button>
                </div>
            </div>

            {{-- PANGGUNG DIAL PUTAR SEARAH JARUM JAM (3 Stasiun Role 120 Derajat) --}}
            <div class="relative z-10 my-2 w-[224px] h-[224px] sm:w-[256px] sm:h-[256px] md:w-[276px] md:h-[276px] lg:w-[292px] lg:h-[292px] flex items-center justify-center shrink-0">
                {{-- Cincin Jam 12 Skala & Jarum Penunjuk Putar Searah Jarum Jam --}}
                <svg class="absolute inset-0 w-full h-full pointer-events-none" viewBox="0 0 340 340" aria-hidden="true">
                    <circle cx="170" cy="170" r="154" fill="none" stroke="#FFFFFF" stroke-opacity="0.22" stroke-width="1.5" stroke-dasharray="6 6"/>
                    <circle cx="170" cy="170" r="118" fill="#FFFFFF" fill-opacity="0.1" stroke="#FFFFFF" stroke-opacity="0.26" stroke-width="1.2"/>
                    {{-- 12 Tick Jam Kalibrasi --}}
                    @for ($t = 0; $t < 12; $t++)
                        <line
                            x1="170"
                            y1="{{ $t % 4 === 0 ? 11 : 16 }}"
                            x2="170"
                            y2="24"
                            stroke="#FFFFFF"
                            stroke-opacity="{{ $t % 4 === 0 ? '0.88' : '0.32' }}"
                            stroke-width="{{ $t % 4 === 0 ? '2.6' : '1.4' }}"
                            stroke-linecap="round"
                            transform="rotate({{ $t * 30 }} 170 170)"
                        />
                    @endfor
                </svg>

                {{-- Jarum Jam Penunjuk Aktif (Selalu Berputar Searah Jarum Jam) --}}
                <div id="dial-clock-hand" class="lp-dial-hand absolute inset-0 pointer-events-none" aria-hidden="true">
                    <svg class="w-full h-full" viewBox="0 0 340 340">
                        <line x1="170" y1="170" x2="170" y2="28" stroke="#FFFFFF" stroke-opacity="0.45" stroke-width="2" stroke-linecap="round"/>
                        <polygon points="170,14 164,28 176,28" fill="#FFFFFF"/>
                    </svg>
                </div>

                {{-- Roda 3 Medali Orbit (Medali Role Aktif Selalu Berputar Searah Jarum Jam ke Posisi Puncak 12 Jam) --}}
                <div id="dial-orbit-wheel" class="lp-dial-rotator absolute inset-0 pointer-events-none" aria-hidden="true">
                    {{-- 0 deg (12 Jam): Peminjam - Labu Praktikum --}}
                    <div class="absolute left-1/2 -top-2 -translate-x-1/2">
                        <div class="lp-dial-counter w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-white text-[#0B5CC0] shadow-lg flex items-center justify-center border-2 border-[#DBEAFE]">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 3h6"/><path d="M10 3v6.5L5.2 18.2A2 2 0 0 0 7 21h10a2 2 0 0 0 1.8-2.8L14 9.5V3"/>
                            </svg>
                        </div>
                    </div>

                    {{-- 120 deg (4 Jam): Admin - Perisai Inventaris (maju searah jarum jam ke puncak saat +240 deg) --}}
                    <div class="absolute right-1.5 bottom-[20%]">
                        <div class="lp-dial-counter w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-[#DCFCE7] text-[#166534] shadow-lg flex items-center justify-center border-2 border-white">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                                <path d="m9 12 2 2 4-4"/>
                            </svg>
                        </div>
                    </div>

                    {{-- 240 deg (8 Jam): Petugas - Ceklis Verifikasi (maju searah jarum jam ke puncak saat +120 deg) --}}
                    <div class="absolute left-1.5 bottom-[20%]">
                        <div class="lp-dial-counter w-11 h-11 sm:w-12 sm:h-12 rounded-full bg-[#FEF3C7] text-[#92400E] shadow-lg flex items-center justify-center border-2 border-white">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="8" height="4" x="8" y="2" rx="1"/>
                                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                                <path d="m9 14 2 2 4-4"/>
                            </svg>
                        </div>
                    </div>
                </div>

                {{-- 3 Ilustrasi Origami Kustom di Tengah Lingkaran (Masuk & Keluar Mengikuti Busur Jarum Jam) --}}
                <div class="relative w-[156px] h-[156px] sm:w-[180px] sm:h-[180px] md:w-[196px] md:h-[196px] lg:w-[208px] lg:h-[208px]">
                    {{-- 1. Peminjam: Mikroskop + Labu Erlenmeyer + Katalog Origami --}}
                    <div id="illus-peminjam" class="lp-role-art {{ $activeRoleTab === 'peminjam' ? 'is-active' : '' }}">
                        <svg viewBox="0 0 240 240" class="w-full h-full drop-shadow-[0_14px_24px_rgba(6,38,94,0.34)]" fill="none" aria-hidden="true">
                            {{-- Bukit Kertas Dasar --}}
                            <polygon points="24,196 92,158 156,196" fill="#DBEAFE"/>
                            <polygon points="104,196 164,162 216,196" fill="#FFFFFF"/>
                            <polygon points="164,162 192,182 216,196 146,196" fill="#BFDBFE"/>
                            {{-- Mikroskop Binokuler Origami --}}
                            <g transform="translate(36, 36)">
                                <polygon points="56,12 82,22 52,102 26,92" fill="#FFFFFF"/>
                                <polygon points="82,22 94,30 64,108 52,102" fill="#BFDBFE"/>
                                <polygon points="62,8 98,20 92,30 56,18" fill="#EFF6FF"/>
                                <polygon points="64,78 100,98 96,148 70,156 68,124 80,108 56,94" fill="#FFFFFF"/>
                                <polygon points="100,98 96,148 80,152 84,106" fill="#93C5FD"/>
                                <polygon points="16,118 80,132 76,142 12,128" fill="#FFFFFF"/>
                                <polygon points="12,154 108,154 102,168 6,168" fill="#EFF6FF"/>
                                <circle cx="84" cy="116" r="11" fill="#FFFFFF" stroke="#0F6CD8" stroke-width="2.5"/>
                            </g>
                            {{-- Labu Erlenmeyer Origami --}}
                            <g transform="translate(132, 74)">
                                <polygon points="24,8 46,8 46,44 24,44" fill="#EFF6FF"/>
                                <polygon points="35,8 46,8 46,44 35,44" fill="#BFDBFE"/>
                                <polygon points="24,44 46,44 74,106 35,118 0,106" fill="#FFFFFF"/>
                                <polygon points="35,44 46,44 74,106 35,118" fill="#BFDBFE"/>
                                <polygon points="14,76 58,76 68,101 35,112 6,101" fill="#38BDF8"/>
                                <polygon points="20,4 50,4 48,10 22,10" fill="#FFFFFF"/>
                            </g>
                            {{-- Pesawat Kertas Kecil --}}
                            <polygon points="150,46 212,24 182,64" fill="#FFFFFF"/>
                            <polygon points="212,24 182,64 174,72 170,54" fill="#93C5FD"/>
                        </svg>
                    </div>

                    {{-- 2. Petugas: Clipboard Verifikasi + Osiloskop Kalibrasi + Stempel Setuju --}}
                    <div id="illus-petugas" class="lp-role-art {{ $activeRoleTab === 'petugas' ? 'is-active' : '' }}">
                        <svg viewBox="0 0 240 240" class="w-full h-full drop-shadow-[0_14px_24px_rgba(6,38,94,0.34)]" fill="none" aria-hidden="true">
                            <polygon points="24,196 104,160 172,196" fill="#BAE6FD"/>
                            <polygon points="108,196 168,166 216,196" fill="#FFFFFF"/>
                            {{-- Clipboard Verifikasi Origami --}}
                            <g transform="translate(40, 34)">
                                <rect x="10" y="18" width="106" height="142" rx="14" fill="#FFFFFF"/>
                                <polygon points="116,18 128,28 128,166 116,160" fill="#BAE6FD"/>
                                <rect x="38" y="6" width="50" height="22" rx="8" fill="#0F6CD8"/>
                                <circle cx="63" cy="17" r="4" fill="#FFFFFF"/>
                                {{-- Baris Ceklis --}}
                                <rect x="28" y="48" width="22" height="22" rx="6" fill="#DCFCE7"/>
                                <path d="M34 59l4 4 7-8" stroke="#15803D" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                                <rect x="58" y="53" width="44" height="5" rx="2.5" fill="#142642"/>
                                <rect x="58" y="62" width="30" height="4" rx="2" fill="#94A3B8"/>

                                <rect x="28" y="84" width="22" height="22" rx="6" fill="#DCFCE7"/>
                                <path d="M34 95l4 4 7-8" stroke="#15803D" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                                <rect x="58" y="89" width="40" height="5" rx="2.5" fill="#142642"/>
                                <rect x="58" y="98" width="24" height="4" rx="2" fill="#94A3B8"/>

                                <rect x="28" y="120" width="74" height="22" rx="7" fill="#E0F2FE"/>
                                <polyline points="36,131 48,131 54,124 62,138 70,126 78,131 94,131" stroke="#0B5CC0" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                            </g>
                            {{-- Lencana Persetujuan --}}
                            <g transform="translate(138, 96)">
                                <circle cx="34" cy="34" r="32" fill="#FFFFFF"/>
                                <circle cx="34" cy="34" r="24" fill="#FEF3C7"/>
                                <path d="M23 34l7.5 7.5L46 26" stroke="#B45309" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                            </g>
                        </svg>
                    </div>

                    {{-- 3. Admin: Rak Inventaris + Perisai Kontrol + Log Aktivitas --}}
                    <div id="illus-admin" class="lp-role-art {{ $activeRoleTab === 'admin' ? 'is-active' : '' }}">
                        <svg viewBox="0 0 240 240" class="w-full h-full drop-shadow-[0_14px_24px_rgba(6,38,94,0.34)]" fill="none" aria-hidden="true">
                            <polygon points="22,196 96,162 164,196" fill="#BFDBFE"/>
                            <polygon points="104,196 170,160 218,196" fill="#FFFFFF"/>
                            {{-- Panel Inventaris Origami --}}
                            <g transform="translate(32, 42)">
                                <rect x="8" y="20" width="136" height="106" rx="14" fill="#FFFFFF"/>
                                <polygon points="144,20 156,30 156,134 144,126" fill="#93C5FD"/>
                                <rect x="24" y="36" width="54" height="10" rx="5" fill="#142642"/>
                                <rect x="24" y="54" width="38" height="6" rx="3" fill="#94A3B8"/>
                                {{-- Grafik Batang Stok Nyata --}}
                                <rect x="26" y="88" width="16" height="24" rx="4" fill="#BFDBFE"/>
                                <rect x="50" y="74" width="16" height="38" rx="4" fill="#60A5FA"/>
                                <rect x="74" y="62" width="16" height="50" rx="4" fill="#0F6CD8"/>
                                <rect x="98" y="78" width="16" height="34" rx="4" fill="#38BDF8"/>
                                <rect x="122" y="54" width="12" height="58" rx="4" fill="#142642"/>
                            </g>
                            {{-- Perisai Hak Akses Admin --}}
                            <g transform="translate(132, 92)">
                                <path d="M36 4L68 16V42C68 62 54 76 36 84C18 76 4 62 4 42V16L36 4Z" fill="#FFFFFF"/>
                                <path d="M36 4L68 16V42C68 62 54 76 36 84V4Z" fill="#DBEAFE"/>
                                <path d="M36 14L58 22V41C58 55 48 66 36 72C24 66 14 55 14 41V22L36 14Z" fill="#0F6CD8"/>
                                <path d="M26 42l7 7 14-15" stroke="#FFFFFF" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </g>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Deskripsi Singkat Role Aktif di Bawah Kubah (Tetap di dalam Area Biru) --}}
            <div id="showcase-copy" class="lp-copy-fade relative z-10 text-center max-w-[260px] sm:max-w-[290px] md:ml-auto md:mr-4">
                <h2 id="showcase-title" class="text-lg sm:text-xl font-extrabold tracking-tight text-white">
                    Pinjam Alat Praktikum
                </h2>
                <p id="showcase-subtitle" class="mt-1 text-xs sm:text-[13px] text-[#E0F2FE] leading-relaxed">
                    Cek stok instrumen laboratorium, masukkan ke daftar pinjam, dan pantau persetujuan petugas.
                </p>
            </div>
        </section>
    </main>

    <script>
        (function () {
            const roleOrder = ['peminjam', 'petugas', 'admin'];
            const roleConfigs = {
                peminjam: {
                    index: 0,
                    codeLabel: '01 · Akses Peminjam',
                    title: 'Pinjam Alat Praktikum',
                    subtitle: 'Cek stok instrumen laboratorium, masukkan ke daftar pinjam, dan pantau persetujuan petugas.',
                    placeholder: 'Username peminjam (mis. peminjam)',
                    submitLabel: 'Masuk sebagai Peminjam',
                },
                petugas: {
                    index: 1,
                    codeLabel: '02 · Akses Petugas',
                    title: 'Verifikasi & Persetujuan Lab',
                    subtitle: 'Tinjau antrean pengajuan siswa, periksa kondisi fisik pengembalian, dan susun laporan.',
                    placeholder: 'Username petugas (mis. petugas)',
                    submitLabel: 'Masuk sebagai Petugas',
                },
                admin: {
                    index: 2,
                    codeLabel: '03 · Akses Admin',
                    title: 'Kendali Penuh Inventaris',
                    subtitle: 'Kelola data alat, kategori ruangan, akun pengguna, serta catatan aktivitas sistem.',
                    placeholder: 'Username admin (mis. admin)',
                    submitLabel: 'Masuk sebagai Admin',
                },
            };

            let currentRole = @json($activeRoleTab);
            if (!roleConfigs[currentRole]) currentRole = 'peminjam';

            // Cumulative positive angle guarantees clockwise-only rotation on every switch.
            let dialAngle = roleConfigs[currentRole].index * 120;
            let copyTimer = null;
            let lastHelpTrigger = null;

            function setDialRotation(angleDeg, immediate) {
                const hand = document.getElementById('dial-clock-hand');
                const wheel = document.getElementById('dial-orbit-wheel');
                const counters = document.querySelectorAll('.lp-dial-counter');

                const targets = [hand, wheel, ...counters].filter(Boolean);
                if (immediate) {
                    targets.forEach((el) => { el.style.transition = 'none'; });
                }

                if (hand) hand.style.transform = `rotate(${angleDeg}deg)`;
                if (wheel) wheel.style.transform = `rotate(${angleDeg}deg)`;
                counters.forEach((el) => { el.style.transform = `rotate(${-angleDeg}deg)`; });

                if (immediate) {
                    void document.body.offsetWidth;
                    targets.forEach((el) => { el.style.transition = ''; });
                }
            }

            function applyRole(targetRole, options) {
                const opts = options || {};
                const animate = opts.animate !== false;
                const force = Boolean(opts.force);

                if (!roleConfigs[targetRole]) return;
                if (!force && targetRole === currentRole) return;

                const prevRole = currentRole;
                const prevIndex = roleConfigs[prevRole].index;
                const nextIndex = roleConfigs[targetRole].index;

                // Always rotate clockwise (120 deg or 240 deg forward)
                const clockwiseSteps = (nextIndex - prevIndex + 3) % 3;
                if (!force && clockwiseSteps > 0) {
                    dialAngle += clockwiseSteps * 120;
                } else if (force) {
                    dialAngle = nextIndex * 120;
                }

                currentRole = targetRole;
                const cfg = roleConfigs[targetRole];

                const roleTabInput = document.getElementById('role_tab');
                if (roleTabInput) roleTabInput.value = targetRole;

                const slider = document.getElementById('role-pill-slider');
                if (slider) {
                    slider.style.transform = `translateX(${cfg.index * 100}%)`;
                }

                setDialRotation(dialAngle, !animate);

                roleOrder.forEach((role) => {
                    const tab = document.getElementById(`tab-${role}`);
                    const dot = document.querySelector(`[data-dial-dot="${role}"]`);
                    const bg = document.getElementById(`bg-${role}`);
                    const illus = document.getElementById(`illus-${role}`);
                    const isActive = role === targetRole;

                    if (tab) {
                        tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
                        tab.className = `relative z-10 min-h-[44px] text-xs transition-colors flex items-center justify-center gap-1.5 rounded-lg ${
                            isActive ? 'font-extrabold text-[#0B5CC0]' : 'font-semibold text-[#475D7A] hover:text-[#142642]'
                        }`;
                    }

                    if (dot) {
                        dot.className = isActive
                            ? 'h-2 w-6 rounded-full bg-white transition-all duration-300'
                            : 'h-2 w-2 rounded-full bg-white/45 hover:bg-white/80 transition-all duration-300';
                    }

                    if (bg) {
                        bg.classList.toggle('opacity-100', isActive);
                        bg.classList.toggle('opacity-0', !isActive);
                    }

                    if (illus) {
                        if (!animate) {
                            illus.classList.add('no-anim');
                            illus.classList.toggle('is-active', isActive);
                            illus.classList.remove('is-exiting');
                            void illus.offsetWidth;
                            illus.classList.remove('no-anim');
                        } else if (isActive) {
                            // Prepare incoming art at -76deg then sweep clockwise to 0deg
                            illus.classList.add('no-anim');
                            illus.classList.remove('is-active', 'is-exiting');
                            void illus.offsetWidth;
                            illus.classList.remove('no-anim');
                            illus.classList.add('is-active');
                        } else if (role === prevRole) {
                            illus.classList.remove('is-active');
                            illus.classList.add('is-exiting');
                        } else {
                            illus.classList.add('no-anim');
                            illus.classList.remove('is-active', 'is-exiting');
                            void illus.offsetWidth;
                            illus.classList.remove('no-anim');
                        }
                    }
                });

                const copyBox = document.getElementById('showcase-copy');
                const labelEl = document.getElementById('dial-role-label');
                const titleEl = document.getElementById('showcase-title');
                const subEl = document.getElementById('showcase-subtitle');

                const writeCopy = () => {
                    if (labelEl) labelEl.textContent = cfg.codeLabel;
                    if (titleEl) titleEl.textContent = cfg.title;
                    if (subEl) subEl.textContent = cfg.subtitle;
                };

                if (copyTimer) {
                    clearTimeout(copyTimer);
                    copyTimer = null;
                }

                if (!animate || !copyBox) {
                    writeCopy();
                    if (copyBox) copyBox.classList.remove('is-fading');
                } else {
                    copyBox.classList.add('is-fading');
                    copyTimer = setTimeout(() => {
                        writeCopy();
                        copyBox.classList.remove('is-fading');
                    }, 170);
                }

                const usernameInput = document.getElementById('username');
                const submitBtn = document.getElementById('login-submit-btn');
                if (usernameInput) usernameInput.placeholder = cfg.placeholder;
                if (submitBtn) submitBtn.textContent = cfg.submitLabel;
            }

            function openHelpModal(mode, trigger) {
                const modal = document.getElementById('help-modal');
                const iconKey = document.getElementById('help-modal-icon-key');
                const iconUser = document.getElementById('help-modal-icon-user');
                const title = document.getElementById('help-modal-title');
                const body = document.getElementById('help-modal-body');
                if (!modal) return;

                lastHelpTrigger = trigger || document.activeElement;

                if (mode === 'register') {
                    if (iconKey) iconKey.classList.add('hidden');
                    if (iconUser) iconUser.classList.remove('hidden');
                    if (title) title.textContent = 'Pendaftaran Akun Baru';
                    if (body) {
                        body.innerHTML = '<p>Pembuatan akun siswa maupun petugas dikelola terpusat oleh <strong class="text-[#142642]">Admin Laboratorium</strong> agar sesuai dengan data kelas aktif.</p>'
                            + '<div class="bg-[#F4F9FF] border border-[#DCE9F8] rounded-xl p-3.5 text-xs text-[#475D7A]">Kunjungi ruang <strong class="text-[#142642]">Laboratorium Sekolah</strong> untuk aktivasi akun peminjaman baru.</div>';
                    }
                } else {
                    if (iconUser) iconUser.classList.add('hidden');
                    if (iconKey) iconKey.classList.remove('hidden');
                    if (title) title.textContent = 'Lupa Kata Sandi?';
                    if (body) {
                        body.innerHTML = '<p>Pengaturan ulang kata sandi dilakukan langsung oleh <strong class="text-[#142642]">Admin Laboratorium</strong> untuk menjaga keamanan inventaris sekolah.</p>'
                            + '<div class="bg-[#F4F9FF] border border-[#DCE9F8] rounded-xl p-3.5 text-xs text-[#475D7A]">Silakan temui petugas laboran di ruang <strong class="text-[#142642]">Lab Utama</strong> dengan menyertakan NIS/NIP dan username Anda.</div>';
                    }
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                const closeBtn = document.getElementById('help-modal-close');
                if (closeBtn) closeBtn.focus();
            }

            function closeHelpModal() {
                const modal = document.getElementById('help-modal');
                if (!modal || modal.classList.contains('hidden')) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                if (lastHelpTrigger && typeof lastHelpTrigger.focus === 'function') {
                    lastHelpTrigger.focus();
                }
            }

            function showToast(message) {
                const container = document.getElementById('toast-container');
                if (!container) return;
                const toast = document.createElement('div');
                toast.className = 'pointer-events-auto bg-[#142642] text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-lg border border-white/15 flex items-center gap-2 transition-all duration-200 translate-y-2 opacity-0';

                const text = document.createElement('span');
                text.textContent = message;
                toast.appendChild(text);
                container.appendChild(toast);

                requestAnimationFrame(() => {
                    toast.classList.remove('translate-y-2', 'opacity-0');
                });

                setTimeout(() => {
                    toast.classList.add('translate-y-2', 'opacity-0');
                    setTimeout(() => toast.remove(), 220);
                }, 2600);
            }

            document.querySelectorAll('[data-role-btn]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    applyRole(btn.getAttribute('data-role-btn'), { animate: true });
                });
            });

            document.querySelectorAll('[data-dial-dot]').forEach((dot) => {
                dot.addEventListener('click', () => {
                    applyRole(dot.getAttribute('data-dial-dot'), { animate: true });
                });
            });

            const usernameInput = document.getElementById('username');
            const passwordInput = document.getElementById('password');
            const usernameError = document.getElementById('username-error');
            const passwordError = document.getElementById('password-error');
            const loginForm = document.getElementById('login-form');

            function setFieldError(inputEl, errorEl, message) {
                if (!inputEl || !errorEl) return;
                const hasError = Boolean(message);
                errorEl.textContent = message || '';
                errorEl.classList.toggle('hidden', !hasError);
                inputEl.setAttribute('aria-invalid', hasError ? 'true' : 'false');
                inputEl.classList.toggle('border-[#DC2626]', hasError);
                inputEl.classList.toggle('focus:border-[#DC2626]', hasError);
                inputEl.classList.toggle('border-[#DCE9F8]', !hasError);
                inputEl.classList.toggle('focus:border-[#0F6CD8]', !hasError);
            }

            if (loginForm) {
                loginForm.addEventListener('submit', (e) => {
                    const uVal = usernameInput ? usernameInput.value.trim() : '';
                    const pVal = passwordInput ? passwordInput.value : '';
                    let firstInvalid = null;

                    if (!uVal) {
                        setFieldError(usernameInput, usernameError, 'Username wajib diisi.');
                        firstInvalid = firstInvalid || usernameInput;
                    } else {
                        setFieldError(usernameInput, usernameError, '');
                    }

                    if (!pVal) {
                        setFieldError(passwordInput, passwordError, 'Kata sandi wajib diisi.');
                        firstInvalid = firstInvalid || passwordInput;
                    } else {
                        setFieldError(passwordInput, passwordError, '');
                    }

                    if (firstInvalid) {
                        e.preventDefault();
                        firstInvalid.focus();
                    }
                });
            }

            if (usernameInput) {
                usernameInput.addEventListener('input', () => {
                    if (usernameInput.value.trim()) {
                        setFieldError(usernameInput, usernameError, '');
                    }
                    const clean = usernameInput.value.trim().toLowerCase();
                    if (clean === 'admin' || clean === 'petugas' || clean === 'peminjam') {
                        applyRole(clean, { animate: true });
                    }
                });
            }

            if (passwordInput) {
                passwordInput.addEventListener('input', () => {
                    if (passwordInput.value) {
                        setFieldError(passwordInput, passwordError, '');
                    }
                });
            }

            const togglePassBtn = document.getElementById('btn-toggle-password');
            if (togglePassBtn) {
                togglePassBtn.addEventListener('click', () => {
                    const passwordInput = document.getElementById('password');
                    const eyeOff = document.getElementById('eye-icon-off');
                    const eyeOn = document.getElementById('eye-icon-on');
                    if (!passwordInput) return;
                    const reveal = passwordInput.type === 'password';
                    passwordInput.type = reveal ? 'text' : 'password';
                    togglePassBtn.setAttribute('aria-pressed', reveal ? 'true' : 'false');
                    if (eyeOff) eyeOff.classList.toggle('hidden', reveal);
                    if (eyeOn) eyeOn.classList.toggle('hidden', !reveal);
                });
            }

            @env('local')
                const demoCredentials = {
                    peminjam: { username: 'peminjam', password: 'password', label: 'PEMINJAM' },
                    petugas: { username: 'petugas', password: 'password', label: 'PETUGAS' },
                    admin: { username: 'admin', password: 'password', label: 'ADMIN' },
                };

                document.querySelectorAll('[data-demo-role]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const key = btn.getAttribute('data-demo-role');
                        const acc = demoCredentials[key];
                        if (!acc) return;
                        applyRole(key, { animate: true });
                        const u = document.getElementById('username');
                        const p = document.getElementById('password');
                        if (u) {
                            u.value = acc.username;
                            setFieldError(u, usernameError, '');
                        }
                        if (p) {
                            p.value = acc.password;
                            setFieldError(p, passwordError, '');
                        }
                        showToast(`Kredensial demo ${acc.label} (${acc.username}) diisikan`);
                    });
                });
            @endenv

            const forgotBtn = document.getElementById('btn-forgot-password');
            const regBtn = document.getElementById('btn-register-help');
            const helpClose = document.getElementById('help-modal-close');
            const helpOk = document.getElementById('help-modal-ok');
            const helpModal = document.getElementById('help-modal');

            if (forgotBtn) forgotBtn.addEventListener('click', () => openHelpModal('forgot', forgotBtn));
            if (regBtn) regBtn.addEventListener('click', () => openHelpModal('register', regBtn));
            if (helpClose) helpClose.addEventListener('click', closeHelpModal);
            if (helpOk) helpOk.addEventListener('click', closeHelpModal);
            if (helpModal) {
                helpModal.addEventListener('click', (event) => {
                    if (event.target === helpModal) closeHelpModal();
                });
            }

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeHelpModal();
            });

            applyRole(currentRole, { animate: false, force: true });
        })();
    </script>
</body>
</html>
