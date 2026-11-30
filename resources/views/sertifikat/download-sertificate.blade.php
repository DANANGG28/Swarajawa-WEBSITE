<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat Bagian {{ $sertifikat->urutan_topik_snapshot }} - SINAU APP Web</title>
    @include('partials.favicon')
    @include('partials.meta-og')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
    tailwind.config = {
        theme: {
          extend: {
            colors: {
              brand: {
                50: '#f5f3ff', 100: '#ede9fe', 200: '#ddd6fe', 300: '#c4b5fd',
                400: '#a78bfa', 500: '#6c5ce8', 600: '#5443c9', 700: '#4338ca',
              },
              primary: '#3c25b1',
              'primary-400': '#A79BFF',
              'primary-500': '#7B6CF0',
              'primary-600': '#6C5CE8',
              'primary-700': '#5443C9',
              'primary-fixed': '#e4dfff',
              'primary-fixed-dim': '#c6bfff',
              'surface-container-lowest': '#ffffff',
              'on-surface': '#1a1a26',
              'on-surface-variant': '#474554',
              error: '#ba1a1a',
              'error-container': '#ffdad6',
              'green-500': '#4CAF6D',
            },
            fontFamily: {
              sans: ['Nunito', 'sans-serif'],
            }
          }
        }
    };
    </script>
    <style>
        ::-webkit-scrollbar { display: none; }
        .sj-app { background-color: #f7f3ff; }
        .sj-card { box-shadow: 0 4px 0 rgba(15, 23, 42, 0.07), 0 2px 6px rgba(15, 23, 42, 0.05); }
        a[href], button:not(:disabled) { cursor: pointer; }
        a[href]:focus-visible, button:focus-visible { outline: 3px solid #5443c9; outline-offset: 2px; }
    </style>
</head>
<body class="bg-[#f7f3ff] antialiased text-slate-900">
    <x-sidebar active="beranda" />

    <main class="pl-0 lg:pl-72 min-h-screen pb-24 lg:pb-12 sj-app">
        <div class="max-w-4xl mx-auto px-4 sm:px-8 py-6 sm:py-8">
            <!-- Header navigasi -->
            <div class="flex items-center gap-3 mb-6">
                <a href="{{ route('siswa.topik') }}" title="Kembali ke Pilih Topik"
                   class="w-10 h-10 rounded-xl bg-white border-2 border-slate-200 text-slate-500 hover:text-brand-600 hover:border-brand-300 flex items-center justify-center shrink-0 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" viewBox="0 0 24 24">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </a>
                <div class="min-w-0">
                    <h1 class="text-2xl font-black text-slate-900 leading-tight">Sertifikat Penyelesaian</h1>
                    <p class="text-sm font-bold text-slate-500">Bagian {{ $sertifikat->urutan_topik_snapshot }} &mdash; {{ $sertifikat->nama_topik_snapshot }}</p>
                </div>
            </div>

            <!-- Ucapan Selamat -->
            <section class="bg-white rounded-[28px] p-6 sm:p-7 border-2 border-slate-200 sj-card mb-6">
                <div class="flex flex-col sm:flex-row items-center gap-4 text-center sm:text-left">
                    <div class="w-14 h-14 rounded-2xl bg-[#4CAF6D]/15 text-[#368b52] flex items-center justify-center shrink-0">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="6"></circle>
                            <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"></path>
                        </svg>
                    </div>
                    <div class="min-w-0 w-full sm:flex-1">
                        <span class="inline-block text-[11px] font-black uppercase tracking-widest text-[#368b52]">Topik Selesai 100%</span>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5 leading-snug">
                            Selamat, {{ $sertifikat->nama_siswa_snapshot }}!
                        </h2>
                        <p class="text-sm font-bold text-slate-600 mt-1 leading-relaxed">
                            Kamu telah menuntaskan seluruh materi dan evaluasi kuis pada
                            <span class="text-primary font-black">Bagian {{ $sertifikat->urutan_topik_snapshot }} &mdash; {{ $sertifikat->nama_topik_snapshot }}</span>
                            dengan rata-rata skor <span class="text-brand-600 font-black">{{ $sertifikat->rata_skor_snapshot }}/100</span>.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Pratinjau Sertifikat (Desain Simpel, Rapi & Elegan) -->
            <section aria-label="Pratinjau Sertifikat" class="bg-white rounded-[24px] p-3 sm:p-5 border-2 border-slate-200 sj-card">
                <div class="border-[1.5px] border-primary rounded-[10px] p-2 sm:p-3 bg-white">
                    <div class="border border-[#DFC178] rounded-[6px] px-5 py-6 sm:px-10 sm:py-9 lg:min-h-[500px] flex flex-col justify-between">
                        <!-- Header Sertifikat -->
                        <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-brand-100">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-primary overflow-hidden shrink-0 flex items-center justify-center">
                                    @if(!empty($logoDataUri))
                                        <img src="{{ $logoDataUri }}" alt="SINAU APP" class="w-full h-full object-cover">
                                    @else
                                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" viewBox="0 0 24 24">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                    @endif
                                </div>
                                <div>
                                    <div class="text-sm font-black tracking-widest text-primary uppercase leading-none">SINAU APP</div>
                                    <div class="text-[10px] font-bold tracking-widest text-slate-500 uppercase mt-1">Platform Pembelajaran Bahasa Jawa</div>
                                </div>
                            </div>
                            <div class="text-left sm:text-right">
                                <div class="text-[10px] font-extrabold tracking-widest text-slate-400 uppercase">Nomor Sertifikat</div>
                                <div class="text-xs sm:text-sm font-black text-slate-800 mt-0.5">{{ $sertifikat->nomor_sertifikat }}</div>
                            </div>
                        </div>

                        <!-- Isi Utama Sertifikat -->
                        <div class="text-center py-7 sm:py-9">
                            <div class="text-[11px] sm:text-xs font-black tracking-[0.25em] text-brand-500 uppercase">Sertifikat Penyelesaian</div>
                            <div class="w-12 h-0.5 bg-[#D9B35F] mx-auto mt-2.5 mb-5"></div>

                            <p class="text-xs sm:text-sm font-bold text-slate-500">Dengan bangga diberikan kepada</p>
                            <div class="mt-2 inline-block px-5 pb-2 border-b-[1.5px] border-brand-200">
                                <span class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $sertifikat->nama_siswa_snapshot }}</span>
                            </div>
                            <p class="text-xs sm:text-sm font-bold text-slate-500 mt-2.5">
                                NIS {{ $sertifikat->nis_snapshot ?: '-' }} &bull; Kelas {{ $sertifikat->kelas_snapshot ?: '-' }}
                            </p>

                            <p class="text-xs sm:text-sm font-semibold text-slate-600 mt-6">
                                Atas keberhasilan menyelesaikan seluruh materi pembelajaran dan evaluasi kuis pada topik
                            </p>
                            <div class="text-[10px] font-black tracking-[0.2em] text-brand-500 uppercase mt-2">
                                Bagian {{ $sertifikat->urutan_topik_snapshot }}
                            </div>
                            <div class="text-lg sm:text-xl font-black text-primary mt-1">
                                {{ $sertifikat->nama_topik_snapshot }}
                            </div>

                            <!-- Ringkasan Capaian -->
                            <div class="max-w-lg mx-auto mt-6 grid grid-cols-3 border-y border-brand-100 divide-x divide-brand-100">
                                <div class="py-2.5 px-2">
                                    <div class="text-sm sm:text-base font-black text-slate-900">{{ $sertifikat->total_unit_snapshot }} Unit</div>
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Materi Selesai</div>
                                </div>
                                <div class="py-2.5 px-2">
                                    <div class="text-sm sm:text-base font-black text-slate-900">{{ $sertifikat->total_soal_snapshot }} Soal</div>
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kuis Lulus</div>
                                </div>
                                <div class="py-2.5 px-2">
                                    <div class="text-sm sm:text-base font-black text-primary">{{ $sertifikat->rata_skor_snapshot }} / 100</div>
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Rata-rata Skor</div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Sertifikat -->
                        <div class="pt-4 grid grid-cols-1 sm:grid-cols-3 items-end gap-5">
                            <div class="text-center sm:text-left">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Diterbitkan Pada</div>
                                <div class="text-xs sm:text-sm font-black text-slate-800 mt-0.5">{{ $tanggalTerbit }}</div>
                                <div class="text-[10px] font-mono text-slate-500 mt-1 break-all">Kode: {{ $sertifikat->kode_verifikasi }}</div>
                            </div>

                            <div class="flex justify-center">
                                <svg class="w-16 h-16" viewBox="0 0 84 84" fill="none" aria-hidden="true">
                                    <circle cx="42" cy="42" r="38" stroke="#DFC178" stroke-width="2" fill="#FFFDF8"/>
                                    <circle cx="42" cy="42" r="32" stroke="#6C5CE8" stroke-width="1" stroke-dasharray="3 2.5"/>
                                    <circle cx="42" cy="42" r="24" fill="#3C25B1"/>
                                    <path d="M42 25L45.2 32.1L53 33L47.2 38.2L48.8 45.8L42 41.8L35.2 45.8L36.8 38.2L31 33L38.8 32.1L42 25Z" fill="#DFC178"/>
                                    <text x="42" y="56" text-anchor="middle" fill="#FFFFFF" font-family="Nunito, sans-serif" font-size="6.8" font-weight="800" letter-spacing="1.2">SINAU</text>
                                </svg>
                            </div>

                            <div class="text-center sm:text-right">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Diterbitkan Oleh</div>
                                <div class="w-28 border-t border-brand-200 my-1.5 mx-auto sm:mr-0 sm:ml-auto"></div>
                                <div class="text-xs sm:text-sm font-black text-primary uppercase tracking-wider">SINAU APP</div>
                                <div class="text-[10px] font-semibold text-slate-500">Platform Pembelajaran Bahasa Jawa</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Tombol Download di bawah Pratinjau -->
            <div class="mt-6 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <a href="{{ route('siswa.topik.sertifikat.download', $topik->id) }}"
                   class="inline-flex items-center justify-center gap-2.5 min-h-[48px] px-7 py-3.5 rounded-2xl bg-[#4CAF6D] hover:bg-[#3f995d] text-white text-sm sm:text-base font-black shadow-md shadow-emerald-600/20 transition-all active:scale-95">
                    <svg class="w-5 h-5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" viewBox="0 0 24 24">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Download Sertifikat (PDF)</span>
                </a>

                <a href="{{ route('siswa.topik') }}"
                   class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-2xl bg-white border-2 border-slate-200 hover:border-brand-300 text-slate-700 hover:text-brand-600 text-xs sm:text-sm font-black transition-colors">
                    <span>Kembali ke Pilih Topik</span>
                </a>
            </div>
        </div>
    </main>
    @include('partials.siswa-sound')
</body>
</html>
