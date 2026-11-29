@extends('layouts.admin')

@section('aksi')
    <a href="{{ route('guru.dashboard') }}"
       class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-full bg-surface-container-low hover:bg-surface-container-high active:bg-surface-variant text-on-surface font-body text-sm font-bold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>
        <span>Kembali ke Dashboard</span>
    </a>
@endsection

@section('konten')
    <div class="flex flex-col gap-6 max-w-6xl mx-auto pt-2 pb-12">
        {{-- Breadcrumb Navigasi --}}
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 font-caption text-xs text-on-surface-variant flex-wrap">
            <a href="{{ route('guru.dashboard') }}"
               class="hover:text-primary-700 hover:underline underline-offset-2 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 rounded">
                Dashboard
            </a>
            <span class="material-symbols-outlined text-[14px] text-on-surface-variant" aria-hidden="true">chevron_right</span>
            <a href="{{ route('guru.dashboard') }}#daftar-progres-siswa"
               class="hover:text-primary-700 hover:underline underline-offset-2 transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 rounded">
                Daftar Progres Siswa
            </a>
            <span class="material-symbols-outlined text-[14px] text-on-surface-variant" aria-hidden="true">chevron_right</span>
            <span aria-current="page" class="font-bold text-primary-700 truncate">{{ $siswa->nama_lengkap }}</span>
        </nav>

        {{-- Identitas Siswa --}}
        <section class="rounded-[24px] bg-[linear-gradient(135deg,#3c25b1_0%,#5443C9_100%)] p-5 sm:p-7 text-white border-b-4 border-[#2b1885] shadow-md">
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 sm:gap-5 min-w-0">
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-white/15 border border-white/25 text-white flex items-center justify-center font-display font-extrabold text-xl sm:text-2xl uppercase shrink-0 overflow-hidden">
                    @if ($siswa->foto_url)
                        <img src="{{ $siswa->foto_url }}" alt="{{ $siswa->nama_lengkap }}" width="80" height="80" class="w-full h-full object-cover">
                    @else
                        {{ \Illuminate\Support\Str::of($siswa->nama_lengkap)->substr(0, 2) }}
                    @endif
                </div>

                <div class="flex flex-col gap-2 min-w-0 flex-1">
                    <div class="flex items-baseline gap-2.5 flex-wrap">
                        <h2 class="font-display text-xl sm:text-3xl font-extrabold text-white tracking-tight truncate">
                            {{ $siswa->nama_lengkap }}
                        </h2>
                        <span class="font-label-upper text-[11px] font-semibold tracking-wider uppercase text-primary-fixed">
                            {{ $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-x-4 gap-y-1.5 flex-wrap text-primary-fixed font-caption text-xs sm:text-sm">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">badge</span>
                            <span>NIS {{ $siswa->nis }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">school</span>
                            <span>{{ $kelasList ? 'Kelas ' . $kelasList : ($siswa->kelas ? 'Kelas ' . $siswa->kelas : 'Kelas Belum Diatur') }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">menu_book</span>
                            <span>{{ $mapelList ? 'Mapel: ' . $mapelList : 'Mata Pelajaran Diampu' }}</span>
                        </span>
                        @if ($siswa->email)
                            <span class="inline-flex items-center gap-1.5 min-w-0">
                                <span class="material-symbols-outlined text-[16px] shrink-0" aria-hidden="true">mail</span>
                                <span class="truncate">{{ $siswa->email }}</span>
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- Ringkasan Capaian Utama & Statistik Pendukung --}}
        <section aria-label="Ringkasan capaian siswa" class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            {{-- Indikator Utama: Penyelesaian Materi --}}
            <div class="lg:col-span-5 bg-surface-container-low rounded-[24px] p-5 border border-primary-fixed-dim flex items-center justify-between gap-4">
                <div class="flex flex-col min-w-0">
                    <span class="font-label-upper text-[11px] uppercase tracking-wider text-primary-700 font-bold">Penyelesaian Materi</span>
                    <div class="font-stat-number text-3xl font-extrabold text-on-surface mt-1 leading-none">
                        {{ $persenSelesai }}%
                    </div>
                    <p class="font-caption text-xs text-on-surface-variant mt-1.5">
                        {{ $totalLevelSelesai }} dari {{ $totalLevel }} level tuntas
                    </p>
                </div>
                <div class="relative w-16 h-16 shrink-0 flex items-center justify-center" aria-hidden="true">
                    <svg class="w-16 h-16 -rotate-90" viewBox="0 0 36 36">
                        <path class="text-primary-fixed" stroke-width="3.5" stroke="currentColor" fill="none"
                              d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                        <path class="text-primary-600 transition-all duration-500 ease-out"
                              stroke-dasharray="{{ $persenSelesai }}, 100"
                              stroke-width="3.5" stroke-linecap="round" stroke="currentColor" fill="none"
                              d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    </svg>
                    <span class="material-symbols-outlined absolute text-[22px] text-primary-700">task_alt</span>
                </div>
            </div>

            {{-- Tiga Metrik Pendukung --}}
            <div class="lg:col-span-7 bg-surface-container-lowest rounded-[24px] p-5 shadow-sm border border-gray-200 grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-gray-200">
                <div class="pb-4 sm:pb-0 sm:pr-5 flex flex-col justify-center">
                    <span class="font-label-upper text-[11px] uppercase tracking-wider text-on-surface-variant font-bold">Rata-rata Skor Kuis</span>
                    <div class="font-stat-number text-2xl font-extrabold text-primary-700 mt-1 leading-tight">
                        {{ $rataRataSkorTotal }} <span class="text-sm font-bold text-on-surface-variant">/ 100</span>
                    </div>
                    <p class="font-caption text-xs text-on-surface-variant mt-1">
                        {{ $totalSoalLulus }}/{{ $totalSoalDikerjakan }} soal lulus
                    </p>
                </div>

                <div class="py-4 sm:py-0 sm:px-5 flex flex-col justify-center">
                    <span class="font-label-upper text-[11px] uppercase tracking-wider text-on-surface-variant font-bold">Total EXP</span>
                    <div class="font-stat-number text-2xl font-extrabold text-on-surface mt-1 leading-tight">
                        {{ number_format($siswa->exp?->total_exp ?? 0) }}
                    </div>
                    <p class="font-caption text-xs text-on-surface-variant mt-1">Poin pengalaman</p>
                </div>

                <div class="pt-4 sm:pt-0 sm:pl-5 flex flex-col justify-center">
                    <span class="font-label-upper text-[11px] uppercase tracking-wider text-on-surface-variant font-bold">Streak Belajar</span>
                    <div class="font-stat-number text-2xl font-extrabold text-on-surface mt-1 leading-tight">
                        {{ $siswa->strek?->current_streak ?? 0 }} Hari
                    </div>
                    <p class="font-caption text-xs text-on-surface-variant mt-1">
                        Rekor: {{ $siswa->strek?->highest_streak ?? 0 }} hari
                    </p>
                </div>
            </div>
        </section>

        {{-- Grafik Ketuntasan Soal per Level --}}
        <section class="bg-surface-container-lowest rounded-[24px] p-5 sm:p-6 shadow-sm border border-gray-200 flex flex-col gap-5">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-gray-200">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary-700 text-[22px]" aria-hidden="true">bar_chart</span>
                        <h3 class="font-heading text-lg font-bold text-on-surface">Ketuntasan Soal per Level</h3>
                    </div>
                    <p class="font-caption text-xs text-on-surface-variant mt-1">
                        {{ $totalLevelSelesai }} selesai • {{ $totalLevelBerjalan }} berjalan • {{ $totalLevelTerkunci }} terkunci dari {{ $totalLevel }} level
                    </p>
                </div>
                <div class="sm:text-right shrink-0">
                    <div class="font-stat-number text-2xl font-extrabold text-primary-700 leading-none">
                        {{ $persenPekerjaanSoal }}%
                    </div>
                    <p class="font-caption text-xs text-on-surface-variant mt-1">
                        {{ $totalSoalLulus }}/{{ $totalSemuaSoal }} soal lulus
                    </p>
                </div>
            </div>

            @if (count($stairSteps) > 0)
                <div class="rounded-2xl bg-surface-container-low/60 border border-primary-fixed px-3 sm:px-6 pt-5 pb-3 overflow-x-auto">
                    <div class="relative min-w-[540px]">
                        {{-- Garis Acuan 100% --}}
                        <div class="absolute left-0 right-0 top-7 border-b border-dashed border-outline-variant pointer-events-none flex justify-end">
                            <span class="font-caption text-[11px] font-bold text-on-surface-variant bg-surface-container-low px-1.5 -mt-2.5">
                                100%
                            </span>
                        </div>

                        <div class="h-60 flex items-end justify-between gap-3 sm:gap-4 pt-9 pb-1">
                            @foreach ($stairSteps as $step)
                                <div class="flex-1 flex flex-col items-center h-full justify-end">
                                    {{-- Label Persentase di Atas Batang --}}
                                    <div class="mb-2 text-center">
                                        @if ($step['status'] === \App\Models\ProgresSiswa::STATUS_SELESAI)
                                            <span class="font-stat-number text-xs font-bold text-primary-700 bg-primary-fixed px-2 py-0.5 rounded-md">
                                                {{ $step['target_display_pct'] }}%
                                            </span>
                                        @elseif ($step['status'] === \App\Models\ProgresSiswa::STATUS_BERJALAN)
                                            <span class="font-stat-number text-xs font-bold text-white bg-primary-700 px-2.5 py-0.5 rounded-full">
                                                {{ $step['actual_pct'] }}%
                                            </span>
                                        @else
                                            <span class="font-caption text-[11px] font-semibold text-on-surface-variant">
                                                {{ $step['target_display_pct'] }}%
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Batang Level --}}
                                    <div class="w-full transition-colors duration-200 relative flex flex-col justify-end
                                        @if ($step['status'] === \App\Models\ProgresSiswa::STATUS_SELESAI)
                                            bg-[linear-gradient(180deg,#6C5CE8_0%,#5443C9_100%)] rounded-2xl border border-primary-700
                                        @elseif ($step['status'] === \App\Models\ProgresSiswa::STATUS_BERJALAN)
                                            bg-surface-container-low rounded-2xl border-2 border-primary-600 overflow-hidden p-1
                                        @else
                                            bg-white rounded-2xl border-2 border-dashed border-outline-variant
                                        @endif"
                                        style="height: {{ $step['target_pct'] }}%;">

                                        @if ($step['status'] === \App\Models\ProgresSiswa::STATUS_SELESAI)
                                            <div class="h-full w-full flex flex-col items-center justify-center p-2 text-white">
                                                <span class="material-symbols-outlined text-[20px] font-bold" aria-hidden="true">check</span>
                                                <span class="font-caption text-[10px] font-bold mt-0.5">Selesai</span>
                                            </div>
                                        @elseif ($step['status'] === \App\Models\ProgresSiswa::STATUS_BERJALAN)
                                            <div class="w-full bg-primary-600 rounded-xl flex flex-col items-center justify-center text-white py-1.5"
                                                 style="height: {{ max(35, $step['level_pct']) }}%;">
                                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">play_arrow</span>
                                                <span class="font-caption text-[10px] font-bold">{{ $step['lulus_soal'] }}/{{ $step['total_soal'] }}</span>
                                            </div>
                                        @else
                                            <div class="h-full w-full flex flex-col items-center justify-center p-2 text-on-surface-variant">
                                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock</span>
                                                <span class="font-caption text-[10px] font-semibold mt-0.5">Terkunci</span>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Label Sumbu X --}}
                                    <div class="mt-2.5 text-center">
                                        <span class="font-heading text-xs font-bold text-on-surface block truncate max-w-[85px]" title="{{ $step['nama'] }}">
                                            Lvl {{ $step['urutan'] }}
                                        </span>
                                        <span class="font-caption text-[11px] text-on-surface-variant block mt-0.5">
                                            {{ $step['total_soal'] }} soal
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Legenda Status --}}
                <div class="flex items-center gap-5 flex-wrap pt-2 text-xs font-caption text-on-surface-variant">
                    <div class="flex items-center gap-2">
                        <span class="w-3.5 h-3.5 rounded bg-primary-700 shrink-0" aria-hidden="true"></span>
                        <span class="font-semibold text-on-surface">Selesai</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3.5 h-3.5 rounded bg-surface-container-low border-2 border-primary-600 shrink-0" aria-hidden="true"></span>
                        <span class="font-semibold text-primary-700">Berjalan</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3.5 h-3.5 rounded bg-white border-2 border-dashed border-outline-variant shrink-0" aria-hidden="true"></span>
                        <span>Terkunci</span>
                    </div>
                </div>
            @else
                <div class="rounded-2xl bg-surface-container-low/60 border border-primary-fixed p-6 text-center text-sm font-body text-on-surface-variant">
                    Belum ada level materi yang terdaftar untuk ditampilkan pada grafik.
                </div>
            @endif
        </section>

        {{-- Rincian Capaian per Topik & Unit --}}
        <section class="flex flex-col gap-5">
            <div>
                <h3 class="font-heading text-lg font-bold text-on-surface">Rincian per Topik & Unit</h3>
                <p class="font-caption text-xs text-on-surface-variant mt-0.5">Status pengerjaan soal dan rata-rata skor siswa pada tiap level materi.</p>
            </div>

            @forelse ($topikList as $topik)
                @php
                    $topikUnits = $topik->units;
                    $topikTotal = $topikUnits->count();
                    $topikSelesai = $topikUnits->filter(fn ($u) => ($levelsData[$u->id]->status ?? '') === \App\Models\ProgresSiswa::STATUS_SELESAI)->count();
                    $topikPct = $topikTotal > 0 ? (int) round(($topikSelesai / $topikTotal) * 100) : 0;
                @endphp

                <div class="bg-surface-container-lowest rounded-[24px] p-5 sm:p-6 shadow-sm border border-gray-200 flex flex-col gap-4">
                    {{-- Header Topik --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-gray-200">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-2xl bg-primary-700 text-white flex items-center justify-center font-heading font-extrabold text-sm shrink-0">
                                {{ $topik->urutan }}
                            </div>
                            <div class="flex flex-col min-w-0">
                                <h4 class="font-heading text-base font-bold text-on-surface truncate">{{ $topik->nama }}</h4>
                                @if ($topik->deskripsi)
                                    <p class="font-body text-xs text-on-surface-variant line-clamp-1">{{ $topik->deskripsi }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0 self-end sm:self-center">
                            <div class="w-28 sm:w-36 h-2 rounded-full bg-gray-200 overflow-hidden" aria-hidden="true">
                                <div class="h-full bg-primary-600 rounded-full transition-all duration-300" style="width: {{ $topikPct }}%"></div>
                            </div>
                            <span class="font-caption text-xs font-bold text-primary-700 whitespace-nowrap">
                                {{ $topikSelesai }}/{{ $topikTotal }} ({{ $topikPct }}%)
                            </span>
                        </div>
                    </div>

                    {{-- Daftar Unit pada Topik --}}
                    @if ($topikUnits->count() > 0)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            @foreach ($topikUnits as $unit)
                                @php
                                    $lvl = $levelsData[$unit->id] ?? null;
                                    $status = $lvl?->status ?? \App\Models\ProgresSiswa::STATUS_TERKUNCI;
                                @endphp
                                <div class="p-4 rounded-2xl border flex flex-col justify-between gap-3
                                    @if ($status === \App\Models\ProgresSiswa::STATUS_SELESAI)
                                        bg-surface-container-low/70 border-primary-fixed-dim
                                    @elseif ($status === \App\Models\ProgresSiswa::STATUS_BERJALAN)
                                        bg-white border-primary-600
                                    @else
                                        bg-gray-50 border-gray-200
                                    @endif">

                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                            <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0
                                                @if ($status === \App\Models\ProgresSiswa::STATUS_SELESAI)
                                                    bg-primary-700 text-white
                                                @elseif ($status === \App\Models\ProgresSiswa::STATUS_BERJALAN)
                                                    bg-primary-600 text-white
                                                @else
                                                    bg-gray-200 text-on-surface-variant
                                                @endif">
                                                @if ($status === \App\Models\ProgresSiswa::STATUS_SELESAI)
                                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check</span>
                                                @elseif ($status === \App\Models\ProgresSiswa::STATUS_BERJALAN)
                                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">play_arrow</span>
                                                @else
                                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock</span>
                                                @endif
                                            </div>

                                            <div class="flex flex-col min-w-0 flex-1">
                                                <h5 class="font-heading text-sm font-bold text-on-surface truncate">{{ $unit->nama_materi }}</h5>
                                                <span class="font-caption text-xs text-on-surface-variant">Level {{ $unit->urutan }} • +{{ $unit->reward_exp }} EXP</span>
                                            </div>
                                        </div>

                                        {{-- Status polos tanpa kapsul pill sesuai DESIGN.md §5.3b --}}
                                        <div class="shrink-0 pt-0.5">
                                            @if ($status === \App\Models\ProgresSiswa::STATUS_SELESAI)
                                                <span class="font-label-upper text-[11px] font-bold uppercase tracking-wider text-[#226f3e]">
                                                    Selesai
                                                </span>
                                            @elseif ($status === \App\Models\ProgresSiswa::STATUS_BERJALAN)
                                                <span class="font-label-upper text-[11px] font-bold uppercase tracking-wider text-primary-700">
                                                    Berjalan
                                                </span>
                                            @else
                                                <span class="font-label-upper text-[11px] font-bold uppercase tracking-wider text-on-surface-variant">
                                                    Terkunci
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="pt-2.5 border-t border-gray-200/80 flex flex-col gap-1.5">
                                        <div class="flex items-center justify-between text-xs font-caption text-on-surface-variant">
                                            <span>Soal Lulus: <strong class="text-on-surface">{{ $lvl?->lulus_count ?? 0 }} / {{ $lvl?->total_soal ?? 0 }}</strong></span>
                                            <span>Rata-rata: <strong class="text-primary-700">{{ $lvl?->rata_skor ?? 0 }}%</strong></span>
                                        </div>
                                        <div class="w-full h-1.5 rounded-full bg-gray-200 overflow-hidden" aria-hidden="true">
                                            <div class="h-full rounded-full transition-all duration-300 bg-primary-600"
                                                 style="width: {{ $lvl?->persen ?? 0 }}%"></div>
                                        </div>
                                        @if ($lvl?->tanggal_selesai)
                                            <span class="font-caption text-xs text-on-surface-variant mt-0.5 inline-flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px] text-primary-700" aria-hidden="true">event_available</span>
                                                Selesai pada {{ $lvl->tanggal_selesai->translatedFormat('d M Y') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="font-caption text-xs text-on-surface-variant py-2">Belum ada unit materi pada topik ini.</p>
                    @endif
                </div>
            @empty
                <div class="bg-surface-container-lowest rounded-[24px] p-8 text-center text-sm text-on-surface-variant border border-gray-200">
                    Belum ada data topik materi pembelajaran yang tersedia.
                </div>
            @endforelse
        </section>
    </div>
@endsection
