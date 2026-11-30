@extends('layouts.admin')

@section('aksi')
    <div class="flex items-center gap-2">
        <a href="{{ route('superadmin.soal', ['level_materi_id' => $levelMateri->id]) }}"
           class="flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-primary-50 hover:bg-primary-100 text-primary-700 font-body text-sm font-bold transition-all border border-primary-100 shadow-xs">
            <span class="material-symbols-outlined text-[18px]">quiz</span>
            <span>Kelola Bank Soal</span>
        </a>
        <a href="{{ route('superadmin.level-materi') }}"
           class="flex items-center gap-2 px-4 py-2.5 rounded-full bg-surface-container-low hover:bg-surface-container-high text-on-surface font-body text-body font-bold transition-all shadow-sm">
            <span class="material-symbols-outlined text-[20px]">arrow_back</span>
            <span>Kembali</span>
        </a>
    </div>
@endsection

@section('konten')
    <div class="flex flex-col gap-6 max-w-5xl mx-auto pt-4 pb-10">
        {{-- Breadcrumb Navigasi --}}
        <nav class="flex items-center gap-2 font-caption text-caption text-gray-500 flex-wrap">
            <a href="{{ route('superadmin.dashboard') }}" class="hover:text-primary-600 transition-colors">Dashboard</a>
            <span class="material-symbols-outlined text-[14px] text-gray-400">chevron_right</span>
            <a href="{{ route('superadmin.topik') }}" class="hover:text-primary-600 transition-colors">Topik</a>
            <span class="material-symbols-outlined text-[14px] text-gray-400">chevron_right</span>
            <a href="{{ route('superadmin.level-materi', $levelMateri->topik_id ? ['topik_id' => $levelMateri->topik_id] : []) }}" class="hover:text-primary-600 transition-colors">Level Materi</a>
            <span class="material-symbols-outlined text-[14px] text-gray-400">chevron_right</span>
            <span class="text-on-surface font-bold text-primary-700 truncate">Sunting Level {{ $levelMateri->urutan }}</span>
        </nav>

        {{-- Hero Header Banner --}}
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-primary-700 via-primary-600 to-primary-500 p-6 sm:p-8 text-white shadow-lg">
            <div class="absolute -right-10 -bottom-10 w-64 h-64 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
            <div class="absolute right-40 -top-10 w-48 h-48 rounded-full bg-yellow-300/15 blur-xl pointer-events-none"></div>

            <div class="relative z-10 flex items-center gap-5">
                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-white/20 backdrop-blur-md border-2 border-white/40 text-white flex items-center justify-center font-display font-extrabold text-2xl sm:text-3xl uppercase shadow-inner shrink-0">
                    {{ $levelMateri->urutan }}
                </div>
                <div class="flex flex-col gap-1.5 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-white tracking-tight truncate">
                            Sunting: {{ $levelMateri->nama_materi }}
                        </h2>
                        <span class="px-3 py-1 rounded-full bg-white/20 backdrop-blur-md border border-white/30 text-white font-label-upper text-[11px] font-bold tracking-wider uppercase">
                            Level {{ $levelMateri->urutan }}
                        </span>
                    </div>
                    <p class="font-body text-body text-white/90">
                        Ubah nama materi pembelajaran, urutan level, reward EXP, dan keterangan materi kuis.
                    </p>
                </div>
            </div>
        </section>

        {{-- Card Formulir Sunting Level Materi --}}
        <section class="bg-surface-container-lowest rounded-3xl p-6 sm:p-8 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between pb-5 border-b border-gray-100 mb-6">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-primary-50 text-primary-600 flex items-center justify-center">
                        <span class="material-symbols-outlined text-[24px]">edit_note</span>
                    </div>
                    <div>
                        <h3 class="font-heading text-heading font-bold text-on-surface">Formulir Sunting Level Materi</h3>
                        <p class="font-caption text-caption text-gray-500">Perbarui data yang diperlukan lalu klik simpan perubahan</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('superadmin.level-materi.update', $levelMateri) }}" class="flex flex-col gap-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    {{-- Nama Materi --}}
                    <label class="flex flex-col gap-1.5 sm:col-span-2">
                        <span class="font-label-upper text-label-upper uppercase tracking-wider text-gray-700 font-semibold">
                            Nama Materi Pembelajaran <span class="text-error">*</span>
                        </span>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-[20px]">menu_book</span>
                            <input type="text" name="nama_materi" value="{{ old('nama_materi', $levelMateri->nama_materi) }}" required
                                   placeholder="Contoh: Aksara Jawa Nglegena & Pasangan"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 pl-11 pr-4 py-3 font-body text-sm outline-none focus:border-primary-500 focus:bg-white transition-all">
                        </div>
                        @error('nama_materi')
                            <span class="text-error text-xs font-caption">{{ $message }}</span>
                        @enderror
                    </label>

                    {{-- Topik Induk --}}
                    <label class="flex flex-col gap-1.5 sm:col-span-2">
                        <span class="font-label-upper text-label-upper uppercase tracking-wider text-gray-700 font-semibold">
                            Topik Induk
                        </span>
                        <select name="topik_id"
                                class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 font-body text-sm outline-none focus:border-primary-500 focus:bg-white transition-all">
                            <option value="">— Tanpa Topik —</option>
                            @foreach (($topikList ?? collect()) as $topik)
                                <option value="{{ $topik->id }}" @selected((string) old('topik_id', $levelMateri->topik_id) === (string) $topik->id)>
                                    {{ $topik->urutan }}. {{ $topik->nama }}
                                </option>
                            @endforeach
                        </select>
                        <span class="font-caption text-xs text-gray-400">Unit ini akan tergabung ke topik yang dipilih.</span>
                        @error('topik_id')
                            <span class="text-error text-xs font-caption">{{ $message }}</span>
                        @enderror
                    </label>

                    {{-- Urutan Level --}}
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label-upper text-label-upper uppercase tracking-wider text-gray-700 font-semibold">
                            Nomor Urutan Level <span class="text-error">*</span>
                        </span>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-[20px]">format_list_numbered</span>
                            <input type="number" name="urutan" min="1" step="1" inputmode="numeric"
                                   oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                   value="{{ old('urutan', $levelMateri->urutan) }}" required
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 pl-11 pr-4 py-3 font-body text-sm outline-none focus:border-primary-500 focus:bg-white transition-all">
                        </div>
                        <span class="font-caption text-xs text-gray-400">Posisi urutan tahapan belajar siswa</span>
                        @error('urutan')
                            <span class="text-error text-xs font-caption">{{ $message }}</span>
                        @enderror
                    </label>

                    {{-- Reward EXP --}}
                    <label class="flex flex-col gap-1.5">
                        <span class="font-label-upper text-label-upper uppercase tracking-wider text-gray-700 font-semibold">
                            Reward EXP Siswa <span class="text-error">*</span>
                        </span>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-amber-500 text-[20px] icon-fill">bolt</span>
                            <input type="number" name="reward_exp" min="0" max="100000" step="1" inputmode="numeric"
                                   oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                   value="{{ old('reward_exp', $levelMateri->reward_exp) }}" required
                                   placeholder="100"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 pl-11 pr-4 py-3 font-body text-sm outline-none focus:border-primary-500 focus:bg-white transition-all">
                        </div>
                        <span class="font-caption text-xs text-gray-400">Total poin EXP yang diperoleh siswa setelah tuntas</span>
                        @error('reward_exp')
                            <span class="text-error text-xs font-caption">{{ $message }}</span>
                        @enderror
                    </label>

                    {{-- Deskripsi Materi --}}
                    <label class="flex flex-col gap-1.5 sm:col-span-2">
                        <span class="font-label-upper text-label-upper uppercase tracking-wider text-gray-700 font-semibold">
                            Deskripsi Materi Pembelajaran
                        </span>
                        <textarea name="deskripsi" rows="3"
                                  placeholder="Keterangan ringkas cakupan materi pembelajaran ini..."
                                  class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 font-body text-sm outline-none focus:border-primary-500 focus:bg-white transition-all">{{ old('deskripsi', $levelMateri->deskripsi) }}</textarea>
                        @error('deskripsi')
                            <span class="text-error text-xs font-caption">{{ $message }}</span>
                        @enderror
                    </label>
                </div>

                {{-- Tombol Aksi --}}
                <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-end gap-3">
                    <a href="{{ route('superadmin.level-materi') }}"
                       class="w-full sm:w-auto px-6 py-3 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-body text-sm font-bold text-center transition-colors">
                        Batal
                    </a>
                    <button type="submit"
                            class="w-full sm:w-auto flex items-center justify-center gap-2 rounded-full bg-primary-600 hover:bg-primary-700 text-white font-body text-sm font-bold px-8 py-3 shadow-md hover:shadow-lg transition-all">
                        <span class="material-symbols-outlined text-[20px]">save</span>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
