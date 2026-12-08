@extends('layouts.app', ['title' => 'Catat Sampah Kemasan & Wadah', 'header' => 'Pencatatan Kemasan & Wadah'])

@section('content')
<div class="max-w-2xl mx-auto space-y-5" data-reveal-group>

    <!-- De-Boxed Studio Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-[#EFECE5]">
        <div>
            <div class="flex items-center gap-2 font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">
                <a href="{{ route('packaging-wastes.index') }}" class="hover:text-[#141413] transition-colors">Kemasan &amp; Wadah</a>
                <span>/</span>
                <span class="text-[#0D5C46] font-semibold">Catatan Baru</span>
            </div>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Catat Kemasan &amp; Wadah</h1>
            <p class="text-xs text-[#575651] mt-1">Audit pengembalian ompreng guna ulang dan timbulan kemasan sekali pakai</p>
        </div>
        <a href="{{ route('packaging-wastes.index') }}" class="sl-btn-secondary btn-press self-start sm:self-auto h-9 px-3 rounded-[10px] text-xs font-medium inline-flex items-center gap-1.5 text-[#575651]">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            <span>Kembali</span>
        </a>
    </div>

    @if($distributions->isEmpty())
    <div data-reveal class="sl-surface">
        <x-empty-state
            title="Semua Pengiriman Telah Tercatat"
            description="Semua pengiriman yang telah diterima sudah memiliki catatan kemasan. Anda dapat memperbarui data pada tabel daftar kemasan."
            :actionUrl="route('packaging-wastes.index')"
            actionLabel="Lihat Daftar Kemasan" />
    </div>
    @else
    <form action="{{ route('packaging-wastes.store') }}" method="POST" data-reveal class="sl-surface divide-y divide-[#EFECE5]">
        @csrf

        <div class="p-5 sm:p-7 space-y-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">01 &middot; Pengiriman &amp; Tanggal</p>

            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Pengiriman Distribusi <span class="text-[#C23030]">*</span></label>
                <select name="distribution_id" required class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                    <option value="">Pilih distribusi makanan...</option>
                    @foreach($distributions as $d)
                        <option value="{{ $d->id }}" {{ old('distribution_id') == $d->id ? 'selected' : '' }}>
                            {{ $d->created_at->format('d/m/Y') }} &mdash; {{ $d->school->name }} &mdash; {{ $d->production->menu->name ?? '-' }} ({{ $d->sent_portions }} porsi)
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Tanggal Pendataan <span class="text-[#C23030]">*</span></label>
                <input type="date" name="recorded_date" value="{{ old('recorded_date', date('Y-m-d')) }}" required
                       class="sl-input w-full h-11 md:h-10 px-3 text-xs font-mono tabular-nums">
            </div>
        </div>

        <div class="p-5 sm:p-7 space-y-4">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#0D5C46]">02 &middot; Wadah Guna Ulang (Ompreng)</p>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Jumlah Wadah Terkirim</label>
                    <x-quick-stepper name="reusable_containers_sent" :value="old('reusable_containers_sent', 0)" :min="0" required />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Jumlah Wadah Dikembalikan</label>
                    <x-quick-stepper name="reusable_containers_returned" :value="old('reusable_containers_returned', 0)" :min="0" required />
                </div>
            </div>
        </div>

        <div class="p-5 sm:p-7 space-y-4">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#C23030]">03 &middot; Sampah Kemasan Sekali Pakai</p>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Jumlah Unit Sampah</label>
                    <x-quick-stepper name="single_use_waste_count" :value="old('single_use_waste_count', 0)" :min="0" required />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Berat Timbangan Sampah (Kg)</label>
                    <input type="number" step="0.01" name="single_use_waste_kg" value="{{ old('single_use_waste_kg', 0) }}" min="0" required
                           class="sl-input w-full h-11 md:h-10 px-3 text-xs font-mono tabular-nums">
                </div>
            </div>
        </div>

        <div class="sticky bottom-[84px] lg:bottom-0 z-20 px-5 sm:px-7 py-3.5 bg-white/95 backdrop-blur-md rounded-b-[14px] mbg-sticky-form-bar flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2">
            <a href="{{ route('packaging-wastes.index') }}" class="sl-btn-secondary btn-press min-h-[44px] sm:min-h-[40px] px-4 inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Batal</a>
            <button type="submit" data-loading-text="Menyimpan..." class="sl-btn-primary btn-press min-h-[44px] sm:min-h-[40px] px-5 text-xs font-semibold rounded-[10px] inline-flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                <span>Simpan Data Kemasan</span>
            </button>
        </div>
    </form>
    @endif
</div>
@endsection
