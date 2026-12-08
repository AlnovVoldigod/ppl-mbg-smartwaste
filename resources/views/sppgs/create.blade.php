@extends('layouts.app', ['title' => 'Tambah SPPG', 'header' => 'Tambah Data SPPG'])

@section('content')
<div class="max-w-3xl mx-auto space-y-5" data-reveal-group>

    <!-- De-Boxed Studio Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-[#EFECE5]">
        <div>
            <div class="flex items-center gap-2 font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">
                <a href="{{ route('sppgs.index') }}" class="hover:text-[#141413] transition-colors">Master SPPG</a>
                <span>/</span>
                <span class="text-[#0D5C46] font-semibold">Baru</span>
            </div>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Tambah Fasilitas SPPG</h1>
            <p class="text-xs text-[#575651] mt-1">Registrasi satuan pelayanan dapur produksi makanan bergizi baru</p>
        </div>
        <a href="{{ route('sppgs.index') }}" class="sl-btn-secondary btn-press self-start sm:self-auto h-9 px-3 rounded-[10px] text-xs font-medium inline-flex items-center gap-1.5 text-[#575651]">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            <span>Kembali</span>
        </a>
    </div>

    <form action="{{ route('sppgs.store') }}" method="POST" data-reveal class="sl-surface divide-y divide-[#EFECE5]">
        @csrf

        <div class="p-5 sm:p-7 space-y-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">01 &middot; Identitas &amp; Alamat Fasilitas</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Kode Unik SPPG <span class="text-[#C23030]">*</span></label>
                    <input type="text" name="code" value="{{ old('code') }}" required placeholder="Contoh: SPPG-SBY-04"
                           class="sl-input w-full h-11 md:h-10 px-3 text-xs font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Nama Satuan Pelayanan <span class="text-[#C23030]">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: SPPG Sejahtera Surabaya Selatan"
                           class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Alamat Lengkap Dapur <span class="text-[#C23030]">*</span></label>
                <textarea name="address" rows="3" required placeholder="Masukkan alamat lengkap fasilitas SPPG..."
                          class="sl-input w-full px-3.5 py-2.5 text-xs">{{ old('address') }}</textarea>
            </div>
        </div>

        <div class="p-5 sm:p-7 space-y-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">02 &middot; Penanggung Jawab &amp; Kapasitas</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Nama PIC / Penanggung Jawab <span class="text-[#C23030]">*</span></label>
                    <input type="text" name="pic_name" value="{{ old('pic_name') }}" required placeholder="Nama Koordinator SPPG"
                           class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Nomor Telepon / WhatsApp <span class="text-[#C23030]">*</span></label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="08xxxxxxxxxx"
                           class="sl-input w-full h-11 md:h-10 px-3 text-xs font-mono tabular-nums">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Kapasitas Harian (Porsi) <span class="text-[#C23030]">*</span></label>
                    <x-quick-stepper name="daily_capacity" :value="old('daily_capacity', 1000)" :min="1" required />
                </div>
            </div>
        </div>

        <div class="p-5 sm:p-7 space-y-3">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">03 &middot; Koordinat Geografis</p>
            @include('partials.coordinate-picker', ['location' => null])
        </div>

        <div class="sticky bottom-[84px] lg:bottom-0 z-20 px-5 sm:px-7 py-3.5 bg-white/95 backdrop-blur-md rounded-b-[14px] mbg-sticky-form-bar flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2">
            <a href="{{ route('sppgs.index') }}" class="sl-btn-secondary btn-press min-h-[44px] sm:min-h-[40px] px-4 inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Batal</a>
            <button type="submit" data-loading-text="Menyimpan..." class="sl-btn-primary btn-press min-h-[44px] sm:min-h-[40px] px-5 text-xs font-semibold rounded-[10px] inline-flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                <span>Simpan Data SPPG</span>
            </button>
        </div>
    </form>
</div>
@endsection
