@extends('layouts.app', ['title' => 'Detail Batch Produksi', 'header' => 'Rincian Batch Produksi'])

@section('content')
<div class="space-y-6" x-data="{ dispatchModal: false, kitchenWasteModal: false }" @keydown.escape.window="dispatchModal = false; kitchenWasteModal = false" data-reveal-group>

    <!-- De-Boxed Batch Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">
                <a href="{{ route('productions.index') }}" class="hover:text-[#141413] transition-colors">Produksi</a>
                <span>/</span>
                <span class="text-[#0D5C46] font-semibold">{{ $production->production_date->translatedFormat('l, d F Y') }}</span>
            </div>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">{{ $production->menu->name ?? '-' }}</h1>
            <p class="text-xs text-[#575651] mt-1">
                <strong class="font-semibold text-[#141413]">{{ $production->sppg->name ?? '-' }}</strong>
                <span class="mx-1.5 text-[#D8D4C9]">&middot;</span>
                Kemasan {{ $production->menu->packaging_type ?? '-' }}
            </p>
        </div>

        <div class="flex items-center gap-2 flex-shrink-0">
            @if(Auth::user()->isAdmin() || (Auth::user()->isSppg() && Auth::user()->sppg_id === $production->sppg_id))
            <a href="{{ route('productions.edit', $production) }}" class="sl-btn-secondary btn-press h-10 px-3.5 text-xs font-medium rounded-[10px] inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-[#575651]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                <span>Edit Batch</span>
            </a>
            @endif
            <a href="{{ route('productions.index') }}" class="sl-btn-secondary btn-press h-10 px-3.5 text-xs font-medium rounded-[10px] inline-flex items-center gap-1.5 text-[#575651]">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    <!-- Unified 4-Column Portion Ledger -->
    <div data-reveal class="sl-surface grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 divide-x-0 sm:divide-x divide-[#EFECE5] overflow-hidden">
        <div class="p-4 sm:p-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Target Rencana</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] text-[#141413] font-mono tabular-nums">{{ number_format($production->planned_portions, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-[#8C8A82]">porsi</span></p>
        </div>
        <div class="p-4 sm:p-5 border-l border-[#EFECE5] sm:border-l-0">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Realisasi Matang</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] text-[#0D5C46] font-mono tabular-nums">{{ number_format($production->actual_portions, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-[#8C8A82]">porsi</span></p>
        </div>
        <div class="p-4 sm:p-5 border-t lg:border-t-0 border-[#EFECE5]">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Telah Didistribusikan</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] text-[#141413] font-mono tabular-nums">{{ number_format($production->distributed_portions, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-[#8C8A82]">porsi</span></p>
        </div>
        <div class="p-4 sm:p-5 border-t lg:border-t-0 border-l border-[#EFECE5] lg:border-l-0">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Sisa Belum Dikirim</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] {{ $production->remaining_portions > 0 ? 'text-[#B45309]' : 'text-[#8C8A82]' }} font-mono tabular-nums">{{ number_format($production->remaining_portions, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-[#8C8A82]">porsi</span></p>
        </div>
    </div>

    <!-- Section 1: Alokasi Pengiriman ke Sekolah -->
    <div data-reveal class="sl-surface overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-[#EFECE5] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-[#141413] tracking-[-0.015em]">Alokasi Pengiriman ke Sekolah Sasaran</h2>
                <p class="text-[11px] text-[#8C8A82] mt-0.5">Pengiriman makanan hasil masak batch ini ke sekolah-sekolah penerima</p>
            </div>
            @if(Auth::user()->isAdmin() || (Auth::user()->isSppg() && Auth::user()->sppg_id === $production->sppg_id))
            <button type="button" @click="dispatchModal = true" class="sl-btn-primary btn-press h-9 px-3.5 text-xs font-semibold rounded-[10px] inline-flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Kirim ke Sekolah</span>
            </button>
            @endif
        </div>

        @if($production->distributions->isEmpty())
            <x-empty-state
                title="Belum Ada Alokasi Sekolah"
                description="Belum ada sekolah yang dialokasikan dari batch produksi ini." />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[420px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4">Sekolah Tujuan</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Dikirim</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Diterima</th>
                            <th class="py-3 px-3 whitespace-nowrap">Status</th>
                            <th class="py-3 px-3">Catatan Selisih</th>
                            <th class="py-3 px-3 whitespace-nowrap">Wadah Ulang</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-[#F9F8F5]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($production->distributions as $dist)
                        <tr class="sl-row group {{ session('highlighted_distribution_id') == $dist->id ? 'mbg-row-flash' : '' }}">
                            <td class="py-3.5 px-4">
                                <span class="font-semibold text-[#141413] block">{{ $dist->school->name ?? '-' }}</span>
                                <span class="text-[10.5px] text-[#8C8A82] font-mono tabular-nums">NPSN {{ $dist->school->npsn ?? '-' }} &middot; Kuota {{ $dist->school->student_quota ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono font-semibold text-[#141413] whitespace-nowrap tabular-nums">{{ number_format($dist->sent_portions, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono whitespace-nowrap tabular-nums">
                                @if($dist->received_portions !== null)
                                    <span class="font-semibold text-[#0D5C46]">{{ number_format($dist->received_portions, 0, ',', '.') }}</span>
                                    @if($dist->discrepancy != 0)
                                        <span class="text-[10px] block font-semibold text-[#C23030]">({{ $dist->discrepancy > 0 ? '+'.$dist->discrepancy : $dist->discrepancy }})</span>
                                    @endif
                                @else
                                    <span class="text-[#8C8A82] font-sans italic">Menunggu</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                @if($dist->status === 'Diterima')
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#0D5C46]"><span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>Diterima</span>
                                @elseif($dist->status === 'Dalam Perjalanan')
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#141413]"><span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46] mbg-live-pulse"></span>Dalam Perjalanan</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#8C8A82]"><span class="w-1.5 h-1.5 rounded-full bg-[#B45309]"></span>Dikemas</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 max-w-xs text-[#575651]">{{ $dist->discrepancy_notes ?? '—' }}</td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                @if($dist->packagingWaste)
                                    <span class="font-mono text-[11px] text-[#575651]">{{ $dist->packagingWaste->return_status }}</span>
                                @else
                                    <span class="text-[#8C8A82]">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-white group-hover:bg-[#F9F8F5]">
                                <div class="inline-flex items-center gap-1.5">
                                    @if(Auth::user()->isAdmin() || (Auth::user()->isSppg() && Auth::user()->sppg_id === $production->sppg_id))
                                    @if($dist->status === 'Dikemas')
                                    <form action="{{ route('distributions.updateStatus', $dist) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="Dalam Perjalanan">
                                        <button type="submit" data-loading-text="Kirim..." class="sl-btn-primary btn-press px-2.5 py-1 rounded-lg text-[11px] font-semibold">
                                            Berangkatkan
                                        </button>
                                    </form>
                                    <span class="h-3.5 w-px bg-[#E7E5DE] mx-0.5" aria-hidden="true"></span>
                                    @endif

                                    <form action="{{ route('distributions.destroy', $dist) }}" method="POST"
                                          onsubmit="return window.mbgConfirmForm(event, { title: 'Batalkan Pengiriman Sekolah', message: 'Alokasi pengiriman ke {{ $dist->school->name ?? 'sekolah ini' }} akan dibatalkan.', confirmText: 'Batalkan Pengiriman', tone: 'danger' })"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-press p-1.5 rounded-lg text-[#8C8A82] hover:text-[#C23030] hover:bg-[#FEF2F2] transition-colors" title="Hapus Pengiriman">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Rows -->
            <div class="md:hidden divide-y divide-[#EFECE5]">
                @foreach($production->distributions as $dist)
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h5 class="text-xs font-semibold text-[#141413] truncate">{{ $dist->school->name ?? '-' }}</h5>
                            <p class="font-mono text-[11px] text-[#8C8A82] tabular-nums mt-0.5">Kirim {{ number_format($dist->sent_portions, 0, ',', '.') }} &middot; Terima {{ $dist->received_portions !== null ? number_format($dist->received_portions, 0, ',', '.') : '—' }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-medium whitespace-nowrap {{ $dist->status === 'Diterima' ? 'text-[#0D5C46]' : ($dist->status === 'Dalam Perjalanan' ? 'text-[#141413]' : 'text-[#8C8A82]') }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $dist->status === 'Diterima' ? 'bg-[#0D5C46]' : ($dist->status === 'Dalam Perjalanan' ? 'bg-[#0D5C46] mbg-live-pulse' : 'bg-[#B45309]') }}"></span>
                            <span>{{ $dist->status }}</span>
                        </span>
                    </div>
                    @if(Auth::user()->isAdmin() || (Auth::user()->isSppg() && Auth::user()->sppg_id === $production->sppg_id))
                    <div class="flex items-center gap-2 pt-0.5">
                        @if($dist->status === 'Dikemas')
                        <form action="{{ route('distributions.updateStatus', $dist) }}" method="POST" class="flex-1">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="Dalam Perjalanan">
                            <button type="submit" class="sl-btn-primary btn-press w-full min-h-[42px] rounded-[10px] text-xs font-semibold">Berangkatkan</button>
                        </form>
                        @endif
                        <form action="{{ route('distributions.destroy', $dist) }}" method="POST"
                              onsubmit="return window.mbgConfirmForm(event, { title: 'Batalkan Pengiriman Sekolah', message: 'Alokasi pengiriman ke {{ $dist->school->name ?? 'sekolah ini' }} akan dibatalkan.', confirmText: 'Batalkan', tone: 'danger' })">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Hapus Pengiriman" class="btn-press min-h-[42px] min-w-[42px] inline-flex items-center justify-center rounded-[10px] border border-[#E7E5DE] text-[#C23030] hover:bg-[#FEF2F2]">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                            </button>
                        </form>
                    </div>
                    @endif
                </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Section 2: Sisa Pangan Dapur SPPG -->
    <div data-reveal class="sl-surface overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-[#EFECE5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-[#141413] tracking-[-0.015em]">Sisa Pangan Dapur SPPG (Kitchen Waste)</h2>
                <p class="text-[11px] text-[#8C8A82] mt-0.5">Limbah sisa bahan atau kelebihan porsi masak yang tidak dikirim</p>
            </div>
            @if(Auth::user()->isAdmin() || (Auth::user()->isSppg() && Auth::user()->sppg_id === $production->sppg_id))
            <button type="button" @click="kitchenWasteModal = true" class="sl-btn-secondary btn-press h-9 px-3.5 text-xs font-medium rounded-[10px] inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-[#C23030]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Catat Sisa Dapur</span>
            </button>
            @endif
        </div>

        @if($production->foodWastes->isEmpty())
            <x-empty-state
                title="Tidak Ada Sisa Pangan Dapur"
                description="Tidak ada sisa pangan yang dicatat dari dapur SPPG untuk batch ini." />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[420px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4 whitespace-nowrap">Tanggal</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Terbuang</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Bobot</th>
                            <th class="py-3 px-3 whitespace-nowrap">Penyebab</th>
                            <th class="py-3 px-3">Keterangan Dapur</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap">Pencatat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($production->foodWastes as $fw)
                        <tr class="sl-row">
                            <td class="py-3.5 px-4 font-mono font-medium text-[#141413] whitespace-nowrap tabular-nums">{{ $fw->waste_date->format('d/m/Y') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono font-semibold text-[#C23030] whitespace-nowrap tabular-nums">{{ $fw->wasted_portions }} porsi</td>
                            <td class="py-3.5 px-3 text-right font-mono font-medium text-[#141413] whitespace-nowrap tabular-nums">{{ $fw->wasted_weight_kg }} kg</td>
                            <td class="py-3.5 px-3 whitespace-nowrap text-[#575651] font-medium">{{ $fw->cause_category }}</td>
                            <td class="py-3.5 px-3 text-[#575651] max-w-sm">{{ $fw->notes ?? '—' }}</td>
                            <td class="py-3.5 px-4 text-right text-[#8C8A82] whitespace-nowrap">{{ $fw->recordedByUser->name ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-[#EFECE5]">
                @foreach($production->foodWastes as $fw)
                <div class="p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-medium text-[#141413] tabular-nums">{{ $fw->waste_date->format('d/m/Y') }}</span>
                        <span class="text-[11px] font-medium text-[#575651]">{{ $fw->cause_category }}</span>
                    </div>
                    <p class="font-mono text-xs font-semibold text-[#C23030] tabular-nums">{{ $fw->wasted_portions }} porsi &middot; {{ $fw->wasted_weight_kg }} kg</p>
                    <p class="text-[11px] text-[#575651]">{{ $fw->notes ?? 'Tidak ada keterangan tambahan.' }}</p>
                </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Modal 1: Dispatch to School -->
    <div x-show="dispatchModal"
         x-cloak
         x-transition:enter="transition ease-out duration-180"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-140"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[70] overflow-y-auto flex items-end sm:items-center justify-center p-0 sm:p-4 bg-[#141413]/55 backdrop-blur-[3px]"
         role="dialog"
         aria-modal="true">
        <div x-show="dispatchModal"
             x-transition:enter="mbg-sheet-transition"
             x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
             @click.away="dispatchModal = false"
             class="mbg-sheet-transition bg-white rounded-t-[20px] sm:rounded-[16px] max-w-md w-full p-5 sm:p-6 border border-[#E7E5DE] shadow-2xl">
            <div class="flex items-start justify-between pb-4 mb-4 border-b border-[#EFECE5]">
                <div>
                    <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Alokasi Batch</p>
                    <h3 class="text-base font-semibold tracking-[-0.02em] text-[#141413] mt-0.5">Kirim ke Sekolah</h3>
                </div>
                <button type="button" @click="dispatchModal = false" aria-label="Tutup modal" class="w-8 h-8 flex items-center justify-center rounded-lg text-[#8C8A82] hover:text-[#141413] hover:bg-[#F3F2EE]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('distributions.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="production_id" value="{{ $production->id }}">

                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Sekolah Tujuan <span class="text-[#C23030]">*</span></label>
                    <select name="school_id" required class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                        <option value="">Pilih sekolah sasaran...</option>
                        @foreach($schools as $sch)
                            <option value="{{ $sch->id }}">{{ $sch->name }} (Kuota {{ $sch->student_quota }} siswa)</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Jumlah Porsi Dikirim <span class="text-[#C23030]">*</span></label>
                    <x-quick-stepper name="sent_portions" :value="min(400, max(1, $production->remaining_portions))" :min="1" :max="$production->remaining_portions" required />
                    <p class="font-mono text-[11px] text-[#8C8A82] mt-1.5 tabular-nums">Sisa tersedia: <strong class="text-[#141413]">{{ $production->remaining_portions }} porsi</strong></p>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2 pt-4 border-t border-[#EFECE5]">
                    <button type="button" @click="dispatchModal = false" class="sl-btn-secondary btn-press h-11 md:h-10 px-4 rounded-[10px] text-xs font-medium">Batal</button>
                    <button type="submit" class="sl-btn-primary btn-press h-11 md:h-10 px-4 rounded-[10px] text-xs font-semibold">Simpan &amp; Kemas</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Record Kitchen Waste -->
    <div x-show="kitchenWasteModal"
         x-cloak
         x-transition:enter="transition ease-out duration-180"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-140"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[70] overflow-y-auto flex items-end sm:items-center justify-center p-0 sm:p-4 bg-[#141413]/55 backdrop-blur-[3px]"
         role="dialog"
         aria-modal="true">
        <div x-show="kitchenWasteModal"
             x-transition:enter="mbg-sheet-transition"
             x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
             @click.away="kitchenWasteModal = false"
             class="mbg-sheet-transition bg-white rounded-t-[20px] sm:rounded-[16px] max-w-md w-full p-5 sm:p-6 border border-[#E7E5DE] shadow-2xl">
            <div class="flex items-start justify-between pb-4 mb-4 border-b border-[#EFECE5]">
                <div>
                    <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#C23030]">Kitchen Waste</p>
                    <h3 class="text-base font-semibold tracking-[-0.02em] text-[#141413] mt-0.5">Catat Sisa Dapur SPPG</h3>
                </div>
                <button type="button" @click="kitchenWasteModal = false" aria-label="Tutup modal" class="w-8 h-8 flex items-center justify-center rounded-lg text-[#8C8A82] hover:text-[#141413] hover:bg-[#F3F2EE]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('food-wastes.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="source_type" value="sppg">
                <input type="hidden" name="production_id" value="{{ $production->id }}">
                <input type="hidden" name="waste_date" value="{{ $production->production_date->format('Y-m-d') }}">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#141413] mb-1.5">Porsi Terbuang <span class="text-[#C23030]">*</span></label>
                        <input type="number" name="wasted_portions" min="1" required placeholder="0" class="sl-input w-full h-11 md:h-10 px-3 text-xs font-mono tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#141413] mb-1.5">Berat (Kg) <span class="text-[#C23030]">*</span></label>
                        <input type="number" step="0.01" name="wasted_weight_kg" min="0.01" required placeholder="0.00" class="sl-input w-full h-11 md:h-10 px-3 text-xs font-mono tabular-nums">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Kategori Penyebab <span class="text-[#C23030]">*</span></label>
                    <select name="cause_category" required class="sl-input w-full h-11 md:h-10 px-3 text-xs">
                        <option value="Porsi Berlebih">Porsi Berlebih</option>
                        <option value="Kualitas/Basi">Kualitas/Basi / Gosong</option>
                        <option value="Lainnya">Lainnya (Sisa Dasar Panci/Tumpah)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#141413] mb-1.5">Keterangan Tambahan</label>
                    <textarea name="notes" rows="2" placeholder="Catatan insiden sisa masakan..." class="sl-input w-full px-3 py-2.5 text-xs"></textarea>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2 pt-4 border-t border-[#EFECE5]">
                    <button type="button" @click="kitchenWasteModal = false" class="sl-btn-secondary btn-press h-11 md:h-10 px-4 rounded-[10px] text-xs font-medium">Batal</button>
                    <button type="submit" class="btn-press h-11 md:h-10 px-4 bg-[#C23030] hover:bg-[#A62626] text-white text-xs font-semibold rounded-[10px] transition-colors">Simpan Sisa Dapur</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
