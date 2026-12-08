@extends('layouts.app', ['title' => 'Update Sampah Kemasan & Wadah', 'header' => 'Pembaruan Kemasan & Wadah'])

@section('content')
<div class="max-w-2xl mx-auto space-y-5" data-reveal-group>

    <!-- De-Boxed Studio Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-[#EFECE5]">
        <div>
            <div class="flex items-center gap-2 font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">
                <a href="{{ route('packaging-wastes.index') }}" class="hover:text-[#141413] transition-colors">Kemasan &amp; Wadah</a>
                <span>/</span>
                <span class="text-[#0D5C46] font-semibold">Verifikasi</span>
            </div>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Update Pengembalian Wadah</h1>
            <p class="text-xs text-[#575651] mt-1 tabular-nums">{{ $packagingWaste->distribution->school->name ?? '-' }} &middot; {{ $packagingWaste->recorded_date->format('d/m/Y') }}</p>
        </div>
        <a href="{{ route('packaging-wastes.index') }}" class="sl-btn-secondary btn-press self-start sm:self-auto h-9 px-3 rounded-[10px] text-xs font-medium inline-flex items-center gap-1.5 text-[#575651]">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            <span>Kembali</span>
        </a>
    </div>

    <form action="{{ route('packaging-wastes.update', $packagingWaste) }}" method="POST" data-reveal class="sl-surface divide-y divide-[#EFECE5]">
        @csrf
        @method('PUT')

        <div class="p-5 sm:p-7 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#0D5C46]">01 &middot; Wadah Guna Ulang (Ompreng)</p>
                <span class="font-mono text-[11px] font-semibold text-[#141413] tabular-nums">Terkirim {{ $packagingWaste->reusable_containers_sent }} wadah</span>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Jumlah Wadah Berhasil Dikembalikan <span class="text-[#C23030]">*</span></label>
                <x-quick-stepper name="reusable_containers_returned"
                                 :value="old('reusable_containers_returned', $packagingWaste->reusable_containers_returned)"
                                 :min="0"
                                 :max="$packagingWaste->reusable_containers_sent"
                                 required />
                <p class="font-mono text-[11px] text-[#8C8A82] mt-1.5 tabular-nums">Maksimal {{ $packagingWaste->reusable_containers_sent }} wadah sesuai pengiriman awal</p>
            </div>
        </div>

        <div class="p-5 sm:p-7 space-y-4">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#C23030]">02 &middot; Sampah Kemasan Sekali Pakai</p>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Jumlah Unit Sampah</label>
                    <x-quick-stepper name="single_use_waste_count"
                                     :value="old('single_use_waste_count', $packagingWaste->single_use_waste_count)"
                                     :min="0"
                                     required />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Berat Timbangan Sampah (Kg)</label>
                    <input type="number" step="0.01" name="single_use_waste_kg"
                           value="{{ old('single_use_waste_kg', $packagingWaste->single_use_waste_kg) }}" min="0" required
                           class="sl-input w-full h-11 md:h-10 px-3 text-xs font-mono tabular-nums">
                </div>
            </div>
        </div>

        <div class="sticky bottom-[84px] lg:bottom-0 z-20 px-5 sm:px-7 py-3.5 bg-white/95 backdrop-blur-md rounded-b-[14px] mbg-sticky-form-bar flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2">
            <a href="{{ route('packaging-wastes.index') }}" class="sl-btn-secondary btn-press min-h-[44px] sm:min-h-[40px] px-4 inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Batal</a>
            <button type="submit" data-loading-text="Memperbarui..." class="sl-btn-primary btn-press min-h-[44px] sm:min-h-[40px] px-5 text-xs font-semibold rounded-[10px] inline-flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                <span>Perbarui Data Kemasan</span>
            </button>
        </div>
    </form>
</div>
@endsection
