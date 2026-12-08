@extends('layouts.app', ['title' => 'Sisa Pangan', 'header' => 'Log Sisa Pangan (Food Waste)'])

@section('content')
@php
    $currentSort = $sort ?? 'waste_date';
    $currentDir = $direction ?? 'desc';
    $toggleDir = fn ($col) => ($currentSort === $col && $currentDir === 'desc') ? 'asc' : 'desc';
    $sortUrl = fn ($col) => request()->fullUrlWithQuery(['sort' => $col, 'direction' => $toggleDir($col)]);
@endphp

<div class="space-y-6"
     x-data="{ photoModal: false, photoZoomed: false, activePhotoLoaded: false, activePhotoUrl: '', activePhotoTitle: '', activePhotoCause: '', activePhotoNotes: '' }"
     @keydown.escape.window="photoModal = false"
     data-reveal-group>

    <!-- De-Boxed Header + Inline Filters -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div>
            <p class="font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">Limbah &middot; Audit Pangan</p>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Log Timbulan Sisa Pangan</h1>
            <p class="text-xs text-[#575651] mt-1">Dokumentasi sisa makanan dari dapur SPPG dan piring siswa beserta bukti foto</p>
        </div>

        <form method="GET" action="{{ route('food-wastes.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:flex items-center gap-2 w-full lg:w-auto">
            @if(request('high_waste'))<input type="hidden" name="high_waste" value="1">@endif
            @if(request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}"><input type="hidden" name="direction" value="{{ request('direction') }}">@endif

            <select name="source_type" onchange="this.form.submit()" class="sl-input w-full lg:w-auto h-10 px-3 text-xs">
                <option value="">Semua Sumber</option>
                <option value="sppg" {{ request('source_type') === 'sppg' ? 'selected' : '' }}>Dapur SPPG</option>
                <option value="school" {{ request('source_type') === 'school' ? 'selected' : '' }}>Sekolah (Siswa)</option>
            </select>

            <select name="cause_category" onchange="this.form.submit()" class="sl-input w-full lg:w-auto h-10 px-3 text-xs">
                <option value="">Semua Penyebab</option>
                <option value="Porsi Berlebih" {{ request('cause_category') === 'Porsi Berlebih' ? 'selected' : '' }}>Porsi Berlebih</option>
                <option value="Kurang Diminati Siswa" {{ request('cause_category') === 'Kurang Diminati Siswa' ? 'selected' : '' }}>Kurang Diminati Siswa</option>
                <option value="Terlambat Distribusi" {{ request('cause_category') === 'Terlambat Distribusi' ? 'selected' : '' }}>Terlambat Distribusi</option>
                <option value="Kualitas/Basi" {{ request('cause_category') === 'Kualitas/Basi' ? 'selected' : '' }}>Kualitas / Basi</option>
                <option value="Lainnya" {{ request('cause_category') === 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
            </select>

            <a href="{{ route('food-wastes.create') }}" class="sl-btn-primary btn-press sm:col-span-2 lg:col-span-1 h-10 inline-flex items-center justify-center gap-1.5 px-4 text-xs font-semibold rounded-[10px] whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Catat Sisa Pangan</span>
            </a>
        </form>
    </div>

    <!-- Physical Segmented Chips -->
    <div data-reveal class="flex items-center justify-between gap-3 flex-wrap">
        <div x-data="mbgSlidingPill({ key: 'food-waste-chips' })"
             data-sliding-tabs
             data-sliding-key="food-waste-chips"
             class="mbg-sliding-track inline-flex items-center gap-0.5 bg-[#F3F2EE] p-1 rounded-[10px] border border-[#E7E5DE] text-xs font-medium overflow-x-auto no-scrollbar max-w-full">
            <div x-ref="pill" data-sliding-pill :style="pillStyle()" class="mbg-sliding-pill bg-white rounded-[7px]" aria-hidden="true"></div>

            <a href="{{ route('food-wastes.index', array_filter(['sort' => request('sort'), 'direction' => request('direction')])) }}"
               data-sliding-item data-active="{{ !request('source_type') && !request('high_waste') ? 'true' : 'false' }}"
               class="mbg-sliding-item btn-press min-h-[32px] inline-flex items-center px-3 rounded-[7px] whitespace-nowrap transition-colors {{ !request('source_type') && !request('high_waste') ? 'text-[#141413] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                Semua
            </a>
            <a href="{{ route('food-wastes.index', array_filter(['source_type' => 'sppg', 'sort' => request('sort'), 'direction' => request('direction')])) }}"
               data-sliding-item data-active="{{ request('source_type') === 'sppg' && !request('high_waste') ? 'true' : 'false' }}"
               class="mbg-sliding-item btn-press min-h-[32px] inline-flex items-center px-3 rounded-[7px] whitespace-nowrap transition-colors {{ request('source_type') === 'sppg' && !request('high_waste') ? 'text-[#141413] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                Dapur SPPG
            </a>
            <a href="{{ route('food-wastes.index', array_filter(['source_type' => 'school', 'sort' => request('sort'), 'direction' => request('direction')])) }}"
               data-sliding-item data-active="{{ request('source_type') === 'school' && !request('high_waste') ? 'true' : 'false' }}"
               class="mbg-sliding-item btn-press min-h-[32px] inline-flex items-center px-3 rounded-[7px] whitespace-nowrap transition-colors {{ request('source_type') === 'school' && !request('high_waste') ? 'text-[#141413] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                Sekolah
            </a>
            <a href="{{ route('food-wastes.index', array_filter(['high_waste' => 1, 'sort' => request('sort'), 'direction' => request('direction')])) }}"
               data-sliding-item data-active="{{ request('high_waste') ? 'true' : 'false' }}"
               class="mbg-sliding-item btn-press min-h-[32px] inline-flex items-center gap-1.5 px-3 rounded-[7px] whitespace-nowrap transition-colors {{ request('high_waste') ? 'text-[#C23030] font-semibold' : 'text-[#575651] hover:text-[#C23030]' }}">
                <span class="w-1.5 h-1.5 rounded-full bg-[#C23030]"></span>
                <span>Waste Tinggi (&gt; 5%)</span>
            </a>
        </div>
        <span class="font-mono text-[11px] text-[#8C8A82] tabular-nums">{{ $foodWastes->total() }} entri</span>
    </div>

    <!-- Hairline Food Waste Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        @if($foodWastes->isEmpty())
            <x-empty-state
                title="Tidak Ada Catatan Sisa Pangan"
                description="Tidak ditemukan catatan sisa pangan yang sesuai dengan filter yang dipilih."
                :resetUrl="(request('source_type') || request('cause_category') || request('high_waste')) ? route('food-wastes.index') : null"
                :actionUrl="route('food-wastes.create')"
                actionLabel="Catat Sisa Pangan" />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[540px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4 whitespace-nowrap"><a href="{{ $sortUrl('waste_date') }}" class="hover:text-[#141413]">Tanggal</a></th>
                            <th class="py-3 px-3.5 whitespace-nowrap">Lokasi &amp; Sumber</th>
                            <th class="py-3 px-3.5">Menu &amp; Catatan</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap"><a href="{{ $sortUrl('wasted_portions') }}" class="hover:text-[#141413]">Porsi</a></th>
                            <th class="py-3 px-3 text-right whitespace-nowrap"><a href="{{ $sortUrl('wasted_weight_kg') }}" class="hover:text-[#141413]">Bobot (Kg)</a></th>
                            <th class="py-3 px-3.5 whitespace-nowrap">Penyebab Sisa</th>
                            <th class="py-3 px-3 text-center whitespace-nowrap">Bukti</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-[#F9F8F5]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($foodWastes as $fw)
                        @php $menuName = $fw->production->menu->name ?? $fw->distribution->production->menu->name ?? '-'; @endphp
                        <tr class="sl-row group">
                            <td class="py-3.5 px-4 whitespace-nowrap tabular-nums">
                                <span class="font-mono font-medium text-[#141413] block">{{ $fw->waste_date->format('d/m/Y') }}</span>
                                <span class="text-[10.5px] text-[#8C8A82]">{{ $fw->recordedByUser->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 max-w-[200px]">
                                <span class="font-mono text-[10px] uppercase tracking-wider {{ $fw->source_type === 'sppg' ? 'text-blue-700' : 'text-[#0D5C46]' }}">
                                    {{ $fw->source_type === 'sppg' ? 'SPPG' : 'Sekolah' }}
                                </span>
                                <span class="text-xs font-semibold text-[#141413] block truncate">
                                    {{ $fw->source_type === 'sppg' ? ($fw->production->sppg->name ?? '-') : ($fw->distribution->school->name ?? '-') }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3.5 max-w-[220px]">
                                <span class="font-medium text-[#141413] block truncate">{{ $menuName }}</span>
                                @if($fw->notes)<span class="text-[11px] text-[#8C8A82] block truncate">"{{ $fw->notes }}"</span>@endif
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono font-semibold text-[#C23030] whitespace-nowrap tabular-nums">{{ number_format($fw->wasted_portions, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono text-[#141413] whitespace-nowrap tabular-nums">{{ number_format($fw->wasted_weight_kg, 2, ',', '.') }}</td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#575651]">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $fw->cause_category === 'Kualitas/Basi' ? 'bg-[#C23030]' : ($fw->cause_category === 'Porsi Berlebih' ? 'bg-[#B45309]' : 'bg-[#8C8A82]') }}"></span>
                                    <span>{{ $fw->cause_category }}</span>
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                @if($fw->evidence_photo)
                                    <button type="button"
                                            @click="activePhotoLoaded = false; activePhotoUrl = '{{ asset('storage/' . $fw->evidence_photo) }}'; activePhotoTitle = 'Bukti Sisa Pangan #{{ $fw->id }} ({{ $fw->waste_date->format('d/m/Y') }})'; activePhotoCause = '{{ $fw->cause_category }}'; activePhotoNotes = @js($fw->notes ?? 'Tidak ada catatan tambahan.'); photoZoomed = false; photoModal = true"
                                            class="sl-btn-secondary btn-press px-2.5 py-1 rounded-lg text-[11px] font-medium text-[#0D5C46]">
                                        Lihat Foto
                                    </button>
                                @else
                                    <span class="text-[11px] font-mono text-[#8C8A82]">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-white group-hover:bg-[#F9F8F5]">
                                @if(Auth::user()->isAdmin() || Auth::id() === $fw->recorded_by)
                                <form action="{{ route('food-wastes.destroy', $fw) }}" method="POST"
                                      onsubmit="return window.mbgConfirmForm(event, { title: 'Hapus Catatan Sisa Pangan', message: 'Data timbulan sisa pangan beserta foto bukti terkait akan dihapus permanen. Lanjutkan?', confirmText: 'Hapus Catatan', tone: 'danger' })"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-press p-1.5 text-[#C23030] hover:bg-red-50 rounded-lg transition-colors" title="Hapus Data">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Rows -->
            <div class="md:hidden divide-y divide-[#EFECE5]">
                @foreach($foodWastes as $fw)
                @php
                    $locationLabel = $fw->source_type === 'sppg' ? ($fw->production->sppg->name ?? '-') : ($fw->distribution->school->name ?? '-');
                    $menuName = $fw->production->menu->name ?? $fw->distribution->production->menu->name ?? '-';
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[10.5px] font-mono text-[#8C8A82] tabular-nums">{{ $fw->waste_date->format('d/m/Y') }} &middot; {{ $fw->source_type === 'sppg' ? 'SPPG' : 'Sekolah' }}</span>
                            <h4 class="text-sm font-semibold text-[#141413] truncate mt-0.5">{{ $locationLabel }}</h4>
                            <p class="text-[11px] text-[#575651] truncate">{{ $menuName }}</p>
                        </div>
                        <span class="text-[11px] font-medium text-[#575651] whitespace-nowrap">{{ $fw->cause_category }}</span>
                    </div>

                    <div class="grid grid-cols-2 divide-x divide-[#E7E5DE] rounded-xl bg-[#F9F8F5] border border-[#E7E5DE] py-2 text-[11px] font-mono tabular-nums">
                        <div class="px-3"><span class="text-[10px] text-[#8C8A82] font-sans block">Porsi Sisa</span><strong class="font-semibold text-[#C23030]">{{ number_format($fw->wasted_portions, 0, ',', '.') }} porsi</strong></div>
                        <div class="px-3"><span class="text-[10px] text-[#8C8A82] font-sans block">Bobot</span><strong class="font-semibold text-[#141413]">{{ number_format($fw->wasted_weight_kg, 2, ',', '.') }} kg</strong></div>
                    </div>

                    <div class="flex items-center gap-2">
                        @if($fw->evidence_photo)
                        <button type="button"
                                @click="activePhotoLoaded = false; activePhotoUrl = '{{ asset('storage/' . $fw->evidence_photo) }}'; activePhotoTitle = 'Bukti Sisa Pangan #{{ $fw->id }} ({{ $fw->waste_date->format('d/m/Y') }})'; activePhotoCause = '{{ $fw->cause_category }}'; activePhotoNotes = @js($fw->notes ?? 'Tidak ada catatan tambahan.'); photoZoomed = false; photoModal = true"
                                class="sl-btn-secondary btn-press flex-1 min-h-[44px] rounded-[10px] text-xs font-medium text-[#0D5C46]">
                            Lihat Foto Bukti
                        </button>
                        @endif
                        @if(Auth::user()->isAdmin() || Auth::id() === $fw->recorded_by)
                        <form action="{{ route('food-wastes.destroy', $fw) }}" method="POST"
                              onsubmit="return window.mbgConfirmForm(event, { title: 'Hapus Catatan Sisa Pangan', message: 'Data ini akan dihapus permanen. Lanjutkan?', confirmText: 'Hapus', tone: 'danger' })"
                              class="{{ $fw->evidence_photo ? '' : 'flex-1' }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-press min-h-[44px] px-4 w-full inline-flex items-center justify-center gap-1.5 rounded-[10px] bg-red-50/70 border border-red-200/80 text-[#C23030] text-xs font-medium">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                @if(!$fw->evidence_photo)<span>Hapus Catatan</span>@endif
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>

            @if($foodWastes->hasPages())
            <div class="px-4 py-3.5 border-t border-[#EFECE5]">{{ $foodWastes->links() }}</div>
            @endif
        @endif
    </div>

    <!-- Evidence Photo Lightbox -->
    <div x-show="photoModal" x-cloak
         x-transition:enter="transition ease-out duration-180" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-140" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[80] overflow-y-auto flex items-end sm:items-center justify-center p-0 sm:p-4 bg-[#141413]/75 backdrop-blur-xs"
         role="dialog" aria-modal="true">
        <div x-show="photoModal"
             x-transition:enter="mbg-sheet-transition" x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
             @click.away="photoModal = false"
             class="mbg-sheet-transition bg-white rounded-t-[22px] sm:rounded-2xl max-w-2xl w-full overflow-hidden shadow-2xl border border-[#E7E5DE]">
            <div class="p-4 border-b border-[#EFECE5] flex items-center justify-between bg-[#F9F8F5]">
                <div>
                    <h4 class="text-xs font-semibold text-[#141413]" x-text="activePhotoTitle">Pratinjau Foto Bukti</h4>
                    <span class="text-[11px] font-mono text-[#8C8A82]" x-text="'Penyebab: ' + activePhotoCause"></span>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="photoZoomed = !photoZoomed" class="sl-btn-secondary btn-press h-8 px-3 rounded-lg text-[11px] font-medium">
                        <span x-text="photoZoomed ? 'Perkecil' : 'Perbesar'"></span>
                    </button>
                    <button type="button" @click="photoModal = false" aria-label="Tutup lightbox" class="w-8 h-8 flex items-center justify-center rounded-lg text-[#8C8A82] hover:text-[#141413] hover:bg-[#EFECE5]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="relative p-4 bg-[#141413] flex items-center justify-center overflow-auto min-h-[220px] max-h-[28rem]">
                <div x-show="!activePhotoLoaded" x-cloak class="w-full h-56 rounded-lg bg-white/10 animate-pulse" aria-hidden="true"></div>
                <img :src="activePhotoUrl" alt="Foto Bukti Sisa Pangan" loading="lazy" decoding="async"
                     x-on:load="activePhotoLoaded = true" x-on:error="activePhotoLoaded = true"
                     @click="photoZoomed = !photoZoomed"
                     :class="[activePhotoLoaded ? 'is-loaded' : '', photoZoomed ? 'scale-150 cursor-zoom-out' : 'max-h-96 cursor-zoom-in']"
                     class="mbg-blur-up mbg-sheet-transition w-auto object-contain rounded-lg origin-center">
            </div>
            <div class="p-4 pb-safe bg-[#F9F8F5] border-t border-[#EFECE5] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <p class="text-xs text-[#575651]" x-text="activePhotoNotes"></p>
                <button type="button" @click="photoModal = false" class="sl-btn-secondary btn-press h-9 px-4 text-xs font-medium rounded-lg self-end">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection
