@extends('layouts.app', ['title' => 'Catat Sisa Pangan', 'header' => 'Pencatatan Sisa Pangan'])

@section('content')
<div class="max-w-2xl mx-auto space-y-5" x-data="{ sourceType: '{{ old('source_type', $sourceType) }}' }" data-reveal-group>

    <!-- De-Boxed Studio Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-[#EFECE5]">
        <div>
            <div class="flex items-center gap-2 font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">
                <a href="{{ route('food-wastes.index') }}" class="hover:text-[#141413] transition-colors">Sisa Pangan</a>
                <span>/</span>
                <span class="text-[#C23030] font-semibold">Laporan Baru</span>
            </div>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Catat Sisa Makanan</h1>
            <p class="text-xs text-[#575651] mt-1">Dokumentasikan volume sisa pangan, faktor penyebab, serta foto bukti lapangan</p>
        </div>
        <a href="{{ route('food-wastes.index') }}" class="sl-btn-secondary btn-press self-start sm:self-auto h-9 px-3 rounded-[10px] text-xs font-medium inline-flex items-center gap-1.5 text-[#575651]">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            <span>Kembali</span>
        </a>
    </div>

    <form action="{{ route('food-wastes.store') }}" method="POST" enctype="multipart/form-data" data-reveal class="sl-surface divide-y divide-[#EFECE5]">
        @csrf

        <!-- Section 01: Source & Reference -->
        <div class="p-5 sm:p-7 space-y-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">01 &middot; Sumber &amp; Referensi Pengiriman</p>

            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-2">Lokasi Sumber Sisa Makanan <span class="text-[#C23030]">*</span></label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <label class="btn-press flex items-start gap-3 p-3.5 rounded-[12px] border cursor-pointer transition-all"
                           :class="sourceType === 'school' ? 'bg-[#EDF5F1]/70 border-[#0D5C46] ring-1 ring-[#0D5C46]/20' : 'bg-[#F9F8F5] border-[#E7E5DE] hover:border-[#D8D4C9]'">
                        <input type="radio" name="source_type" value="school" x-model="sourceType" class="mt-0.5 w-4 h-4 accent-[#0D5C46]">
                        <div class="min-w-0">
                            <span class="block text-xs font-semibold text-[#141413]">Sekolah (Sisa Piring Siswa)</span>
                            <span class="block text-[11px] text-[#575651] mt-0.5">Dicatat seusai jadwal makan siang siswa</span>
                        </div>
                    </label>

                    @if(Auth::user()->isAdmin() || Auth::user()->isSppg())
                    <label class="btn-press flex items-start gap-3 p-3.5 rounded-[12px] border cursor-pointer transition-all"
                           :class="sourceType === 'sppg' ? 'bg-[#F3F2EE] border-[#141413] ring-1 ring-[#141413]/15' : 'bg-[#F9F8F5] border-[#E7E5DE] hover:border-[#D8D4C9]'">
                        <input type="radio" name="source_type" value="sppg" x-model="sourceType" class="mt-0.5 w-4 h-4 accent-[#141413]">
                        <div class="min-w-0">
                            <span class="block text-xs font-semibold text-[#141413]">Dapur SPPG (Kitchen Waste)</span>
                            <span class="block text-[11px] text-[#575651] mt-0.5">Sisa olahan masak atau kelebihan porsi</span>
                        </div>
                    </label>
                    @endif
                </div>
            </div>

            <!-- Linked Production (SPPG) -->
            <div x-show="sourceType === 'sppg'" x-cloak x-transition class="p-4 rounded-[12px] bg-[#F9F8F5] border border-[#E7E5DE]">
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Batch Produksi Terkait <span class="text-[#C23030]">*</span></label>
                <select name="production_id" class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                    <option value="">Pilih batch masak SPPG...</option>
                    @foreach($productions as $p)
                        <option value="{{ $p->id }}" {{ old('production_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->production_date->format('d/m/Y') }} &mdash; {{ $p->sppg->name }} &mdash; {{ $p->menu->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Linked Distribution (School) -->
            <div x-show="sourceType === 'school'" x-cloak x-transition class="p-4 rounded-[12px] bg-[#F9F8F5] border border-[#E7E5DE]">
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Pengiriman Makanan Diterima <span class="text-[#C23030]">*</span></label>
                <select name="distribution_id" class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                    <option value="">Pilih distribusi makanan...</option>
                    @foreach($distributions as $d)
                        <option value="{{ $d->id }}" {{ (old('distribution_id', $selectedDistId) == $d->id) ? 'selected' : '' }}>
                            {{ $d->created_at->format('d/m/Y') }} &mdash; {{ $d->school->name }} &mdash; {{ $d->production->menu->name ?? '-' }} ({{ $d->received_portions ?? $d->sent_portions }} porsi)
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Section 02: Measurements & Cause -->
        <div class="p-5 sm:p-7 space-y-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">02 &middot; Pengukuran &amp; Faktor Penyebab</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Tanggal Pencatatan <span class="text-[#C23030]">*</span></label>
                    <input type="date" name="waste_date" value="{{ old('waste_date', date('Y-m-d')) }}" required
                           class="sl-input w-full h-11 md:h-10 px-3 text-xs font-mono tabular-nums">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Berat Timbangan (Kg) <span class="text-[#C23030]">*</span></label>
                    <input type="number" step="0.01" name="wasted_weight_kg" value="{{ old('wasted_weight_kg') }}" min="0.01" required placeholder="Contoh: 3.50"
                           class="sl-input w-full h-11 md:h-10 px-3 text-xs font-mono tabular-nums">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Estimasi Porsi Terbuang <span class="text-[#C23030]">*</span></label>
                    <x-quick-stepper name="wasted_portions" :value="old('wasted_portions', '')" :min="1" required placeholder="Contoh: 15" />
                    <p class="text-[11px] text-[#8C8A82] mt-1.5">Gunakan tombol +/- untuk penyesuaian cepat jumlah porsi sisa</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Kategori Penyebab Sisa Pangan <span class="text-[#C23030]">*</span></label>
                <select name="cause_category" required class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                    <option value="">Pilih faktor penyebab utama...</option>
                    <option value="Porsi Berlebih" {{ old('cause_category') == 'Porsi Berlebih' ? 'selected' : '' }}>Porsi Berlebih (Porsi anak terlalu banyak / kelebihan porsi)</option>
                    <option value="Kurang Diminati Siswa" {{ old('cause_category') == 'Kurang Diminati Siswa' ? 'selected' : '' }}>Kurang Diminati Siswa (Rasa, sayur tertentu, atau preferensi anak)</option>
                    <option value="Terlambat Distribusi" {{ old('cause_category') == 'Terlambat Distribusi' ? 'selected' : '' }}>Terlambat Distribusi (Tiba melewati jam istirahat makan)</option>
                    <option value="Kualitas/Basi" {{ old('cause_category') == 'Kualitas/Basi' ? 'selected' : '' }}>Kualitas/Basi (Aroma kurang sedap, asam, atau rusak di jalan)</option>
                    <option value="Lainnya" {{ old('cause_category') == 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#141413] mb-1.5">Temuan Lapangan (Opsional)</label>
                <textarea name="notes" rows="2" placeholder="Contoh: Lauk sayur buncis banyak tersisa pada siswa kelas 1 dan 2..."
                          class="sl-input w-full px-3.5 py-2.5 text-xs">{{ old('notes') }}</textarea>
            </div>
        </div>

        <!-- Section 03: Evidence Photo (Camera + Gallery Dropzone) -->
        <div class="p-5 sm:p-7 space-y-3" x-data="mbgPhotoDropzone()">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">03 &middot; Dokumentasi Foto Bukti</p>

            <div @dragover.prevent="isDragging = true"
                 @dragleave.prevent="isDragging = false"
                 @drop.prevent="handleDrop($event)"
                 :class="isDragging ? 'border-[#0D5C46] bg-[#EDF5F1]/60' : 'border-[#D8D4C9] bg-[#F9F8F5] hover:border-[#8C8A82]'"
                 class="rounded-[12px] border border-dashed p-5 transition-colors">

                <input x-ref="fileInput"
                       type="file"
                       name="evidence_photo"
                       accept="image/*"
                       @change="handleFileChange($event)"
                       class="sr-only"
                       id="evidence_photo_input">

                <input x-ref="cameraInput"
                       type="file"
                       accept="image/*"
                       capture="environment"
                       @change="handleCameraChange($event)"
                       class="sr-only"
                       id="evidence_camera_input">

                <!-- Empty Prompt State -->
                <div x-show="!photoPreview" class="flex flex-col items-center text-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-white border border-[#E7E5DE] flex items-center justify-center text-[#575651]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/>
                        </svg>
                    </div>
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-2 w-full sm:w-auto">
                        <label for="evidence_camera_input" class="sl-btn-ink btn-press w-full sm:w-auto inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-[10px] text-xs font-semibold cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                            <span>Ambil Foto Kamera</span>
                        </label>
                        <label for="evidence_photo_input" class="sl-btn-secondary btn-press w-full sm:w-auto inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-[10px] text-xs font-medium cursor-pointer">
                            <svg class="w-4 h-4 text-[#575651]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                            <span>Pilih dari Galeri</span>
                        </label>
                    </div>
                    <p class="font-mono text-[10.5px] text-[#8C8A82]">Seret &amp; lepas foto di area ini &middot; PNG, JPG, WEBP maks. 5 MB</p>
                </div>

                <!-- Instant Image Preview -->
                <div x-show="photoPreview" x-cloak class="flex flex-col sm:flex-row items-center gap-4">
                    <div class="relative w-full sm:w-36 h-40 sm:h-28 rounded-[10px] overflow-hidden border border-[#E7E5DE] flex-shrink-0 bg-[#EFECE5]">
                        <div x-show="!previewLoaded" class="absolute inset-0 skeleton-shimmer" aria-hidden="true"></div>
                        <img :src="photoPreview"
                             alt="Pratinjau foto bukti sisa pangan"
                             x-on:load="previewLoaded = true"
                             x-on:error="previewLoaded = true"
                             :class="previewLoaded ? 'is-loaded' : ''"
                             class="mbg-blur-up w-full h-full object-cover">
                    </div>
                    <div class="flex-1 min-w-0 w-full text-center sm:text-left">
                        <p class="text-xs font-semibold text-[#141413] truncate" x-text="fileName"></p>
                        <p class="font-mono text-[11px] text-[#8C8A82] tabular-nums mt-0.5" x-text="'Ukuran ' + fileSizeLabel"></p>
                        <div class="mt-3 flex flex-wrap items-center justify-center sm:justify-start gap-2">
                            <label for="evidence_camera_input" class="sl-btn-secondary btn-press min-h-[38px] px-3 inline-flex items-center rounded-lg text-xs font-medium cursor-pointer">Foto Ulang</label>
                            <label for="evidence_photo_input" class="sl-btn-secondary btn-press min-h-[38px] px-3 inline-flex items-center rounded-lg text-xs font-medium cursor-pointer">Ganti File</label>
                            <button type="button" @click="clearFile()" class="btn-press min-h-[38px] px-3 inline-flex items-center gap-1 rounded-lg border border-[#E7E5DE] text-xs font-medium text-[#C23030] hover:bg-[#FEF2F2]">Hapus</button>
                        </div>
                    </div>
                </div>
            </div>

            <p x-show="errorMessage" x-cloak class="text-[11px] font-medium text-[#C23030] animate-shake-x" x-text="errorMessage"></p>
        </div>

        <!-- Sticky Action Bar -->
        <div class="sticky bottom-[84px] lg:bottom-0 z-20 px-5 sm:px-7 py-3.5 bg-white/95 backdrop-blur-md rounded-b-[14px] mbg-sticky-form-bar flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2">
            <a href="{{ route('food-wastes.index') }}" class="sl-btn-secondary btn-press min-h-[44px] sm:min-h-[40px] px-4 inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Batal</a>
            <button type="submit" data-loading-text="Menyimpan..." class="sl-btn-primary btn-press min-h-[44px] sm:min-h-[40px] px-5 text-xs font-semibold rounded-[10px] inline-flex items-center justify-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                <span>Simpan Catatan Sisa Pangan</span>
            </button>
        </div>
    </form>
</div>
@endsection
