<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Topik - SINAU APP Web</title>
    @include('partials.favicon')
    @include('partials.meta-og')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:ital,wght@0,400;0,600;0,700;0,800;0,900;1,700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
    tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
              "brand": {
                50: '#f5f3ff', 100: '#ede9fe', 200: '#ddd6fe', 300: '#c4b5fd',
                400: '#a78bfa', 500: '#6c5ce8', 600: '#5443c9', 700: '#4338ca',
                800: '#3730a3', 950: '#1e1b4b',
              },
              "surface-container-low": "#f5f2ff",
              "surface-container-lowest": "#ffffff",
              "surface-container-high": "#e9e6f7",
              "on-surface": "#1a1a26",
              "on-surface-variant": "#474554",
              "on-primary": "#ffffff",
              "primary": "#3c25b1",
              "primary-400": "#A79BFF",
              "primary-500": "#7B6CF0",
              "primary-600": "#6C5CE8",
              "primary-700": "#5443C9",
              "primary-fixed": "#e4dfff",
              "primary-fixed-dim": "#c6bfff",
              "error": "#ba1a1a",
              "error-container": "#ffdad6",
              "green-500": "#4CAF6D",
              "gray-50": "#F7F7FA",
              "gray-200": "#E4E4EC",
              "gray-500": "#8A8A9A"
            },
            "fontFamily": {
              "sans": ["Nunito", "sans-serif"],
              "heading": ["Nunito", "sans-serif"],
              "body": ["Nunito", "sans-serif"],
              "display": ["Nunito", "sans-serif"],
              "caption": ["Nunito", "sans-serif"],
              "label-upper": ["Nunito", "sans-serif"],
              "stat-number": ["Nunito", "sans-serif"]
            }
          }
        }
    };
    </script>
    <style>
        ::-webkit-scrollbar { display: none; }
        .sj-app { background-color: #f7f3ff; }
        .sj-card { box-shadow: 0 4px 0 rgba(15, 23, 42, 0.07), 0 2px 4px rgba(15, 23, 42, 0.05); }
        .sj-card-hover:hover { box-shadow: 0 6px 0 rgba(15, 23, 42, 0.09), 0 3px 10px rgba(15, 23, 42, 0.06); }
        a[href], button:not(:disabled) { cursor: pointer; }
        button:disabled { cursor: not-allowed; }
        a[href]:focus-visible, button:focus-visible { outline: 3px solid #5443c9; outline-offset: 2px; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body class="bg-[#f7f3ff] antialiased text-slate-900">
    <x-sidebar active="beranda" />

    <main class="pl-0 lg:pl-72 min-h-screen pb-24 lg:pb-8 sj-app">
        <div class="max-w-3xl mx-auto px-4 sm:px-8 py-6 sm:py-7">
            <!-- Header -->
            <div class="flex items-center gap-3 mb-6">
                <a href="{{ route('siswa.dashboard') }}" title="Kembali ke beranda"
                   class="w-10 h-10 rounded-xl border-2 border-slate-200 text-slate-500 hover:text-brand-600 hover:border-brand-300 flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" viewBox="0 0 24 24">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </a>
                <div class="min-w-0">
                    <h1 class="text-2xl font-black text-slate-900 leading-tight">Pilih Topik</h1>
                    <p class="text-sm font-bold text-slate-500">Pilih bagian pembelajaran yang ingin dipelajari.</p>
                </div>
            </div>

            <div class="space-y-5">
                @if(session('error'))
                    <div role="alert" class="bg-red-50 border-2 border-red-200 text-red-800 rounded-[20px] px-5 py-4 text-sm font-bold flex items-start gap-3">
                        <svg class="w-5 h-5 shrink-0 text-red-600 mt-0.5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <!-- Kembali (paling atas) -->
                <a href="{{ route('siswa.dashboard') }}"
                   class="block bg-white rounded-[28px] p-5 border-2 border-slate-200 sj-card sj-card-hover transition-all active:scale-[0.99]">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" viewBox="0 0 24 24">
                                <line x1="19" y1="12" x2="5" y2="12"></line>
                                <polyline points="12 19 5 12 12 5"></polyline>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-lg font-black text-slate-900">Kembali</div>
                            <div class="text-xs font-bold text-slate-500">Kembali ke topik sebelumnya (tidak mengganti topik).</div>
                        </div>
                    </div>
                </a>

                {{-- Dhaptar topik --}}
                @forelse($topikCards as $topik)
                    @php $aktif = $topik->id === $topikAktifId; @endphp
                    <section class="bg-white rounded-[28px] p-6 border-2 border-slate-200 sj-card sj-card-hover relative overflow-hidden">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <span class="text-[11px] font-black uppercase tracking-widest text-brand-600">Bagian {{ $topik->urutan }}</span>
                                <h2 class="text-2xl font-black text-slate-900 leading-tight mt-0.5">{{ $topik->nama }}</h2>
                                @if($topik->deskripsi)
                                    <p class="text-sm font-bold text-slate-500 mt-1 leading-relaxed">{{ $topik->deskripsi }}</p>
                                @endif
                            </div>
                            @if($aktif)
                                <span class="shrink-0 text-[10px] font-black uppercase tracking-wider bg-brand-600 text-white px-3 py-1 rounded-full shadow-sm">Aktif</span>
                            @endif
                        </div>

                        <div class="mt-4">
                            <div class="flex items-center justify-between text-xs font-bold text-slate-500 mb-1.5">
                                <span>{{ $topik->total_unit }} Unit &middot; {{ $topik->lulus_count }}/{{ $topik->total_soal }} soal</span>
                                <span class="font-black text-brand-600">{{ $topik->persen }}%</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden">
                                <div class="bg-emerald-500 h-3 rounded-full transition-all" style="width: {{ $topik->persen }}%"></div>
                            </div>
                        </div>

                        <a href="{{ route('siswa.topik.pilih', $topik->id) }}"
                           class="mt-5 inline-flex items-center justify-center gap-2 w-full min-h-[44px] py-3 px-4 rounded-2xl text-sm font-black transition-all active:scale-95 {{ $aktif ? 'bg-brand-600 hover:bg-brand-700 text-white shadow-md shadow-brand-600/30' : 'bg-white border-2 border-brand-200 text-brand-600 hover:bg-brand-50' }}">
                            <span>{{ $aktif ? 'Lanjutkan' : 'Pilih Topik Ini' }}</span>
                        </a>

                        @php
                            $sertifikatInfo = $topik->sertifikat ?? ['status' => 'locked', 'sudah_terbit' => false, 'nomor_sertifikat' => null];
                            $certStatus = $sertifikatInfo['status'] ?? 'locked';
                        @endphp

                        @if($certStatus === 'unlocked')
                            <a href="{{ route('siswa.topik.sertifikat', $topik->id) }}"
                               aria-label="Lihat dan Download Sertifikat untuk {{ $topik->nama }}"
                               class="mt-2.5 inline-flex items-center justify-center gap-2 w-full min-h-[44px] py-3 px-4 rounded-2xl text-sm font-black bg-[#4CAF6D] hover:bg-[#3f995d] text-white shadow-md shadow-emerald-600/20 transition-all active:scale-95">
                                <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" viewBox="0 0 24 24">
                                    <circle cx="12" cy="8" r="6"></circle>
                                    <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"></path>
                                </svg>
                                <span>Lihat &amp; Download Sertifikat</span>
                            </a>
                            @if(!empty($sertifikatInfo['nomor_sertifikat']))
                                <p class="mt-2 text-center text-[11px] font-bold text-slate-500">
                                    Terbit: {{ $sertifikatInfo['nomor_sertifikat'] }}
                                </p>
                            @endif
                        @elseif($certStatus === 'profile_incomplete')
                            <a href="{{ route('siswa.profil.data') }}"
                               aria-label="Lengkapi NIS dan Kelas untuk Download Sertifikat {{ $topik->nama }}"
                               title="Lengkapi data NIS dan Kelas di profil terlebih dahulu"
                               class="mt-2.5 inline-flex items-center justify-center gap-2 w-full min-h-[44px] py-3 px-4 rounded-2xl text-sm font-black bg-amber-50 hover:bg-amber-100 border-2 border-amber-300 text-amber-900 transition-all active:scale-95">
                                <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="8.5" cy="7" r="4"></circle>
                                    <line x1="20" y1="8" x2="20" y2="14"></line>
                                    <line x1="23" y1="11" x2="17" y2="11"></line>
                                </svg>
                                <span>Lengkapi NIS &amp; Kelas untuk Unduh Sertifikat</span>
                            </a>
                        @else
                            @php $perluTerbitUlang = !empty($sertifikatInfo['perlu_terbit_ulang']); @endphp
                            <button type="button"
                                    disabled
                                    aria-label="Download Sertifikat untuk {{ $topik->nama }} (terkunci)"
                                    title="{{ $perluTerbitUlang ? 'Soal topik ini baru diperbarui. Luluskan seluruh soal terbaru (skor minimal 70) untuk menerbitkan sertifikat baru.' : 'Selesaikan seluruh soal pada topik ini (skor minimal 70) untuk membuka sertifikat' }}"
                                    class="mt-2.5 inline-flex items-center justify-center gap-2 w-full min-h-[44px] py-3 px-4 rounded-2xl text-sm font-black bg-gray-200 border-2 border-gray-300 text-slate-600 cursor-not-allowed select-none">
                                <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" viewBox="0 0 24 24">
                                    <rect height="11" rx="2" ry="2" width="18" x="3" y="11"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                <span>Download Sertifikat (Terkunci)</span>
                            </button>
                            @if($perluTerbitUlang)
                                <p class="mt-2 text-center text-[11px] font-bold text-amber-700">
                                    Soal topik ini baru diperbarui. Kerjakan seluruh soal terbaru untuk menerbitkan sertifikat baru.
                                </p>
                            @endif
                        @endif
                    </section>
                @empty
                    <div class="bg-white rounded-[28px] p-8 text-center text-slate-500 font-bold border-2 border-slate-200 sj-card">
                        Belum ana topik. Hubungi guru utawa admin.
                    </div>
                @endforelse
            </div>
        </div>
    </main>
    @include('partials.siswa-sound')
</body>
</html>
