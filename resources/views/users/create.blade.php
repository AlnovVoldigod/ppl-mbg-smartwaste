@extends('layouts.app', ['title' => 'Tambah Pengguna', 'header' => 'Tambah Akun Pengguna'])

@section('content')
<div class="max-w-2xl mx-auto space-y-5" x-data="{ role: '{{ old('role', 'petugas_sekolah') }}', showPassword: false }" data-reveal-group>

    <!-- De-Boxed Studio Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-[#EFECE5]">
        <div>
            <div class="flex items-center gap-2 font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">
                <a href="{{ route('users.index') }}" class="hover:text-[#141413] transition-colors">Pengguna</a>
                <span>/</span>
                <span class="text-[#0D5C46] font-semibold">Akun Baru</span>
            </div>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Tambah Akun Pengguna</h1>
            <p class="text-xs text-[#575651] mt-1">Buat kredensial dan penugasan untuk Admin, Petugas SPPG, atau Koordinator Sekolah</p>
        </div>
        <a href="{{ route('users.index') }}" class="sl-btn-secondary btn-press self-start sm:self-auto h-9 px-3 rounded-[10px] text-xs font-medium inline-flex items-center gap-1.5 text-[#575651]">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            <span>Kembali</span>
        </a>
    </div>

    <form action="{{ route('users.store') }}" method="POST" data-reveal class="sl-surface divide-y divide-[#EFECE5]">
        @csrf

        <div class="p-5 sm:p-7 space-y-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">01 &middot; Kredensial Akun</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Nama Lengkap <span class="text-[#C23030]">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Budi Santoso"
                           class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Alamat Email Login <span class="text-[#C23030]">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="petugas@mbg.test"
                           class="sl-input w-full h-11 md:h-10 px-3 text-xs font-mono">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Kata Sandi Awal <span class="text-[#C23030]">*</span></label>
                <div class="relative">
                    <input :type="showPassword ? 'text' : 'password'" name="password" required placeholder="Minimal 6 karakter"
                           class="sl-input w-full h-11 md:h-10 pl-3 pr-11 text-xs">
                    <button type="button" @click="showPassword = !showPassword" aria-label="Tampilkan atau sembunyikan kata sandi" class="absolute inset-y-0 right-0 w-10 flex items-center justify-center text-[#8C8A82] hover:text-[#141413]">
                        <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <div class="p-5 sm:p-7 space-y-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">02 &middot; Peran &amp; Unit Penugasan</p>

            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Peran / Hak Akses <span class="text-[#C23030]">*</span></label>
                <select name="role" x-model="role" required class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                    <option value="admin">Admin Sistem (Akses Penuh)</option>
                    <option value="petugas_sppg">Petugas SPPG (Dapur Produksi)</option>
                    <option value="petugas_sekolah">Petugas Sekolah (Penerima MBG)</option>
                </select>
            </div>

            <div x-show="role === 'petugas_sppg'" x-cloak x-transition class="p-4 rounded-[12px] bg-[#F9F8F5] border border-[#E7E5DE]">
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Unit Dapur SPPG Penugasan <span class="text-[#C23030]">*</span></label>
                <select name="sppg_id" class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                    <option value="">Pilih fasilitas SPPG...</option>
                    @foreach($sppgs as $sppg)
                        <option value="{{ $sppg->id }}" {{ old('sppg_id') == $sppg->id ? 'selected' : '' }}>
                            {{ $sppg->code }} &mdash; {{ $sppg->name }} (Kapasitas {{ number_format($sppg->daily_capacity, 0, ',', '.') }} porsi)
                        </option>
                    @endforeach
                </select>
            </div>

            <div x-show="role === 'petugas_sekolah'" x-cloak x-transition class="p-4 rounded-[12px] bg-[#F9F8F5] border border-[#E7E5DE]">
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Sekolah Penugasan <span class="text-[#C23030]">*</span></label>
                <select name="school_id" class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                    <option value="">Pilih sekolah sasaran...</option>
                    @foreach($schools as $sch)
                        <option value="{{ $sch->id }}" {{ old('school_id') == $sch->id ? 'selected' : '' }}>
                            NPSN {{ $sch->npsn }} &mdash; {{ $sch->name }} (Kuota {{ number_format($sch->student_quota, 0, ',', '.') }} siswa)
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="sticky bottom-[84px] lg:bottom-0 z-20 px-5 sm:px-7 py-3.5 bg-white/95 backdrop-blur-md rounded-b-[14px] mbg-sticky-form-bar flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2">
            <a href="{{ route('users.index') }}" class="sl-btn-secondary btn-press min-h-[44px] sm:min-h-[40px] px-4 inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Batal</a>
            <button type="submit" data-loading-text="Menyimpan..." class="sl-btn-primary btn-press min-h-[44px] sm:min-h-[40px] px-5 text-xs font-semibold rounded-[10px] inline-flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                <span>Simpan Akun Pengguna</span>
            </button>
        </div>
    </form>
</div>
@endsection
