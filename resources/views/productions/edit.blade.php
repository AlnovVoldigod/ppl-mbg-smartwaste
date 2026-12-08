@extends('layouts.app', ['title' => 'Edit Produksi', 'header' => 'Edit Batch Produksi'])

@section('content')
<div class="max-w-2xl mx-auto space-y-5" data-reveal-group>

    <!-- De-Boxed Studio Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-[#EFECE5]">
        <div>
            <div class="flex items-center gap-2 font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">
                <a href="{{ route('productions.index') }}" class="hover:text-[#141413] transition-colors">Produksi</a>
                <span>/</span>
                <span class="text-[#0D5C46] font-semibold">Edit Batch</span>
            </div>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Edit Data Batch Produksi</h1>
            <p class="text-xs text-[#575651] mt-1">Perbarui jadwal masak, menu, atau realisasi porsi matang batch ini</p>
        </div>
        <a href="{{ route('productions.show', $production) }}" class="sl-btn-secondary btn-press self-start sm:self-auto h-9 px-3 rounded-[10px] text-xs font-medium inline-flex items-center gap-1.5 text-[#575651]">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            <span>Kembali</span>
        </a>
    </div>

    <form action="{{ route('productions.update', $production) }}" method="POST" data-reveal class="sl-surface divide-y divide-[#EFECE5]">
        @csrf
        @method('PUT')

        <div class="p-5 sm:p-7 space-y-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">01 &middot; Jadwal &amp; Menu</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Tanggal Masak <span class="text-[#C23030]">*</span></label>
                    <input type="date" name="production_date" value="{{ old('production_date', $production->production_date->format('Y-m-d')) }}" required
                           class="sl-input w-full h-11 md:h-10 px-3 text-xs font-mono tabular-nums">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Menu Hidangan <span class="text-[#C23030]">*</span></label>
                    <select name="menu_id" required class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                        @foreach($menus as $m)
                            <option value="{{ $m->id }}" {{ old('menu_id', $production->menu_id) == $m->id ? 'selected' : '' }}>
                                {{ $m->name }} ({{ $m->packaging_type }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="p-5 sm:p-7 space-y-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">02 &middot; Volume Produksi (Porsi)</p>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Rencana Porsi (Target Awal) <span class="text-[#C23030]">*</span></label>
                    <x-quick-stepper name="planned_portions" :value="old('planned_portions', $production->planned_portions)" :min="1" required />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Realisasi Porsi Matang <span class="text-[#C23030]">*</span></label>
                    <x-quick-stepper name="actual_portions" :value="old('actual_portions', $production->actual_portions)" :min="$production->distributed_portions" required />
                    <p class="font-mono text-[11px] text-[#8C8A82] mt-1.5 tabular-nums">Minimum: {{ $production->distributed_portions }} porsi (sudah terdistribusi)</p>
                </div>
            </div>
        </div>

        <div class="sticky bottom-[84px] lg:bottom-0 z-20 px-5 sm:px-7 py-3.5 bg-white/95 backdrop-blur-md rounded-b-[14px] mbg-sticky-form-bar flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2">
            <a href="{{ route('productions.show', $production) }}" class="sl-btn-secondary btn-press min-h-[44px] sm:min-h-[40px] px-4 inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Batal</a>
            <button type="submit" data-loading-text="Memperbarui..." class="sl-btn-primary btn-press min-h-[44px] sm:min-h-[40px] px-5 text-xs font-semibold rounded-[10px] inline-flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                <span>Perbarui Produksi</span>
            </button>
        </div>
    </form>
</div>
@endsection
