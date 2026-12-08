@extends('layouts.app', ['title' => 'Konfirmasi Penerimaan', 'header' => 'Konfirmasi Penerimaan Sekolah'])

@section('content')
<div class="space-y-6" x-data="{ confirmModal: false, activeDist: null, sentPortions: 0, receivedPortions: 0, adjustReceived(delta) { this.receivedPortions = Math.max(0, Math.min(this.sentPortions, Number(this.receivedPortions || 0) + delta)); } }" @keydown.escape.window="confirmModal = false" data-reveal-group>

    <!-- De-Boxed Header + Sliding Segmented Tabs -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div>
            <p class="font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">Operasional &middot; Sekolah</p>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Konfirmasi Penerimaan Makanan</h1>
            <p class="text-xs text-[#575651] mt-1">Cocokkan jumlah porsi fisik yang tiba dan catat selisih penerimaan</p>
        </div>

        <div x-data="mbgSlidingPill({ key: 'receipt-filter' })"
             data-sliding-tabs
             data-sliding-key="receipt-filter"
             class="mbg-sliding-track inline-flex items-center gap-0.5 bg-[#F3F2EE] p-1 rounded-[10px] border border-[#E7E5DE] text-xs font-medium overflow-x-auto no-scrollbar max-w-full">
            <div x-ref="pill" data-sliding-pill :style="pillStyle()" class="mbg-sliding-pill bg-white rounded-[7px]" aria-hidden="true"></div>

            <a href="{{ route('school-receipts.index') }}" data-sliding-item data-active="{{ !request('filter') ? 'true' : 'false' }}"
               class="mbg-sliding-item btn-press min-h-[34px] inline-flex items-center px-3.5 rounded-[7px] whitespace-nowrap transition-colors {{ !request('filter') ? 'text-[#141413] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                Semua
            </a>
            <a href="{{ route('school-receipts.index', ['filter' => 'pending']) }}" data-sliding-item data-active="{{ request('filter') === 'pending' ? 'true' : 'false' }}"
               class="mbg-sliding-item btn-press min-h-[34px] inline-flex items-center gap-1.5 px-3.5 rounded-[7px] whitespace-nowrap transition-colors {{ request('filter') === 'pending' ? 'text-[#B45309] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                <span class="w-1.5 h-1.5 rounded-full bg-[#B45309]"></span>
                <span>Perlu Konfirmasi</span>
            </a>
            <a href="{{ route('school-receipts.index', ['filter' => 'received']) }}" data-sliding-item data-active="{{ request('filter') === 'received' ? 'true' : 'false' }}"
               class="mbg-sliding-item btn-press min-h-[34px] inline-flex items-center gap-1.5 px-3.5 rounded-[7px] whitespace-nowrap transition-colors {{ request('filter') === 'received' ? 'text-[#0D5C46] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                <span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>
                <span>Telah Diterima</span>
            </a>
        </div>
    </div>

    <!-- Hairline Receipts Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        @if($distributions->isEmpty())
            <x-empty-state
                title="Tidak Ada Pengiriman Menunggu"
                description="Tidak ditemukan data pengiriman makanan pada kategori filter yang dipilih."
                :resetUrl="request('filter') ? route('school-receipts.index') : null" />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[540px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4 whitespace-nowrap">Tanggal</th>
                            <th class="py-3 px-3.5">Sekolah Tujuan</th>
                            <th class="py-3 px-3.5">SPPG &amp; Menu</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Dikirim</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Diterima</th>
                            <th class="py-3 px-3.5 whitespace-nowrap">Status</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-[#F9F8F5]">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($distributions as $dist)
                        <tr class="sl-row group {{ session('highlighted_distribution_id') == $dist->id ? 'mbg-row-flash' : '' }}">
                            <td class="py-3.5 px-4 whitespace-nowrap font-mono tabular-nums">
                                <span class="font-medium text-[#141413] block">{{ $dist->production->production_date->format('d/m/Y') }}</span>
                                <span class="text-[10px] text-[#8C8A82]">#DIST-{{ str_pad($dist->id, 5, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 max-w-[200px]">
                                <span class="font-semibold text-[#141413] block truncate" title="{{ $dist->school->name ?? '-' }}">{{ $dist->school->name ?? '-' }}</span>
                                <span class="text-[10.5px] font-mono text-[#8C8A82] tabular-nums">Kuota {{ $dist->school->student_quota ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 max-w-[220px]">
                                <span class="font-medium text-[#141413] block truncate">{{ $dist->production->menu->name ?? '-' }}</span>
                                <span class="text-[11px] text-[#8C8A82] block truncate">{{ $dist->production->sppg->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono font-semibold text-[#141413] whitespace-nowrap tabular-nums">
                                {{ number_format($dist->sent_portions, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono whitespace-nowrap tabular-nums">
                                @if($dist->received_portions !== null)
                                    <span class="font-semibold text-[#0D5C46]">{{ number_format($dist->received_portions, 0, ',', '.') }}</span>
                                    @if($dist->discrepancy != 0)
                                        <span class="text-[10px] block text-[#C23030]">({{ $dist->discrepancy > 0 ? '+'.$dist->discrepancy : $dist->discrepancy }})</span>
                                    @endif
                                @else
                                    <span class="text-[#8C8A82]">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                @if($dist->status === 'Diterima')
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#0D5C46]"><span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>Diterima</span>
                                @elseif($dist->status === 'Dalam Perjalanan')
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#B45309]"><span class="w-1.5 h-1.5 rounded-full bg-[#B45309] mbg-live-pulse"></span>Dalam Perjalanan</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#8C8A82]"><span class="w-1.5 h-1.5 rounded-full bg-[#A8A29E]"></span>Dikemas</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-white group-hover:bg-[#F9F8F5]">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($dist->status === 'Dalam Perjalanan')
                                    <button type="button"
                                            @click="activeDist = {{ $dist->id }}; sentPortions = {{ $dist->sent_portions }}; receivedPortions = {{ $dist->sent_portions }}; confirmModal = true"
                                            class="sl-btn-primary btn-press px-3 py-1.5 rounded-lg text-[11.5px] font-semibold">
                                        Konfirmasi Terima
                                    </button>
                                    @elseif($dist->status === 'Dikemas')
                                    <span class="text-[11px] font-mono text-[#8C8A82]">Tunggu SPPG</span>
                                    @else
                                        @if(!$dist->foodWaste)
                                        <a href="{{ route('food-wastes.create', ['distribution_id' => $dist->id]) }}" class="sl-btn-secondary btn-press px-2.5 py-1 rounded-lg text-[11px] font-medium">
                                            + Sisa Pangan
                                        </a>
                                        @else
                                        <span class="font-mono text-[11px] text-[#C23030] tabular-nums">Sisa {{ $dist->foodWaste->wasted_portions }}</span>
                                        @endif

                                        @if($dist->packagingWaste)
                                        <a href="{{ route('packaging-wastes.edit', $dist->packagingWaste) }}" class="btn-press px-2.5 py-1 rounded-lg text-[11px] font-medium text-[#0D5C46] bg-[#EDF5F1] hover:bg-[#DCEFE6]">
                                            Wadah
                                        </a>
                                        @endif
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
                @foreach($distributions as $dist)
                <div class="p-4 space-y-3 {{ session('highlighted_distribution_id') == $dist->id ? 'mbg-row-flash' : '' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[10.5px] font-mono text-[#8C8A82] tabular-nums">#DIST-{{ str_pad($dist->id, 5, '0', STR_PAD_LEFT) }} &middot; {{ $dist->production->production_date->format('d/m/Y') }}</span>
                            <h4 class="text-sm font-semibold text-[#141413] truncate mt-0.5">{{ $dist->school->name ?? '-' }}</h4>
                            <p class="text-[11px] text-[#575651] truncate">{{ $dist->production->menu->name ?? '-' }} &middot; {{ $dist->production->sppg->name ?? '-' }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-medium whitespace-nowrap {{ $dist->status === 'Diterima' ? 'text-[#0D5C46]' : ($dist->status === 'Dalam Perjalanan' ? 'text-[#B45309]' : 'text-[#8C8A82]') }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $dist->status === 'Diterima' ? 'bg-[#0D5C46]' : ($dist->status === 'Dalam Perjalanan' ? 'bg-[#B45309] mbg-live-pulse' : 'bg-[#A8A29E]') }}"></span>
                            <span>{{ $dist->status }}</span>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 divide-x divide-[#E7E5DE] rounded-xl bg-[#F9F8F5] border border-[#E7E5DE] py-2 text-[11px] font-mono tabular-nums">
                        <div class="px-3">
                            <span class="text-[10px] text-[#8C8A82] font-sans block">Terkirim</span>
                            <strong class="font-semibold text-[#141413]">{{ number_format($dist->sent_portions, 0, ',', '.') }} porsi</strong>
                        </div>
                        <div class="px-3">
                            <span class="text-[10px] text-[#8C8A82] font-sans block">Diterima</span>
                            <strong class="font-semibold text-[#0D5C46]">{{ $dist->received_portions !== null ? number_format($dist->received_portions, 0, ',', '.') . ' porsi' : 'Belum konfirmasi' }}</strong>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if($dist->status === 'Dalam Perjalanan')
                        <button type="button"
                                @click="activeDist = {{ $dist->id }}; sentPortions = {{ $dist->sent_portions }}; receivedPortions = {{ $dist->sent_portions }}; confirmModal = true"
                                class="sl-btn-primary btn-press flex-1 min-h-[44px] rounded-[10px] text-xs font-semibold">
                            Konfirmasi Terima
                        </button>
                        @elseif($dist->status === 'Dikemas')
                        <span class="flex-1 min-h-[40px] inline-flex items-center justify-center rounded-[10px] bg-[#F9F8F5] text-[#8C8A82] border border-[#E7E5DE] text-xs font-mono">
                            Menunggu SPPG Berangkat
                        </span>
                        @else
                            @if(!$dist->foodWaste)
                            <a href="{{ route('food-wastes.create', ['distribution_id' => $dist->id]) }}" class="sl-btn-secondary btn-press flex-1 min-h-[44px] inline-flex items-center justify-center rounded-[10px] text-xs font-medium">+ Sisa Pangan</a>
                            @endif
                            @if($dist->packagingWaste)
                            <a href="{{ route('packaging-wastes.edit', $dist->packagingWaste) }}" class="btn-press flex-1 min-h-[44px] inline-flex items-center justify-center bg-[#EDF5F1] text-[#0D5C46] rounded-[10px] text-xs font-semibold">Wadah ({{ $dist->packagingWaste->return_status }})</a>
                            @endif
                        @endif
                    </div>
                </div>
                @endforeach
            </div>

            @if($distributions->hasPages())
            <div class="px-4 py-3.5 border-t border-[#EFECE5]">{{ $distributions->links() }}</div>
            @endif
        @endif
    </div>

    <!-- Spring Confirmation Modal with Integrated Quick Stepper -->
    <div x-show="confirmModal" x-cloak
         x-transition:enter="transition ease-out duration-180" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-140" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[80] overflow-y-auto flex items-end sm:items-center justify-center p-0 sm:p-4 bg-[#141413]/45 backdrop-blur-[3px]"
         role="dialog" aria-modal="true">
        <div x-show="confirmModal"
             x-transition:enter="mbg-sheet-transition" x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
             @click.away="confirmModal = false"
             class="mbg-sheet-transition bg-white rounded-t-[22px] sm:rounded-2xl max-w-md w-full p-5 sm:p-6 border border-[#E7E5DE] shadow-2xl pb-safe">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-[#EFECE5]">
                <h3 class="text-sm font-semibold text-[#141413] tracking-tight">Konfirmasi Penerimaan Fisik</h3>
                <button type="button" @click="confirmModal = false" aria-label="Tutup modal" class="btn-press w-8 h-8 flex items-center justify-center rounded-lg text-[#8C8A82] hover:text-[#141413] hover:bg-[#F3F2EE]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form :action="'/school-receipts/' + activeDist + '/confirm'" method="POST" class="space-y-4">
                @csrf
                <div class="px-3.5 py-2.5 bg-[#F9F8F5] rounded-xl border border-[#E7E5DE] flex items-center justify-between text-xs">
                    <span class="text-[#575651]">Porsi dikirim SPPG</span>
                    <span class="font-mono font-semibold text-[#141413] tabular-nums" x-text="sentPortions + ' porsi'"></span>
                </div>

                <div>
                    <label class="block text-xs font-medium text-[#141413] mb-1.5">Porsi Aktual Diterima <span class="text-[#C23030]">*</span></label>
                    <div class="inline-flex w-full items-stretch rounded-[10px] border border-[#E7E5DE] bg-white overflow-hidden focus-within:border-[#0D5C46]">
                        <button type="button" @click="adjustReceived(-10)" class="btn-press min-h-[44px] px-2.5 bg-[#F9F8F5] hover:bg-[#EFECE5] text-[11px] font-mono font-semibold text-[#575651] border-r border-[#E7E5DE]">-10</button>
                        <button type="button" @click="adjustReceived(-1)" class="btn-press min-h-[44px] px-3 bg-[#F9F8F5] hover:bg-[#EFECE5] text-[11px] font-mono font-semibold text-[#575651] border-r border-[#E7E5DE]">-1</button>
                        <input type="number" name="received_portions" x-model.number="receivedPortions" min="0" :max="sentPortions" required
                               class="min-w-0 flex-1 text-center text-sm font-mono font-semibold border-0 focus:outline-none tabular-nums">
                        <button type="button" @click="adjustReceived(1)" class="btn-press min-h-[44px] px-3 bg-[#F9F8F5] hover:bg-[#EDF5F1] text-[11px] font-mono font-semibold text-[#0D5C46] border-l border-[#E7E5DE]">+1</button>
                        <button type="button" @click="adjustReceived(10)" class="btn-press min-h-[44px] px-2.5 bg-[#F9F8F5] hover:bg-[#EDF5F1] text-[11px] font-mono font-semibold text-[#0D5C46] border-l border-[#E7E5DE]">+10</button>
                    </div>
                    <div x-show="receivedPortions != sentPortions" class="text-[11px] font-mono text-[#C23030] mt-1.5 tabular-nums">
                        Selisih terdeteksi: <span x-text="(receivedPortions - sentPortions) + ' porsi'"></span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-[#141413] mb-1.5">Catatan Selisih / Kondisi</label>
                    <textarea name="discrepancy_notes" rows="3" placeholder="Contoh: 3 porsi tumpah saat perjalanan..." class="sl-input w-full px-3.5 py-2.5 text-xs"></textarea>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2 pt-3 border-t border-[#EFECE5]">
                    <button type="button" @click="confirmModal = false" class="sl-btn-secondary btn-press min-h-[42px] px-4 rounded-[10px] text-xs font-medium">Batal</button>
                    <button type="submit" data-loading-text="Menyimpan..." class="sl-btn-primary btn-press min-h-[42px] px-5 rounded-[10px] text-xs font-semibold">Konfirmasi Penerimaan Fisik</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
