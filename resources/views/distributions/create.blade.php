@extends('layouts.app', ['title' => 'Buat Pengiriman Baru', 'header' => 'Alokasi Distribusi Makanan'])

@section('content')
<div class="max-w-2xl mx-auto space-y-5" data-reveal-group>

    <!-- De-Boxed Studio Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-[#EFECE5]">
        <div>
            <div class="flex items-center gap-2 font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">
                <a href="{{ route('distributions.index') }}" class="hover:text-[#141413] transition-colors">Distribusi</a>
                <span>/</span>
                <span class="text-[#0D5C46] font-semibold">Alokasi Baru</span>
            </div>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Alokasi Distribusi Armada</h1>
            <p class="text-xs text-[#575651] mt-1">Tautkan batch produksi dapur dengan sekolah tujuan penerima makanan bergizi</p>
        </div>
        <a href="{{ route('distributions.index') }}" class="sl-btn-secondary btn-press self-start sm:self-auto h-9 px-3 rounded-[10px] text-xs font-medium inline-flex items-center gap-1.5 text-[#575651]">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            <span>Kembali</span>
        </a>
    </div>

    @if($productions->isEmpty())
    <div data-reveal class="sl-surface">
        <x-empty-state
            title="Tidak Ada Batch Produksi Tersedia"
            description="Semua batch produksi sudah habis teralokasi. Silakan catat realisasi batch produksi baru terlebih dahulu."
            :actionUrl="route('productions.create')"
            actionLabel="Input Produksi Harian" />
    </div>
    @else
    <form action="{{ route('distributions.store') }}" method="POST" data-reveal class="sl-surface divide-y divide-[#EFECE5]">
        @csrf

        <div class="p-5 sm:p-7 space-y-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">01 &middot; Batch &amp; Rute Tujuan</p>

            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Batch Produksi Masak <span class="text-[#C23030]">*</span></label>
                <select name="production_id" required class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                    <option value="">Pilih batch makanan...</option>
                    @foreach($productions as $prod)
                        <option value="{{ $prod->id }}" {{ old('production_id') == $prod->id ? 'selected' : '' }}>
                            {{ $prod->production_date->format('d/m/Y') }} &mdash; {{ $prod->sppg->name }} &mdash; {{ $prod->menu->name }} (Sisa {{ $prod->remaining_portions }} porsi)
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Sekolah Tujuan Penerima <span class="text-[#C23030]">*</span></label>
                <select name="school_id" required class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                    <option value="">Pilih sekolah sasaran...</option>
                    @foreach($schools as $sch)
                        <option value="{{ $sch->id }}" {{ old('school_id') == $sch->id ? 'selected' : '' }}>
                            {{ $sch->name }} (Kuota {{ $sch->student_quota }} siswa)
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="p-5 sm:p-7 space-y-4">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">02 &middot; Volume Pengiriman</p>
            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Jumlah Porsi Dikirim <span class="text-[#C23030]">*</span></label>
                <x-quick-stepper name="sent_portions" :value="old('sent_portions', 350)" :min="1" required />
                <p class="text-[11px] text-[#8C8A82] mt-1.5">Status awal akan tercatat sebagai <strong class="font-semibold text-[#141413]">Dikemas</strong> sebelum diberangkatkan dari SPPG</p>
            </div>
        </div>

        <div class="sticky bottom-[84px] lg:bottom-0 z-20 px-5 sm:px-7 py-3.5 bg-white/95 backdrop-blur-md rounded-b-[14px] mbg-sticky-form-bar flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2">
            <a href="{{ route('distributions.index') }}" class="sl-btn-secondary btn-press min-h-[44px] sm:min-h-[40px] px-4 inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Batal</a>
            <button type="submit" data-loading-text="Menyimpan..." class="sl-btn-primary btn-press min-h-[44px] sm:min-h-[40px] px-5 text-xs font-semibold rounded-[10px] inline-flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                <span>Simpan &amp; Kemas Pengiriman</span>
            </button>
        </div>
    </form>
    @endif
</div>
@endsection
