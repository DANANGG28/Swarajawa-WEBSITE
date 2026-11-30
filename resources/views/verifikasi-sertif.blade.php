<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keaslian Sertifikat - SINAU APP</title>
    @include('partials.favicon')
    @include('partials.meta-og')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Epilogue:wght@600;700;800&amp;family=Manrope:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <style>
        @layer base {
            html, body { margin: 0; padding: 0; }
            body { overscroll-behavior: none; }
            main > :first-child { margin-top: 0 !important; }
            main > :last-child { margin-bottom: 0 !important; }
            a[href], button:not(:disabled) { cursor: pointer; }
            button:disabled { cursor: not-allowed; }
        }
        ::-webkit-scrollbar { display: none; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fadeIn { animation: fadeIn 0.2s ease-out; }
        .sticker { border: 3px solid #1a1a26; box-shadow: 5px 5px 0 0 #1a1a26; }
        .sticker-sm { border: 2px solid #1a1a26; box-shadow: 3px 3px 0 0 #1a1a26; }
        .sticker-btn {
            border: 3px solid #1a1a26;
            box-shadow: 4px 4px 0 0 #1a1a26;
            transition: transform .12s ease, box-shadow .12s ease, background-color .15s ease;
        }
        .sticker-btn:hover { transform: translate(-1px, -1px); box-shadow: 6px 6px 0 0 #1a1a26; }
        .sticker-btn:active { transform: translate(4px, 4px); box-shadow: 0 0 0 0 #1a1a26; }
        .sticker-btn:focus-visible, a:focus-visible, button:focus-visible, input:focus-visible {
            outline: 3px solid #3c25b1;
            outline-offset: 3px;
        }
        .header-scrolled { box-shadow: 0 3px 0 0 #1a1a26; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; }
        }
    </style>
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary-tint": "#F0EEFA",
                        "tertiary-container": "#7d4f29",
                        "inverse-on-surface": "#f2efff",
                        "on-background": "#1a1a26",
                        "background": "#fcf8ff",
                        "inverse-surface": "#2f2f3c",
                        "secondary-fixed-dim": "#ffb2bf",
                        "primary-dark": "#2E2470",
                        "on-error": "#ffffff",
                        "border-subtle": "#E4E4EE",
                        "on-surface": "#1a1a26",
                        "surface-subtle": "#F5F5FA",
                        "inverse-primary": "#c6bfff",
                        "secondary-container": "#ff98ac",
                        "on-error-container": "#93000a",
                        "surface-container-low": "#f5f2ff",
                        "primary-fixed": "#e4dfff",
                        "secondary-tint": "#FDF2F4",
                        "border-card": "#E6E6F0",
                        "surface-tint": "#5948ce",
                        "on-surface-variant": "#474554",
                        "tertiary-fixed": "#ffdcc4",
                        "surface-dim": "#dbd8e9",
                        "tertiary-fixed-dim": "#f8ba8b",
                        "primary-pressed": "#3E3099",
                        "on-tertiary-fixed-variant": "#673d18",
                        "surface-container": "#efecfd",
                        "primary": "#3c25b1",
                        "error-container": "#ffdad6",
                        "tertiary-tint": "#FEF6F0",
                        "error": "#ba1a1a",
                        "on-tertiary": "#ffffff",
                        "tertiary": "#623814",
                        "primary-container": "#5443c9",
                        "surface-bright": "#fcf8ff",
                        "secondary-fixed": "#ffd9de",
                        "on-primary-fixed": "#160066",
                        "surface": "#fcf8ff",
                        "on-primary-fixed-variant": "#402cb5",
                        "on-secondary-container": "#792d40",
                        "on-tertiary-fixed": "#2f1500",
                        "surface-container-high": "#e9e6f7",
                        "secondary": "#964356",
                        "primary-fixed-dim": "#c6bfff",
                        "outline-variant": "#c8c4d6",
                        "surface-container-highest": "#e3e0f1",
                        "on-primary-container": "#d2cbff",
                        "surface-light": "#FFFFFF",
                        "on-tertiary-container": "#ffc59b",
                        "on-secondary-fixed": "#3f0016",
                        "on-primary": "#ffffff",
                        "on-secondary-fixed-variant": "#792c3f",
                        "surface-container-lowest": "#ffffff",
                        "on-secondary": "#ffffff",
                        "outline": "#787585",
                        "surface-variant": "#e3e0f1"
                    },
                    borderRadius: {
                        "DEFAULT": "1rem",
                        "lg": "2rem",
                        "xl": "3rem",
                        "full": "9999px"
                    },
                    spacing: {
                        "gutter": "1.5rem",
                        "margin": "2rem",
                        "space-xl": "2.5rem",
                        "space-lg": "1.5rem",
                        "space-xs": "0.25rem",
                        "space-md": "1rem",
                        "space-sm": "0.5rem"
                    },
                    fontFamily: {
                        "headline-md": ["Epilogue"],
                        "body-sm": ["Manrope"],
                        "body-md": ["Manrope"],
                        "label-lg": ["Manrope"],
                        "display-hero": ["Epilogue"],
                        "display-hero-mobile": ["Epilogue"],
                        "headline-sm": ["Epilogue"],
                        "label-md": ["Manrope"],
                        "label-sm": ["Manrope"],
                        "body-lg": ["Manrope"],
                        "headline-lg-mobile": ["Epilogue"],
                        "headline-lg": ["Epilogue"]
                    },
                    fontSize: {
                        "headline-md": ["24px", { lineHeight: "32px", fontWeight: "700" }],
                        "body-sm": ["14px", { lineHeight: "20px", fontWeight: "500" }],
                        "body-md": ["16px", { lineHeight: "24px", fontWeight: "400" }],
                        "label-lg": ["15px", { lineHeight: "20px", letterSpacing: "0.02em", fontWeight: "700" }],
                        "display-hero": ["52px", { lineHeight: "60px", letterSpacing: "-0.02em", fontWeight: "800" }],
                        "display-hero-mobile": ["36px", { lineHeight: "44px", letterSpacing: "-0.02em", fontWeight: "800" }],
                        "headline-sm": ["20px", { lineHeight: "28px", fontWeight: "600" }],
                        "label-md": ["13px", { lineHeight: "18px", letterSpacing: "0.04em", fontWeight: "600" }],
                        "label-sm": ["11px", { lineHeight: "16px", letterSpacing: "0.06em", fontWeight: "700" }],
                        "body-lg": ["18px", { lineHeight: "28px", fontWeight: "400" }],
                        "headline-lg-mobile": ["26px", { lineHeight: "32px", letterSpacing: "-0.01em", fontWeight: "700" }],
                        "headline-lg": ["34px", { lineHeight: "42px", letterSpacing: "-0.01em", fontWeight: "700" }]
                    }
                }
            }
        };
    </script>
</head>
<body class="bg-background font-body-md text-body-md text-on-background selection:bg-primary-tint selection:text-primary overflow-x-hidden min-h-screen flex flex-col">
    @include('partials.public-navbar')

    <main class="flex-1 w-full max-w-3xl mx-auto px-4 sm:px-margin pt-28 pb-14">
        <div class="mb-4">
            <a href="{{ url('/') }}"
               class="inline-flex items-center gap-2 min-h-[44px] py-2 font-label-md text-label-md text-on-surface-variant hover:text-primary transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Kembali ke Beranda</span>
            </a>
        </div>

        <section class="bg-surface-light rounded-[12px] p-6 sm:p-8 sticker">
            <h1 class="font-['Epilogue'] text-[26px] sm:text-[32px] leading-tight font-extrabold text-on-surface">
                Verifikasi Sertifikat SINAU APP
            </h1>
            <p class="font-body-sm sm:font-body-md text-on-surface-variant mt-2 leading-relaxed">
                Masukkan <strong>Nomor Sertifikat</strong> (contoh: <span class="font-mono text-primary">SINAU/2026/T01/00001</span>) atau <strong>Kode Verifikasi</strong> yang tertera di bagian bawah sertifikat untuk memastikan keasliannya.
            </p>

            <form method="GET" action="{{ route('sertifikat.cek') }}" class="mt-6 flex flex-col sm:flex-row gap-3">
                <label for="kode-sertifikat" class="sr-only">Nomor Sertifikat atau Kode Verifikasi</label>
                <input id="kode-sertifikat"
                       name="kode"
                       type="text"
                       value="{{ $query }}"
                       required
                       placeholder="Contoh: SINAU/2026/T01/00001 atau kode UUID"
                       class="flex-1 min-h-[48px] px-4 py-3 rounded-[8px] bg-surface-subtle border-2 border-on-surface font-body-md text-on-surface font-semibold placeholder:text-slate-500">
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-[8px] bg-primary-container text-on-primary font-label-lg text-label-lg font-bold sticker-btn hover:bg-primary shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <span>Periksa Keaslian</span>
                </button>
            </form>
        </section>

        @if($searched)
            @if($sertifikat)
                <section aria-label="Hasil Verifikasi Sertifikat Valid" class="mt-6 bg-surface-light rounded-[12px] p-6 sm:p-8 sticker">
                    <!-- Header Status Sertifikat -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-5 border-b-2 border-border-subtle">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-[8px] bg-[#1F7A4C] text-white flex items-center justify-center shrink-0 sticker-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#1B6B42]">Sertifikat Asli &amp; Terdaftar</div>
                                <h2 class="font-['Epilogue'] text-lg sm:text-xl font-extrabold text-on-surface leading-tight mt-0.5 break-all">
                                    {{ $sertifikat->nomor_sertifikat }}
                                </h2>
                            </div>
                        </div>
                        <div class="text-xs font-bold text-on-surface-variant sm:text-right shrink-0">
                            Penerbit Resmi: <span class="text-primary font-extrabold">SINAU APP</span>
                        </div>
                    </div>

                    <!-- Blok Pemilik Sertifikat -->
                    <div class="mt-5 p-4 sm:p-5 rounded-[8px] bg-primary-tint border-2 border-on-surface/15">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-primary">Pemilik Sertifikat</div>
                        <div class="font-['Epilogue'] text-2xl sm:text-[26px] font-extrabold text-on-surface leading-snug mt-1">
                            {{ $sertifikat->nama_siswa_snapshot }}
                        </div>
                        <div class="text-sm font-semibold text-on-surface-variant mt-1">
                            NIS: {{ $sertifikat->nis_snapshot ?: '-' }} &nbsp;|&nbsp; Kelas: {{ $sertifikat->kelas_snapshot ?: '-' }}
                        </div>
                    </div>

                    <!-- Ledger Detail Sertifikat -->
                    <div class="mt-4 rounded-[8px] border-2 border-on-surface/15 bg-surface-subtle divide-y divide-border-subtle overflow-hidden">
                        <div class="p-4 sm:px-5">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Topik Diselesaikan</div>
                            <div class="font-['Epilogue'] text-base sm:text-lg font-extrabold text-primary mt-1">
                                Bagian {{ $sertifikat->urutan_topik_snapshot }}: {{ $sertifikat->nama_topik_snapshot }}
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-border-subtle">
                            <div class="p-4 sm:px-5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Unit Materi</div>
                                <div class="text-base font-extrabold text-on-surface mt-1">{{ $sertifikat->total_unit_snapshot }} Unit</div>
                            </div>
                            <div class="p-4 sm:px-5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Kuis Lulus</div>
                                <div class="text-base font-extrabold text-on-surface mt-1">{{ $sertifikat->total_soal_snapshot }} Soal</div>
                            </div>
                            <div class="p-4 sm:px-5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Rata-rata Skor</div>
                                <div class="text-base font-extrabold text-primary mt-1">{{ $sertifikat->rata_skor_snapshot }}/100</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 divide-y sm:divide-y-0 sm:divide-x divide-border-subtle">
                            <div class="p-4 sm:px-5 sm:col-span-5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Tanggal Diterbitkan</div>
                                <div class="text-sm sm:text-base font-extrabold text-on-surface mt-1">
                                    {{ $sertifikat->diterbitkan_pada?->copy()->locale('id')->translatedFormat('d F Y') }}
                                </div>
                            </div>
                            <div class="p-4 sm:px-5 sm:col-span-7">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">Kode Verifikasi</div>
                                <div class="font-mono text-xs sm:text-[13px] font-semibold text-on-surface mt-1.5 break-all">
                                    {{ $sertifikat->kode_verifikasi }}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            @else
                <section aria-label="Hasil Verifikasi Tidak Ditemukan" class="mt-6 bg-surface-light rounded-[12px] p-6 sm:p-8 sticker text-center">
                    <div class="w-11 h-11 rounded-[8px] bg-error-container text-error flex items-center justify-center mx-auto sticker-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="15" y1="9" x2="9" y2="15"></line>
                            <line x1="9" y1="9" x2="15" y2="15"></line>
                        </svg>
                    </div>
                    <h2 class="font-['Epilogue'] text-xl font-extrabold text-on-surface mt-4">Sertifikat Tidak Ditemukan</h2>
                    <p class="font-body-sm text-body-sm font-semibold text-on-surface-variant mt-2">
                        Nomor atau kode <span class="font-mono text-on-surface font-bold">{{ $query }}</span> tidak terdaftar di database SINAU APP. Periksa kembali penulisan huruf, angka, dan tanda garis miring.
                    </p>
                </section>
            @endif
        @endif
    </main>

    <footer class="w-full py-6 text-center font-body-sm text-body-sm text-on-surface-variant">
        &copy; 2026 SINAU APP. Platform Pembelajaran Bahasa Jawa.
    </footer>
</body>
</html>