<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SINAU APP - Belajar Bahasa Jawa dengan Menyenangkan</title>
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
        .sticker-btn:focus-visible, a:focus-visible, button:focus-visible, select:focus-visible {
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
<body class="bg-background font-body-md text-body-md text-on-background selection:bg-primary-tint selection:text-primary overflow-x-hidden">
    <div id="scroll-progress" class="fixed top-0 left-0 h-1 w-0 bg-primary z-[60]"></div>

    @include('partials.public-navbar')

    <main class="w-full pt-20 bg-background overflow-x-hidden">
        <div class="flex flex-col w-full">
            <!-- Top Comic Sunburst Decorator -->
            <div class="relative w-full overflow-hidden">
                <svg class="absolute -top-32 left-1/2 -translate-x-1/2 w-[850px] h-[380px] pointer-events-none -z-10" id="hero-burst" viewBox="0 0 800 400" aria-hidden="true">
                    <g>
                        <polygon points="400,200 391,-360 409,-360" fill="#F0EEFA" transform="rotate(0 400 200)"></polygon>
                        <polygon points="400,200 391,-360 409,-360" fill="#FDF2F4" transform="rotate(30 400 200)"></polygon>
                        <polygon points="400,200 391,-360 409,-360" fill="#FEF6F0" transform="rotate(60 400 200)"></polygon>
                        <polygon points="400,200 391,-360 409,-360" fill="#F0EEFA" transform="rotate(90 400 200)"></polygon>
                        <polygon points="400,200 391,-360 409,-360" fill="#FDF2F4" transform="rotate(120 400 200)"></polygon>
                        <polygon points="400,200 391,-360 409,-360" fill="#FEF6F0" transform="rotate(150 400 200)"></polygon>
                        <polygon points="400,200 391,-360 409,-360" fill="#F0EEFA" transform="rotate(180 400 200)"></polygon>
                        <polygon points="400,200 391,-360 409,-360" fill="#FDF2F4" transform="rotate(210 400 200)"></polygon>
                        <polygon points="400,200 391,-360 409,-360" fill="#FEF6F0" transform="rotate(240 400 200)"></polygon>
                        <polygon points="400,200 391,-360 409,-360" fill="#F0EEFA" transform="rotate(270 400 200)"></polygon>
                        <polygon points="400,200 391,-360 409,-360" fill="#FDF2F4" transform="rotate(300 400 200)"></polygon>
                        <polygon points="400,200 391,-360 409,-360" fill="#FEF6F0" transform="rotate(330 400 200)"></polygon>
                    </g>
                </svg>

                <!-- HERO SECTION -->
                <section class="max-w-[1200px] mx-auto px-4 sm:px-margin pt-10 pb-16 lg:pt-14 lg:pb-24 w-full">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-center">
                        <!-- Text Column (7 Cols) -->
                        <div class="lg:col-span-7 flex flex-col items-start gap-space-md">
                            <h1 class="font-display-hero text-display-hero-mobile md:text-display-hero text-on-surface tracking-tight" id="hero-title">
                                Lestarikan <span class="text-primary underline decoration-secondary-container decoration-wavy decoration-2">Bahasa Jawa</span> dengan Menyenangkan.
                            </h1>
                            <p class="font-body-lg text-body-lg text-on-surface-variant max-w-xl" id="hero-body">
                                Kuasai tingkatan bahasa mulai dari <strong class="text-on-surface">Ngoko</strong>, <strong class="text-on-surface">Krama Alus</strong>, sampai menulis <strong class="text-on-surface">Aksara Jawa</strong> dengan mudah hanya 10 menit setiap hari. Kurikulum interaktif yang disesuaikan untuk siswa SMP, SMA, dan generasi muda.
                            </p>
                            <!-- Dual CTA Buttons -->
                            <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3.5 pt-2 w-full sm:w-auto" id="hero-cta">
                                <a class="inline-flex items-center justify-center gap-2 px-space-xl py-3.5 rounded bg-primary-container text-on-primary font-label-lg text-label-lg sticker-btn hover:bg-primary" href="{{ route('masuk') }}">
                                    <span>Mulai Belajar Gratis</span>
                                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M5 13h11.86l-5.43 5.43 1.42 1.42L21.14 12l-8.29-8.29-1.42 1.42L16.86 11H5v2z"></path>
                                    </svg>
                                </a>
                                <a class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded bg-surface-light text-on-surface font-label-lg text-label-lg sticker-btn hover:bg-primary-tint" href="{{ route('sertifikat.cek') }}">
                                    <svg class="w-5 h-5 text-primary shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                        <path d="m9 12 2 2 4-4"></path>
                                    </svg>
                                    <span>Verifikasi Sertifikat</span>
                                </a>
                            </div>
                        </div>

                        <!-- Interactive Preview Card (5 Cols) -->
                        <div class="lg:col-span-5 w-full" id="simulasi">
                            <div class="bg-surface-light rounded-2xl p-space-lg sticker rotate-[-1deg] flex flex-col gap-space-md relative" id="sim-card">
                                <!-- Speaker Audio Prompt Simulation -->
                                <div class="flex items-center gap-space-md p-space-md rounded-lg bg-surface-container-low">
                                    <button type="button" class="w-12 h-12 rounded-full bg-primary-container text-on-primary flex items-center justify-center flex-shrink-0 sticker-btn hover:bg-primary" id="audio-sim-btn" aria-label="Dengarkan kalimat contoh" onclick="speakText('Bapak lagi mangan sega')">
                                        <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z"></path>
                                        </svg>
                                    </button>
                                    <div class="flex flex-col">
                                        <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Ubah kalimat Ngoko ini:</span>
                                        <span class="font-headline-sm text-headline-sm text-on-surface font-bold">"Bapak lagi mangan sega"</span>
                                        <span class="font-body-sm text-body-sm text-outline">Arti: "Ayah sedang makan nasi"</span>
                                    </div>
                                </div>
                                <!-- Target Answer Slot Area -->
                                <div class="flex flex-col gap-2">
                                    <span class="font-label-sm text-label-sm text-on-surface-variant">Susun kata Krama Inggil:</span>
                                    <div class="min-h-[58px] p-2.5 rounded-lg bg-surface-subtle flex flex-wrap gap-2 items-center" id="target-slots">
                                        <span class="font-body-sm text-body-sm text-outline italic px-2" id="slot-placeholder">Pilih kata di bawah ini...</span>
                                    </div>
                                </div>
                                <!-- Word Bank Tiles -->
                                <div class="flex flex-wrap gap-2 pt-1" id="word-bank">
                                    <button type="button" class="tile-btn px-4 py-2 rounded-md bg-white text-on-surface font-label-md text-label-md sticker-sm hover:bg-primary-tint transition-all" onclick="pickTile(this, 'Bapak')">Bapak</button>
                                    <button type="button" class="tile-btn px-4 py-2 rounded-md bg-white text-on-surface font-label-md text-label-md sticker-sm hover:bg-primary-tint transition-all" onclick="pickTile(this, 'nembe')">nembe</button>
                                    <button type="button" class="tile-btn px-4 py-2 rounded-md bg-white text-on-surface font-label-md text-label-md sticker-sm hover:bg-primary-tint transition-all" onclick="pickTile(this, 'dhahar')">dhahar</button>
                                    <button type="button" class="tile-btn px-4 py-2 rounded-md bg-white text-on-surface font-label-md text-label-md sticker-sm hover:bg-primary-tint transition-all" onclick="pickTile(this, 'sekul')">sekul</button>
                                    <button type="button" class="tile-btn px-4 py-2 rounded-md bg-white text-on-surface font-label-md text-label-md sticker-sm hover:bg-primary-tint transition-all" onclick="pickTile(this, 'nedha')">nedha</button>
                                    <button type="button" class="tile-btn px-4 py-2 rounded-md bg-white text-on-surface font-label-md text-label-md sticker-sm hover:bg-primary-tint transition-all" onclick="pickTile(this, 'turu')">turu</button>
                                </div>
                                <!-- Feedback Bar & Action -->
                                <div class="hidden p-3 rounded-lg font-label-md text-label-md flex items-center justify-between" id="feedback-box">
                                    <span id="feedback-text"></span>
                                    <button type="button" class="text-xs underline font-bold" onclick="resetSim()">Coba Lagi</button>
                                </div>
                                <button type="button" class="w-full py-3 rounded bg-primary-container text-on-primary font-label-lg text-label-lg sticker-btn hover:bg-primary" id="btn-periksa" onclick="checkAnswer()">
                                    Periksa Jawaban
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- FITUR UTAMA PEMBELAJARAN (Bento Grid) -->
            <section class="max-w-[1200px] mx-auto px-4 sm:px-margin py-20 w-full" id="fitur">
                <div class="text-center max-w-2xl mx-auto mb-14 reveal-up">
                    <h2 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">
                        Belajar Bahasa Jawa Tanpa Rasa Bosan
                    </h2>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-2">
                        Disusun oleh guru bahasa dan ahli gamifikasi untuk menumbuhkan kecintaan terhadap bahasa ibu dengan mudah, menyenangkan, dan sesuai kurikulum.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-space-lg">
                    <!-- Feature 1: Tingkatan Bahasa Leveling (7 Cols) -->
                    <div class="comic-panel md:col-span-7 bg-surface-light rounded-2xl p-space-lg sticker md:rotate-[-0.6deg] flex flex-col justify-between" id="tingkatan">
                        <div class="flex flex-col gap-space-sm">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-primary-tint text-primary font-label-sm text-label-sm w-fit sticker-sm">
                                <svg class="w-4 h-4 fill-primary" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M12 2L4.5 20.29l.71.71L12 18l6.79 3 .71-.71z"></path>
                                </svg>
                                <span>Gradasi Tingkatan Bahasa</span>
                            </div>
                            <h3 class="font-headline-md text-headline-md text-on-surface">Pahami Tingkatan Bahasa dengan Jelas</h3>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">
                                Tidak perlu bingung membedakan kata untuk teman sebaya, guru, atau orang tua. Pelajari alur Ngoko Lugu, Ngoko Alus, Krama Madya, hingga Krama Inggil.
                            </p>
                            <div class="mt-4 p-space-md rounded-xl bg-surface-subtle flex flex-col gap-3">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <div class="p-3 rounded-lg bg-white shadow-sm flex flex-col gap-1">
                                        <span class="font-label-sm text-label-sm text-secondary font-bold">1. Ngoko Lugu</span>
                                        <span class="font-headline-sm text-headline-sm text-on-surface">"Kowe arep mangan opo?"</span>
                                        <span class="font-body-sm text-body-sm text-on-surface-variant">Untuk teman akrab atau anak yang lebih muda.</span>
                                    </div>
                                    <div class="p-3 rounded-lg bg-white shadow-sm flex flex-col gap-1">
                                        <span class="font-label-sm text-label-sm text-tertiary font-bold">2. Krama Madya</span>
                                        <span class="font-headline-sm text-headline-sm text-on-surface">"Sampeyan ajeng nedha napa?"</span>
                                        <span class="font-body-sm text-body-sm text-on-surface-variant">Untuk orang yang belum begitu akrab.</span>
                                    </div>
                                    <div class="p-3 rounded-lg bg-primary-container text-on-primary shadow-sm flex flex-col gap-1">
                                        <span class="font-label-sm text-label-sm text-primary-fixed-dim font-bold">3. Krama Inggil</span>
                                        <span class="font-headline-sm text-headline-sm text-on-primary">"Panjenengan badhe dhahar punapa?"</span>
                                        <span class="font-body-sm text-body-sm text-surface-container-highest">Untuk bapak/ibu guru dan orang tua.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Feature 2: Aksara Jawa Studio (5 Cols) -->
                    <div class="comic-panel md:col-span-5 bg-surface-light rounded-2xl p-space-lg sticker md:rotate-[0.6deg] flex flex-col justify-between">
                        <div class="flex flex-col gap-space-sm">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-secondary-tint text-secondary font-label-sm text-label-sm w-fit sticker-sm">
                                <svg class="w-4 h-4 fill-secondary" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"></path>
                                </svg>
                                <span>Studio Aksara Jawa</span>
                            </div>
                            <h3 class="font-headline-md text-headline-md text-on-surface">Menulis Carakan &amp; Pasangan</h3>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">
                                Latihan menulis aksara Jawa langkah demi langkah dengan panduan garis dan animasi goresan jari.
                            </p>
                            <div class="mt-4 p-4 rounded-xl bg-surface-container-lowest flex flex-col items-center justify-center text-center relative overflow-hidden">
                                <div class="text-7xl font-bold text-primary select-none py-2 tracking-widest font-serif">ꦏ</div>
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-primary-tint text-primary font-label-sm text-label-sm font-bold mt-1 sticker-sm">
                                    <span>Aksara "Ka" • 3 Tarikan Garis</span>
                                </div>
                                <p class="font-body-sm text-body-sm text-outline mt-2">
                                    Contoh kata: ꦏꦕ (Kaca) • ꦏꦭꦶ (Kali)
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Feature 3: AI Wicara (6 Cols) -->
                    <div class="comic-panel md:col-span-6 bg-surface-light rounded-2xl p-space-lg sticker md:rotate-[-0.6deg] flex flex-col justify-between" id="wicara">
                        <div class="flex flex-col gap-space-sm">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-tertiary-tint text-tertiary font-label-sm text-label-sm w-fit sticker-sm">
                                <svg class="w-4 h-4 fill-tertiary" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M12 14c1.66 0 3-1.34 3-3V5c0-1.66-1.34-3-3-3S9 3.34 9 5v6c0 1.66 1.34 3 3 3z"></path>
                                    <path d="M17 11c0 2.76-2.24 5-5 5s-5-2.24-5-5H5c0 3.53 2.61 6.43 6 6.92V21h2v-3.08c3.39-.49 6-3.39 6-6.92h-2z"></path>
                                </svg>
                                <span>Teknologi AI Pengenalan Bicara</span>
                            </div>
                            <h3 class="font-headline-md text-headline-md text-on-surface">Latihan Bicara dengan Suara Asli Dialek Jawa</h3>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">
                                Ucapkan kalimat melalui mikrofon Anda, dan sistem akan mengevaluasi pelafalan swara jejeg dan swara miring (seperti perbedaan 'a' pada "bapa" dan "lara").
                            </p>
                            <div class="mt-4 p-4 rounded-xl bg-surface-subtle flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 15c1.66 0 2.99-1.34 2.99-3L15 6c0-1.66-1.34-3-3-3S9 4.34 9 6v6c0 1.66 1.34 3 3 3zm5.3-3c0 3-2.54 5.1-5.3 5.1S6.7 15 6.7 12H5c0 3.42 2.72 6.23 6 6.72V22h2v-3.28c3.28-.49 6-3.3 6-6.72h-1.7z"></path>
                                        </svg>
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-label-sm text-label-sm text-on-surface font-bold">Pelafalan Swara Jejeg vs Miring</span>
                                        <span class="font-body-sm text-body-sm text-on-surface-variant">Contoh evaluasi: swara jejeg &amp; miring</span>
                                    </div>
                                </div>
                                <svg class="h-6 w-24 text-secondary shrink-0" fill="currentColor" viewBox="0 0 100 24" aria-hidden="true">
                                    <rect height="8" rx="2" width="4" x="0" y="8"></rect>
                                    <rect height="16" rx="2" width="4" x="8" y="4"></rect>
                                    <rect height="20" rx="2" width="4" x="16" y="2"></rect>
                                    <rect height="12" rx="2" width="4" x="24" y="6"></rect>
                                    <rect height="22" rx="2" width="4" x="32" y="1"></rect>
                                    <rect height="14" rx="2" width="4" x="40" y="5"></rect>
                                    <rect height="6" rx="2" width="4" x="48" y="9"></rect>
                                    <rect height="18" rx="2" width="4" x="56" y="3"></rect>
                                    <rect height="10" rx="2" width="4" x="64" y="7"></rect>
                                    <rect height="24" rx="2" width="4" x="72" y="0"></rect>
                                    <rect height="12" rx="2" width="4" x="80" y="6"></rect>
                                    <rect height="6" rx="2" width="4" x="88" y="9"></rect>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Feature 4: Interactive Match Quiz (6 Cols) -->
                    <div class="comic-panel md:col-span-6 bg-surface-light rounded-2xl p-space-lg sticker md:rotate-[0.6deg] flex flex-col justify-between">
                        <div class="flex flex-col gap-space-sm">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-primary-tint text-primary font-label-sm text-label-sm w-fit sticker-sm">
                                <svg class="w-4 h-4 fill-primary" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 14l-5-5 1.41-1.41L12 14.17l7.59-7.59L21 8l-9 9z"></path>
                                </svg>
                                <span>Kuis Pasangan Kosakata</span>
                            </div>
                            <h3 class="font-headline-md text-headline-md text-on-surface">Papan Cocok Kata (Kartu Pasangan)</h3>
                            <p class="font-body-sm text-body-sm text-on-surface-variant">
                                Uji daya ingat terhadap sinonim dan kata lawan menggunakan permainan seru dengan waktu hitung mundur 60 detik.
                            </p>
                            <div class="mt-4 grid grid-cols-2 gap-2">
                                <div class="p-2.5 rounded-lg bg-primary text-on-primary text-center font-label-md text-label-md font-bold shadow-[0_2px_0_0_#2E2470]">Slamet (Ngoko)</div>
                                <div class="p-2.5 rounded-lg bg-primary text-on-primary text-center font-label-md text-label-md font-bold shadow-[0_2px_0_0_#2E2470]">Wilujeng (Krama)</div>
                                <div class="p-2.5 rounded-lg bg-surface-subtle text-on-surface text-center font-label-md text-label-md shadow-sm">Mlaku (Ngoko)</div>
                                <div class="p-2.5 rounded-lg bg-surface-subtle text-on-surface text-center font-label-md text-label-md shadow-sm">Mlampah (Krama)</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- INTERACTIVE AKSARA JAWA EXPLORER -->
            <section class="w-full bg-surface-container py-20" id="aksara-explorer">
                <div class="max-w-[1200px] mx-auto px-4 sm:px-margin">
                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-12">
                        <div class="flex flex-col gap-2 max-w-xl reveal-up">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-secondary-tint text-secondary font-label-sm text-label-sm font-bold w-fit uppercase sticker-sm">
                                Eksplorasi Aksara Carakan
                            </div>
                            <h2 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">
                                Mengenal 20 Aksara Carakan Dasar
                            </h2>
                            <p class="font-body-md text-body-md text-on-surface-variant">
                                Klik salah satu kotak aksara di bawah ini untuk melihat cara baca, sandhangan swara, dan contoh katanya.
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-label-sm text-label-sm text-on-surface-variant font-semibold">Tampilkan:</span>
                            <span class="px-3 py-1.5 rounded-md bg-surface-light text-primary font-label-md text-label-md font-bold sticker-sm">Carakan Dasar</span>
                            <span class="px-3 py-1.5 rounded-md bg-surface-container-high text-outline font-label-md text-label-md">Pasangan</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 md:grid-cols-10 gap-3">
                        <button type="button" class="aksara-tile p-4 rounded-md bg-surface-light hover:bg-primary-tint text-center sticker-sm hover:-translate-y-1 transition-all flex flex-col items-center justify-center gap-1 group" onclick="inspectAksara('ꦲ', 'Ha / A', 'Hana / Ono (Ada)', 'Menggambarkan keberadaan hidup dan asal serta tujuan kehidupan.')">
                            <span class="text-4xl font-serif text-primary group-hover:scale-110 transition-transform">ꦲ</span>
                            <span class="font-label-md text-label-md text-on-surface font-bold">Ha</span>
                        </button>
                        <button type="button" class="aksara-tile p-4 rounded-md bg-surface-light hover:bg-primary-tint text-center sticker-sm hover:-translate-y-1 transition-all flex flex-col items-center justify-center gap-1 group" onclick="inspectAksara('ꦤ', 'Na', 'Nata (Mengatur)', 'Artinya harus menaati perintah dan aturan kehidupan.')">
                            <span class="text-4xl font-serif text-primary group-hover:scale-110 transition-transform">ꦤ</span>
                            <span class="font-label-md text-label-md text-on-surface font-bold">Na</span>
                        </button>
                        <button type="button" class="aksara-tile p-4 rounded-md bg-surface-light hover:bg-primary-tint text-center sticker-sm hover:-translate-y-1 transition-all flex flex-col items-center justify-center gap-1 group" onclick="inspectAksara('ꦕ', 'Ca', 'Catur (Bicara)', 'Cipta, rasa, dan karsa di dalam diri manusia.')">
                            <span class="text-4xl font-serif text-primary group-hover:scale-110 transition-transform">ꦕ</span>
                            <span class="font-label-md text-label-md text-on-surface font-bold">Ca</span>
                        </button>
                        <button type="button" class="aksara-tile p-4 rounded-md bg-surface-light hover:bg-primary-tint text-center sticker-sm hover:-translate-y-1 transition-all flex flex-col items-center justify-center gap-1 group" onclick="inspectAksara('ꦫ', 'Ra', 'Rasa (Perasaan)', 'Rasa sejati yang menuntun menuju kebaikan.')">
                            <span class="text-4xl font-serif text-primary group-hover:scale-110 transition-transform">ꦫ</span>
                            <span class="font-label-md text-label-md text-on-surface font-bold">Ra</span>
                        </button>
                        <button type="button" class="aksara-tile p-4 rounded-md bg-surface-light hover:bg-primary-tint text-center sticker-sm hover:-translate-y-1 transition-all flex flex-col items-center justify-center gap-1 group" onclick="inspectAksara('ꦏ', 'Ka', 'Karya (Bekerja)', 'Karsa dan karya nyata di dunia.')">
                            <span class="text-4xl font-serif text-primary group-hover:scale-110 transition-transform">ꦏ</span>
                            <span class="font-label-md text-label-md text-on-surface font-bold">Ka</span>
                        </button>
                        <button type="button" class="aksara-tile p-4 rounded-md bg-surface-light hover:bg-primary-tint text-center sticker-sm hover:-translate-y-1 transition-all flex flex-col items-center justify-center gap-1 group" onclick="inspectAksara('ꦢ', 'Da', 'Dadar (Ujian)', 'Dada membusung dan tabah menghadapi cobaan.')">
                            <span class="text-4xl font-serif text-primary group-hover:scale-110 transition-transform">ꦢ</span>
                            <span class="font-label-md text-label-md text-on-surface font-bold">Da</span>
                        </button>
                        <button type="button" class="aksara-tile p-4 rounded-md bg-surface-light hover:bg-primary-tint text-center sticker-sm hover:-translate-y-1 transition-all flex flex-col items-center justify-center gap-1 group" onclick="inspectAksara('ꦠ', 'Ta', 'Tatag (Kuat)', 'Teguh dalam pendirian dan budi luhur.')">
                            <span class="text-4xl font-serif text-primary group-hover:scale-110 transition-transform">ꦠ</span>
                            <span class="font-label-md text-label-md text-on-surface font-bold">Ta</span>
                        </button>
                        <button type="button" class="aksara-tile p-4 rounded-md bg-surface-light hover:bg-primary-tint text-center sticker-sm hover:-translate-y-1 transition-all flex flex-col items-center justify-center gap-1 group" onclick="inspectAksara('ꦱ', 'Sa', 'Sabar (Ikhlas)', 'Berserah kepada Tuhan Yang Maha Kuasa.')">
                            <span class="text-4xl font-serif text-primary group-hover:scale-110 transition-transform">ꦱ</span>
                            <span class="font-label-md text-label-md text-on-surface font-bold">Sa</span>
                        </button>
                        <button type="button" class="aksara-tile p-4 rounded-md bg-surface-light hover:bg-primary-tint text-center sticker-sm hover:-translate-y-1 transition-all flex flex-col items-center justify-center gap-1 group" onclick="inspectAksara('ꦮ', 'Wa', 'Waspada (Hati-hati)', 'Tahu sebelum terjadi, berhati-hati dalam bertindak.')">
                            <span class="text-4xl font-serif text-primary group-hover:scale-110 transition-transform">ꦮ</span>
                            <span class="font-label-md text-label-md text-on-surface font-bold">Wa</span>
                        </button>
                        <button type="button" class="aksara-tile p-4 rounded-md bg-surface-light hover:bg-primary-tint text-center sticker-sm hover:-translate-y-1 transition-all flex flex-col items-center justify-center gap-1 group" onclick="inspectAksara('ꦭ', 'La', 'Luhur (Mulia)', 'Perilaku utama meraih keutamaan dalam hidup.')">
                            <span class="text-4xl font-serif text-primary group-hover:scale-110 transition-transform">ꦭ</span>
                            <span class="font-label-md text-label-md text-on-surface font-bold">La</span>
                        </button>
                    </div>

                    <div class="mt-6 p-space-lg rounded-2xl bg-surface-light sticker flex flex-col md:flex-row items-center justify-between gap-space-lg" id="aksara-detail">
                        <div class="flex items-center gap-space-md">
                            <div class="w-20 h-20 rounded-2xl bg-primary-tint text-primary flex items-center justify-center text-5xl font-serif font-bold flex-shrink-0" id="disp-char">ꦲ</div>
                            <div class="flex flex-col">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-headline-md text-headline-md text-on-surface" id="disp-phonetic">Ha / A</span>
                                    <span class="px-2 py-0.5 rounded-md bg-tertiary-tint text-tertiary font-label-sm text-label-sm font-bold sticker-sm">Aksara Dasar</span>
                                </div>
                                <span class="font-body-md text-body-md text-primary font-semibold mt-1" id="disp-example">Contoh: Hana / Ono (Ada)</span>
                                <p class="font-body-sm text-body-sm text-on-surface-variant mt-1" id="disp-philosophy">
                                    Makna filosofis: Menggambarkan keberadaan hidup dan asal serta tujuan kehidupan.
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" class="inline-flex items-center gap-2 px-space-md py-2.5 rounded-md bg-surface-container-high text-on-surface font-label-md text-label-md hover:bg-primary-tint sticker-sm transition-all" onclick="speakText(document.getElementById('disp-example').textContent)">
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3c0-1.77-1.02-3.29-2.5-4.03v8.05c1.48-.73 2.5-2.25 2.5-4.02z"></path>
                                </svg>
                                <span>Dengarkan Suara</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- GAMIFIED JOURNEY MAP -->
            <section class="max-w-[1200px] mx-auto px-4 sm:px-margin py-20 w-full" id="alur">
                <div class="text-center max-w-xl mx-auto mb-16 reveal-up">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-primary-tint text-primary font-label-sm text-label-sm font-bold uppercase tracking-wider mb-2 sticker-sm">
                        Contoh Alur Belajar
                    </div>
                    <h2 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">
                        Langkah Runtut Menuju Mahir Bahasa Jawa
                    </h2>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-2">
                        Setiap modul dirancang 5-10 menit. Buka piala baru setiap menyelesaikan level tantangan harian.
                    </p>
                </div>

                <div class="relative flex flex-col md:flex-row items-center justify-between gap-6 max-w-4xl mx-auto">
                    <div class="hidden md:block absolute top-1/2 left-8 right-8 h-2 bg-primary -translate-y-1/2 origin-left -z-0" id="alur-line"></div>

                    <div class="journey-step relative z-10 flex flex-col items-center text-center group">
                        <div class="w-16 h-16 rounded-full bg-primary text-on-primary flex items-center justify-center shadow-[0_4px_0_0_#2E2470] mb-3">
                            <svg class="w-8 h-8 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"></path></svg>
                        </div>
                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-secondary-tint text-secondary font-label-sm text-label-sm font-bold mb-1 sticker-sm">Level 1 • Selesai</span>
                        <span class="font-headline-sm text-headline-sm text-on-surface">Pembuka &amp; Salam</span>
                        <span class="font-body-sm text-body-sm text-on-surface-variant max-w-[180px]">Salam, keluarga, dan kata sehari-hari</span>
                    </div>

                    <div class="journey-step relative z-10 flex flex-col items-center text-center group">
                        <div class="w-16 h-16 rounded-full bg-primary text-on-primary flex items-center justify-center shadow-[0_4px_0_0_#2E2470] mb-3">
                            <svg class="w-8 h-8 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"></path></svg>
                        </div>
                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-secondary-tint text-secondary font-label-sm text-label-sm font-bold mb-1 sticker-sm">Level 2 • Selesai</span>
                        <span class="font-headline-sm text-headline-sm text-on-surface">Undha-Usuk Krama</span>
                        <span class="font-body-sm text-body-sm text-on-surface-variant max-w-[180px]">Membedakan kata krama madya &amp; inggil</span>
                    </div>

                    <div class="journey-step relative z-10 flex flex-col items-center text-center group">
                        <div class="w-20 h-20 -my-2 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center shadow-[0_6px_0_0_#792d40] mb-3">
                            <svg class="w-10 h-10 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l2.9 6.88 7.42.61-5.63 4.9 1.69 7.33L12 17.88 5.62 21.72l1.69-7.33-5.63-4.9 7.42-.61L12 2z"></path></svg>
                        </div>
                        <span class="inline-block px-3 py-1 rounded-md bg-primary-container text-on-primary font-label-sm text-label-sm font-bold mb-1 sticker-sm">Level 3 • Aktif Hari Ini</span>
                        <span class="font-headline-sm text-headline-sm text-primary font-bold">Aksara Carakan 1-10</span>
                        <span class="font-body-sm text-body-sm text-on-surface font-semibold max-w-[190px]">Latihan menulis Ha hingga La dengan sandhangan</span>
                    </div>

                    <div class="journey-step relative z-10 flex flex-col items-center text-center group opacity-60">
                        <div class="w-16 h-16 rounded-full bg-surface-container-high text-outline flex items-center justify-center mb-3">
                            <svg class="w-8 h-8 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"></path></svg>
                        </div>
                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-surface-container-highest text-outline font-label-sm text-label-sm font-bold mb-1 sticker-sm">Level 4 • Terkunci</span>
                        <span class="font-headline-sm text-headline-sm text-on-surface">Paribasan &amp; Bebasan</span>
                        <span class="font-body-sm text-body-sm text-on-surface-variant max-w-[180px]">Filsafat petuah luhur para leluhur</span>
                    </div>
                </div>
            </section>

            <!-- UNDUH APLIKASI -->
            <section class="max-w-[1200px] mx-auto px-4 sm:px-margin py-20 w-full" id="unduh">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-center">
                    <div class="lg:col-span-5 flex flex-col gap-space-sm reveal-up">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-primary-tint text-primary font-label-sm text-label-sm font-bold uppercase tracking-wider w-fit sticker-sm">
                            Unduh Aplikasi
                        </div>
                        <h2 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">
                            Bawa SINAU APP ke Ponselmu
                        </h2>
                        <p class="font-body-md text-body-md text-on-surface-variant">
                            Versi Android sudah bisa dipasang dari GitHub Releases. Versi iOS masih dalam build privat dan belum dibagikan ke publik.
                        </p>
                    </div>

                    <div class="lg:col-span-7 flex flex-col gap-space-md w-full">
                        <!-- Android: rilis publik -->
                        <div class="bg-surface-light rounded-2xl p-space-lg sticker md:rotate-[-0.4deg] flex flex-col sm:flex-row sm:items-center gap-space-md sm:gap-space-lg">
                            <div class="w-14 h-14 rounded-xl bg-primary-tint text-primary flex items-center justify-center shrink-0 sticker-sm">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="6" y="2" width="12" height="20" rx="2.5"></rect>
                                    <line x1="11" y1="18" x2="13" y2="18"></line>
                                </svg>
                            </div>
                            <div class="flex flex-col min-w-0">
                                <span class="font-label-sm text-label-sm text-primary uppercase tracking-wider font-bold">Android &middot; APK</span>
                                <h3 class="font-headline-sm text-headline-sm text-on-surface">Unduh langsung, tanpa Play Store</h3>
                                <p class="font-body-sm text-body-sm text-on-surface-variant">
                                    Berkas APK terbaru tersedia di halaman release GitHub. Izinkan "instal dari sumber tidak dikenal" saat memasang.
                                </p>
                            </div>
                            <a class="shrink-0 inline-flex items-center justify-center gap-2 px-6 py-3 rounded bg-primary-container text-on-primary font-label-lg text-label-lg font-bold sticker-btn hover:bg-primary w-full sm:w-auto"
                               href="https://github.com/DANANGG28/SwaraJawa-MOBILE/releases/latest"
                               target="_blank" rel="noopener">
                                <span>Unduh APK</span>
                                <svg class="w-5 h-5 fill-current shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z"></path>
                                </svg>
                            </a>
                        </div>

                        <!-- iOS: build privat, bukan tombol -->
                        <div class="bg-surface-container-high rounded-2xl p-space-lg border-[3px] border-outline-variant flex flex-col sm:flex-row sm:items-center gap-space-md sm:gap-space-lg md:rotate-[0.4deg]">
                            <div class="w-14 h-14 rounded-xl bg-surface-container text-outline flex items-center justify-center shrink-0">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                            </div>
                            <div class="flex flex-col min-w-0">
                                <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider font-bold">iOS &middot; build privat</span>
                                <h3 class="font-headline-sm text-headline-sm text-on-surface">Belum tersedia untuk publik</h3>
                                <p class="font-body-sm text-body-sm text-on-surface-variant">
                                    Build iOS masih diuji internal. Hubungi tim bila butuh akses pengujian.
                                </p>
                            </div>
                            <span class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded bg-surface-container text-outline font-label-md text-label-md font-bold border-2 border-outline-variant w-full sm:w-auto">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                <span>Close / Private</span>
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- CALL TO ACTION -->
            <section class="max-w-[1200px] mx-auto px-4 sm:px-margin py-20 w-full" id="gabung">
                <div class="rounded-3xl bg-primary text-on-primary p-space-xl md:p-16 relative overflow-hidden sticker flex flex-col md:flex-row items-center justify-between gap-space-xl" id="cta-panel">
                    <div class="absolute -right-20 -bottom-20 w-80 h-80 rounded-full bg-primary-container/40 pointer-events-none" id="cta-blob-1"></div>
                    <div class="absolute left-1/4 -top-20 w-64 h-64 rounded-full bg-secondary-container/20 pointer-events-none" id="cta-blob-2"></div>

                    <div class="flex flex-col gap-space-sm max-w-xl z-10 reveal-up">
                        <span class="font-label-sm text-label-sm text-on-primary-container font-bold uppercase tracking-wider">
                            Gabung Komunitas Generasi Mahir Bahasa Jawa
                        </span>
                        <h2 class="font-display-hero-mobile md:font-display-hero text-on-primary tracking-tight">
                            Ayo Mulai Hari Ini, Gratis Tanpa Biaya!
                        </h2>
                        <p class="font-body-md text-body-md text-on-primary-container">
                            Unduh materi panduan, gabung komunitas belajar bersama teman sebaya, dan pertahankan streak belajar Anda setiap hari.
                        </p>
                        <div class="flex flex-wrap items-center gap-6 pt-2">
                            <div class="flex items-center gap-2">
                                <svg class="w-5 h-5 fill-secondary-container" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"></path></svg>
                                <span class="font-body-sm text-body-sm">Akses 100% Gratis</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <svg class="w-5 h-5 fill-secondary-container" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"></path></svg>
                                <span class="font-body-sm text-body-sm">Sertifikat Digital</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row md:flex-col gap-space-md z-10 w-full md:w-auto">
                        <a class="inline-flex items-center justify-center px-10 py-4 rounded bg-white text-primary font-label-lg text-label-lg font-bold sticker-btn hover:bg-surface-bright text-center" href="{{ route('masuk') }}">
                            Daftar Sekarang - Gratis
                        </a>
                        <a class="inline-flex items-center justify-center px-10 py-3.5 rounded bg-primary-dark/40 text-on-primary font-label-md text-label-md font-semibold sticker-btn hover:bg-primary-dark/60 text-center" href="#aksara-explorer">
                            Jelajahi Kurikulum Sekolah
                        </a>
                    </div>
                </div>
            </section>
        </div>

        <script>
            // Interactive Sentence Translation State
            const selectedWords = [];
            const correctAnswer = ["Bapak", "nembe", "dhahar", "sekul"];

            function pickTile(btn, word) {
                if (btn.dataset.selected === "true") return;

                btn.dataset.selected = "true";
                btn.classList.add("opacity-40", "pointer-events-none");

                selectedWords.push({ word, btnRef: btn });
                renderSlots();
            }

            function removeSlot(index) {
                const item = selectedWords.splice(index, 1)[0];
                if (item && item.btnRef) {
                    item.btnRef.dataset.selected = "false";
                    item.btnRef.classList.remove("opacity-40", "pointer-events-none");
                }
                renderSlots();
            }

            function renderSlots() {
                const container = document.getElementById("target-slots");
                if (selectedWords.length === 0) {
                    container.innerHTML = '<span id="slot-placeholder" class="font-body-sm text-body-sm text-outline italic px-2">Pilih kata di bawah ini...</span>';
                    return;
                }

                container.innerHTML = "";
                selectedWords.forEach((item, idx) => {
                    const chip = document.createElement("button");
                    chip.type = "button";
                    chip.className = "px-3.5 py-1.5 rounded-md bg-primary text-on-primary font-label-md text-label-md flex items-center gap-1.5 sticker-sm animate-fadeIn";
                    chip.innerHTML = `<span>${item.word}</span> <svg class="w-3.5 h-3.5 fill-current opacity-80" viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>`;
                    chip.onclick = () => removeSlot(idx);
                    container.appendChild(chip);
                });
            }

            function checkAnswer() {
                const feedbackBox = document.getElementById("feedback-box");
                const feedbackText = document.getElementById("feedback-text");
                const currentWords = selectedWords.map(i => i.word);

                feedbackBox.classList.remove("hidden", "bg-tertiary-tint", "text-tertiary", "bg-secondary-tint", "text-secondary");

                const isMatch = currentWords.length === correctAnswer.length &&
                    currentWords.every((val, index) => val === correctAnswer[index]);

                if (isMatch) {
                    feedbackBox.classList.add("bg-primary-tint", "text-primary");
                    feedbackText.innerHTML = "<strong>Tepat Sekali!</strong> 'Bapak nembe dhahar sekul' merupakan tatakrama Krama Inggil.";
                } else {
                    feedbackBox.classList.add("bg-secondary-tint", "text-secondary");
                    feedbackText.innerHTML = "<strong>Kurang Tepat:</strong> Urutan atau kata Krama Alus belum tepat. Ingat: mangan menjadi dhahar.";
                }
            }

            function resetSim() {
                selectedWords.forEach(item => {
                    if (item.btnRef) {
                        item.btnRef.dataset.selected = "false";
                        item.btnRef.classList.remove("opacity-40", "pointer-events-none");
                    }
                });
                selectedWords.length = 0;
                renderSlots();
                document.getElementById("feedback-box").classList.add("hidden");
            }

            // Interactive Aksara Inspector
            function inspectAksara(char, phonetic, example, philosophy) {
                document.getElementById("disp-char").textContent = char;
                document.getElementById("disp-phonetic").textContent = phonetic;
                document.getElementById("disp-example").textContent = "Contoh: " + example;
                document.getElementById("disp-philosophy").textContent = "Makna filosofis: " + philosophy;

                const card = document.getElementById("aksara-detail");
                card.classList.add("scale-[0.99]");
                setTimeout(() => card.classList.remove("scale-[0.99]"), 150);
            }

            // TTS via Web Speech API (suara Jawa bila tersedia, fallback Indonesia)
            function speakText(text) {
                if (!('speechSynthesis' in window)) return;
                window.speechSynthesis.cancel();
                const u = new SpeechSynthesisUtterance(text);
                u.lang = 'jv-ID';
                const voices = window.speechSynthesis.getVoices();
                const jv = voices.find(v => v.lang && v.lang.startsWith('jv'));
                if (jv) u.voice = jv; else u.lang = 'id-ID';
                window.speechSynthesis.speak(u);
            }
        </script>
    </main>

    <footer class="w-full bg-inverse-surface text-inverse-on-surface pt-space-xl pb-margin">
        <div class="max-w-[1200px] mx-auto px-4 sm:px-margin">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-space-lg pb-space-xl">
                <div class="lg:col-span-2 flex flex-col gap-space-md pr-space-lg">
                    <div class="flex items-center gap-space-sm">
                        <div class="w-8 h-8 rounded-lg bg-primary-container flex items-center justify-center p-1 shadow-sm shrink-0">
                            <img src="{{ route('logo.image', ['filename' => 'logo_tp.png']) }}?v={{ file_exists(storage_path('logo/logo_tp.png')) ? filemtime(storage_path('logo/logo_tp.png')) : (file_exists(storage_path('logo/Logo_TP.png')) ? filemtime(storage_path('logo/Logo_TP.png')) : time()) }}" alt="Logo SINAU APP" class="w-full h-full object-contain drop-shadow-sm">
                        </div>
                        <span class="font-headline-sm text-headline-sm text-surface font-bold">SINAU APP</span>
                    </div>
                    <p class="font-body-md text-body-md text-surface-dim max-w-sm">
                        Platform belajar Bahasa Jawa modern dengan pendekatan gamifikasi interaktif. Melestarikan budaya luhur dengan cara yang menyenangkan.
                    </p>
                </div>

                <div class="flex flex-col gap-space-sm">
                    <span class="font-label-lg text-label-lg text-surface font-bold">Kurikulum</span>
                    <div class="flex flex-col gap-space-xs font-body-sm text-body-sm text-surface-dim">
                        <a class="hover:text-surface-bright transition-colors py-1" href="#tingkatan">Ngoko Lugu &amp; Alus</a>
                        <a class="hover:text-surface-bright transition-colors py-1" href="#tingkatan">Krama Madya</a>
                        <a class="hover:text-surface-bright transition-colors py-1" href="#tingkatan">Krama Inggil</a>
                        <a class="hover:text-surface-bright transition-colors py-1" href="#aksara-explorer">Aksara Jawa &amp; Pasangan</a>
                        <a class="hover:text-surface-bright transition-colors py-1" href="#aksara-explorer">Sandhangan Swara</a>
                    </div>
                </div>

                <div class="flex flex-col gap-space-sm">
                    <span class="font-label-lg text-label-lg text-surface font-bold">Fitur Pembelajaran</span>
                    <div class="flex flex-col gap-space-xs font-body-sm text-body-sm text-surface-dim">
                        <a class="hover:text-surface-bright transition-colors py-1" href="#wicara">AI Pengenalan Bicara</a>
                        <a class="hover:text-surface-bright transition-colors py-1" href="#simulasi">Latihan Interaktif</a>
                        <a class="hover:text-surface-bright transition-colors py-1" href="#alur">Tantangan Harian</a>
                        <a class="hover:text-surface-bright transition-colors py-1" href="{{ route('sertifikat.cek') }}">Verifikasi Sertifikat</a>
                    </div>
                </div>
            </div>

            <div class="pt-space-lg mt-space-md flex flex-col sm:flex-row items-center justify-between gap-space-md border-t border-white/10">
                <p class="font-body-sm text-body-sm text-surface-dim text-center sm:text-right">&copy; 2026 SINAU APP. Seluruh hak cipta dilindungi.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
    <script>
        (function () {
            // Guard: tanpa GSAP / reduced-motion -> halaman tampil utuh
            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!window.gsap || !window.ScrollTrigger || reduce) return;
            gsap.registerPlugin(ScrollTrigger);

            // 1. Progress bar scroll
            gsap.to('#scroll-progress', { width: '100%', ease: 'none', scrollTrigger: { start: 0, end: 'max', scrub: true } });

            // 2. Hero entrance saat load
            gsap.timeline({ defaults: { ease: 'back.out(1.4)' } })
                .from('#hero-title', { y: 40, autoAlpha: 0, duration: 0.7 })
                .from('#hero-body', { y: 40, autoAlpha: 0, duration: 0.6 }, '-=0.45')
                .from('#hero-cta', { y: 40, autoAlpha: 0, duration: 0.6 }, '-=0.40')
                .from('#simulasi', { y: 40, autoAlpha: 0, rotate: 3, duration: 0.7 }, '-=0.40');

            // 3. Sunburst berputar pelan mengikuti scroll
            gsap.set('#hero-burst', { xPercent: -50 });
            gsap.to('#hero-burst', { rotation: 30, ease: 'none', scrollTrigger: { trigger: '#hero-burst', start: 'top top', end: 'bottom top', scrub: true } });

            // 4. Kartu simulasi parallax halus
            gsap.to('#sim-card', { y: -40, ease: 'none', scrollTrigger: { trigger: '#simulasi', start: 'top bottom', end: 'bottom top', scrub: true } });

            // 5. Judul tiap section reveal saat masuk viewport
            gsap.utils.toArray('.reveal-up').forEach(function (el) {
                gsap.from(el, { y: 36, autoAlpha: 0, duration: 0.7, ease: 'power2.out', scrollTrigger: { trigger: el, start: 'top 85%', once: true } });
            });

            // 6. Panel fitur pop + rotate berselang
            gsap.from('.comic-panel', {
                y: 60, autoAlpha: 0, rotate: function (i) { return i % 2 ? 1.5 : -1.5; },
                stagger: 0.15, duration: 0.8, ease: 'back.out(1.3)',
                scrollTrigger: { trigger: '#fitur .grid', start: 'top 80%', once: true }
            });

            // 7. Cascade 10 tile aksara
            gsap.from('.aksara-tile', {
                scale: 0, rotate: -12, stagger: 0.06, duration: 0.5, ease: 'back.out(2.2)',
                scrollTrigger: { trigger: '.aksara-tile', start: 'top 75%', once: true }
            });

            // 8. Kartu detail aksara
            gsap.from('#aksara-detail', { y: 40, autoAlpha: 0, duration: 0.7, ease: 'power2.out', scrollTrigger: { trigger: '#aksara-detail', start: 'top 85%', once: true } });

            // 9+10. Garis journey & langkah muncul berurutan
            const journeyTl = gsap.timeline({ scrollTrigger: { trigger: '#alur', start: 'top 70%', end: 'bottom 60%', scrub: true } });
            journeyTl.fromTo('#alur-line', { scaleX: 0 }, { scaleX: 1, ease: 'none', duration: 4 }, 0)
                .from('.journey-step', { scale: 0.5, autoAlpha: 0, y: 30, stagger: 0.9, duration: 0.8, ease: 'back.out(1.6)' }, 0);

            // 11. Panel CTA scale-in
            gsap.from('#cta-panel', { scale: 0.92, rotate: -2, autoAlpha: 0, duration: 0.8, ease: 'back.out(1.4)', scrollTrigger: { trigger: '#gabung', start: 'top 80%', once: true } });

            // 12. Lingkaran dekor CTA parallax berlawanan arah
            gsap.to('#cta-blob-1', { y: -60, ease: 'none', scrollTrigger: { trigger: '#gabung', start: 'top bottom', end: 'bottom top', scrub: true } });
            gsap.to('#cta-blob-2', { y: 60, ease: 'none', scrollTrigger: { trigger: '#gabung', start: 'top bottom', end: 'bottom top', scrub: true } });
        })();
    </script>
</body>
</html>
