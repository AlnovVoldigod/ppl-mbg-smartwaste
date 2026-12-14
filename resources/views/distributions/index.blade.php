@extends('layouts.app', ['title' => 'Distribusi Makanan', 'header' => 'Pelacakan Distribusi'])

@section('content')
<div class="space-y-6" data-reveal-group>

    <!-- De-Boxed Editorial Header + Inline Filters -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div>
            <p class="font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">Operasional &middot; Logistik</p>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Pelacakan Logistik Pengiriman Makanan</h1>
            <p class="text-xs text-[#575651] mt-1">Pergerakan porsi siap saji dari dapur SPPG menuju sekolah sasaran</p>
        </div>

        <form method="GET" action="{{ route('distributions.index') }}" class="grid grid-cols-2 lg:flex items-center gap-2 w-full lg:w-auto">
            <select name="status" onchange="this.form.submit()" class="sl-input w-full lg:w-auto h-10 px-3 text-xs">
                <option value="">Semua Status</option>
                <option value="Dikemas" {{ request('status') === 'Dikemas' ? 'selected' : '' }}>Dikemas</option>
                <option value="Dalam Perjalanan" {{ request('status') === 'Dalam Perjalanan' ? 'selected' : '' }}>Dalam Perjalanan</option>
                <option value="Diterima" {{ request('status') === 'Diterima' ? 'selected' : '' }}>Diterima</option>
            </select>

            <select name="school_id" onchange="this.form.submit()" class="sl-input w-full lg:w-auto h-10 px-3 text-xs">
                <option value="">Semua Sekolah</option>
                @foreach($schools as $sch)
                    <option value="{{ $sch->id }}" {{ request('school_id') == $sch->id ? 'selected' : '' }}>{{ $sch->name }}</option>
                @endforeach
            </select>

            @if(Auth::user()->isAdmin() || Auth::user()->isSppg())
            <a href="{{ route('distributions.create') }}" class="sl-btn-primary btn-press col-span-2 lg:col-span-1 h-10 inline-flex items-center justify-center gap-1.5 px-4 text-xs font-semibold rounded-[10px] whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Buat Pengiriman</span>
            </a>
            @endif
        </form>
    </div>

    <!-- Physical Segmented Status Switcher -->
    @php $currentDistStatus = request('status', ''); @endphp
    <div data-reveal class="flex items-center justify-between gap-3 flex-wrap">
        <div x-data="mbgSlidingPill({ key: 'dist-status' })"
             data-sliding-tabs
             data-sliding-key="dist-status"
             class="mbg-sliding-track inline-flex items-center gap-0.5 bg-[#F3F2EE] p-1 rounded-[10px] border border-[#E7E5DE] text-xs font-medium overflow-x-auto no-scrollbar max-w-full">
            <div x-ref="pill" data-sliding-pill :style="pillStyle()" class="mbg-sliding-pill bg-white rounded-[7px]" aria-hidden="true"></div>

            <a href="{{ route('distributions.index', array_filter(['school_id' => request('school_id')])) }}"
               data-sliding-item data-active="{{ $currentDistStatus === '' ? 'true' : 'false' }}"
               class="mbg-sliding-item btn-press min-h-[32px] inline-flex items-center px-3 rounded-[7px] whitespace-nowrap transition-colors {{ $currentDistStatus === '' ? 'text-[#141413] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                Semua
            </a>
            <a href="{{ route('distributions.index', array_filter(['status' => 'Dikemas', 'school_id' => request('school_id')])) }}"
               data-sliding-item data-active="{{ $currentDistStatus === 'Dikemas' ? 'true' : 'false' }}"
               class="mbg-sliding-item btn-press min-h-[32px] inline-flex items-center px-3 rounded-[7px] whitespace-nowrap transition-colors {{ $currentDistStatus === 'Dikemas' ? 'text-[#141413] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                Dikemas
            </a>
            <a href="{{ route('distributions.index', array_filter(['status' => 'Dalam Perjalanan', 'school_id' => request('school_id')])) }}"
               data-sliding-item data-active="{{ $currentDistStatus === 'Dalam Perjalanan' ? 'true' : 'false' }}"
               class="mbg-sliding-item btn-press min-h-[32px] inline-flex items-center gap-1.5 px-3 rounded-[7px] whitespace-nowrap transition-colors {{ $currentDistStatus === 'Dalam Perjalanan' ? 'text-[#141413] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-600 mbg-live-pulse"></span>
                <span>Dalam Perjalanan</span>
            </a>
            <a href="{{ route('distributions.index', array_filter(['status' => 'Diterima', 'school_id' => request('school_id')])) }}"
               data-sliding-item data-active="{{ $currentDistStatus === 'Diterima' ? 'true' : 'false' }}"
               class="mbg-sliding-item btn-press min-h-[32px] inline-flex items-center px-3 rounded-[7px] whitespace-nowrap transition-colors {{ $currentDistStatus === 'Diterima' ? 'text-[#0D5C46] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                Diterima
            </a>
        </div>
        <span class="font-mono text-[11px] text-[#8C8A82] tabular-nums">{{ $distributions->total() }} catatan</span>
    </div>

    @php
        $sppgList = [];
        $schoolList = [];
        $deliveryList = [];
        foreach ($distributions as $item) {
            $user = Auth::user();
            if (!$user->isAdmin() && !(($user->isSppg() && $user->sppg_id && $item->production?->sppg_id == $user->sppg_id) || ($user->isSekolah() && $user->school_id && $item->school_id == $user->school_id))) {
                continue;
            }
            $origin = $item->production?->sppg;
            $destination = $item->school;
            if ($origin && $origin->latitude && $origin->longitude && !isset($sppgList[$origin->id])) {
                $sppgList[$origin->id] = [
                    'id' => $origin->id, 'name' => $origin->name, 'address' => $origin->address,
                    'latitude' => $origin->latitude, 'longitude' => $origin->longitude, 'daily_capacity' => $origin->daily_capacity,
                ];
            }
            if ($destination && $destination->latitude && $destination->longitude && !isset($schoolList[$destination->id])) {
                $schoolList[$destination->id] = [
                    'id' => $destination->id, 'name' => $destination->name, 'address' => $destination->address,
                    'latitude' => $destination->latitude, 'longitude' => $destination->longitude, 'student_quota' => $destination->student_quota,
                ];
            }
            $deliveryList[] = [
                'id' => $item->id, 'status' => $item->status, 'portions' => (int) $item->sent_portions,
                'distance_km' => $item->distance_km, 'eta_minutes' => $item->eta_minutes,
                'school' => $destination ? $destination->only(['id', 'name', 'latitude', 'longitude']) : null,
                'sppg' => $origin ? $origin->only(['id', 'name', 'latitude', 'longitude']) : null,
            ];
        }
        $pageMapData = ['sppgs' => array_values($sppgList), 'schools' => array_values($schoolList), 'deliveries' => $deliveryList];
    @endphp

    <!-- 3D Interactive Map Partial (100% Untouched) -->
    <div data-reveal>
        @include('partials.overview-map', ['mapData' => $pageMapData])
    </div>

    <!-- Hairline Distribution Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        @if($distributions->isEmpty())
            <x-empty-state
                title="Tidak Ada Data Pengiriman"
                description="Belum ada pengiriman makanan yang cocok dengan filter status atau sekolah yang dipilih."
                :resetUrl="(request('status') || request('school_id')) ? route('distributions.index') : null"
                :actionUrl="(Auth::user()->isAdmin() || Auth::user()->isSppg()) ? route('distributions.create') : null"
                actionLabel="Buat Pengiriman" />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[540px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4 whitespace-nowrap">Tanggal &amp; Kode</th>
                            <th class="py-3 px-3.5">Dapur SPPG</th>
                            <th class="py-3 px-3.5">Sekolah Penerima</th>
                            <th class="py-3 px-3.5">Menu &amp; Wadah</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Kirim</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Terima</th>
                            <th class="py-3 px-3.5 whitespace-nowrap">Status</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-[#F9F8F5]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($distributions as $dist)
                        <tr class="sl-row group cursor-pointer {{ session('highlighted_distribution_id') == $dist->id ? 'mbg-row-flash' : '' }}"
                            onclick="window.dispatchEvent(new CustomEvent('open-distribution-detail', { detail: { id: {{ $dist->id }} } }))">
                            <td class="py-3.5 px-4 whitespace-nowrap font-mono tabular-nums">
                                <span class="text-[11.5px] font-medium text-[#141413] block">{{ $dist->production->production_date->format('d/m/Y') }}</span>
                                <span class="text-[10px] text-[#8C8A82]">#DIST-{{ str_pad($dist->id, 5, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 font-medium text-[#575651] max-w-[170px]">
                                <span class="block truncate" title="{{ $dist->production->sppg->name ?? '-' }}">{{ $dist->production->sppg->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 max-w-[190px]">
                                <span class="font-semibold text-[#141413] block truncate" title="{{ $dist->school->name ?? '-' }}">{{ $dist->school->name ?? '-' }}</span>
                                <span class="text-[10px] text-[#8C8A82] font-mono tabular-nums">{{ $dist->school->npsn ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 max-w-[200px]">
                                <span class="font-medium text-[#141413] block truncate" title="{{ $dist->production->menu->name ?? '-' }}">{{ $dist->production->menu->name ?? '-' }}</span>
                                <span class="text-[10.5px] text-[#8C8A82]">{{ $dist->production->menu->packaging_type ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono font-semibold text-[#141413] whitespace-nowrap tabular-nums">
                                {{ number_format($dist->sent_portions, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono whitespace-nowrap tabular-nums">
                                @if($dist->received_portions !== null)
                                    <span class="font-semibold {{ $dist->discrepancy === 0 ? 'text-[#0D5C46]' : ($dist->discrepancy < 0 ? 'text-[#C23030]' : 'text-[#B45309]') }}">{{ number_format($dist->received_portions, 0, ',', '.') }}</span>
                                    @if($dist->discrepancy < 0)
                                        <span class="text-[10px] block font-semibold text-[#C23030]" title="{{ $dist->discrepancy_notes }}">Kurang {{ $dist->discrepancy }}</span>
                                    @elseif($dist->discrepancy > 0)
                                        <span class="text-[10px] block font-semibold text-[#B45309]" title="{{ $dist->discrepancy_notes }}">Lebih +{{ $dist->discrepancy }}</span>
                                    @else
                                        <span class="text-[10px] block text-[#0D5C46]">Sesuai</span>
                                    @endif
                                @else
                                    <span class="text-[#8C8A82]">Menunggu</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3.5 whitespace-nowrap">
                                @if($dist->status === 'Diterima')
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#0D5C46]"><span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>Diterima</span>
                                    @if($dist->confirmedByUser)
                                    <span class="block text-[10px] text-[#8C8A82] mt-0.5 truncate max-w-[140px]" title="Dikonfirmasi oleh {{ $dist->confirmedByUser->name }}">Oleh {{ $dist->confirmedByUser->name }}</span>
                                    @endif
                                @elseif($dist->status === 'Dalam Perjalanan')
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-blue-700"><span class="w-1.5 h-1.5 rounded-full bg-blue-600 mbg-live-pulse"></span>Dalam Perjalanan</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#575651]"><span class="w-1.5 h-1.5 rounded-full bg-[#A8A29E]"></span>Dikemas</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-white group-hover:bg-[#F9F8F5]" onclick="event.stopPropagation()">
                                <div class="inline-flex items-center gap-1.5">
                                    @if((Auth::user()->isAdmin() || Auth::user()->isSppg()) && $dist->status === 'Dikemas')
                                    <form action="{{ route('distributions.updateStatus', $dist) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="Dalam Perjalanan">
                                        <button type="submit" data-loading-text="..." class="sl-btn-primary btn-press px-2.5 py-1 rounded-lg text-[11px] font-semibold">
                                            Berangkatkan
                                        </button>
                                    </form>
                                    @endif

                                    @if((Auth::user()->isAdmin() || Auth::user()->isSekolah()) && $dist->status === 'Dalam Perjalanan')
                                    <a href="{{ route('school-receipts.index', ['filter' => 'pending']) }}" class="sl-btn-primary btn-press px-2.5 py-1 rounded-lg text-[11px] font-semibold">
                                        Konfirmasi
                                    </a>
                                    @endif

                                    <button type="button"
                                            onclick="window.dispatchEvent(new CustomEvent('open-distribution-detail', { detail: { id: {{ $dist->id }} } }))"
                                            class="btn-press px-2.5 py-1 rounded-lg text-[11.5px] font-medium text-[#575651] hover:text-[#141413] hover:bg-[#EFECE5]">
                                        Detail
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Ledger Rows -->
            <div class="md:hidden divide-y divide-[#EFECE5]">
                @foreach($distributions as $dist)
                <div class="p-4 space-y-3 {{ session('highlighted_distribution_id') == $dist->id ? 'mbg-row-flash' : '' }}" onclick="window.dispatchEvent(new CustomEvent('open-distribution-detail', { detail: { id: {{ $dist->id }} } }))">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[10.5px] font-mono text-[#8C8A82] tabular-nums">#DIST-{{ str_pad($dist->id, 5, '0', STR_PAD_LEFT) }} &middot; {{ $dist->production->production_date->format('d/m/Y') }}</span>
                            <h4 class="text-sm font-semibold text-[#141413] truncate mt-0.5">{{ $dist->school->name ?? '-' }}</h4>
                            <p class="text-[11px] text-[#575651] truncate">{{ $dist->production->sppg->name ?? '-' }} &middot; {{ $dist->production->menu->name ?? '-' }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-medium whitespace-nowrap {{ $dist->status === 'Diterima' ? 'text-[#0D5C46]' : ($dist->status === 'Dalam Perjalanan' ? 'text-blue-700' : 'text-[#575651]') }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $dist->status === 'Diterima' ? 'bg-[#0D5C46]' : ($dist->status === 'Dalam Perjalanan' ? 'bg-blue-600 mbg-live-pulse' : 'bg-[#A8A29E]') }}"></span>
                            <span>{{ $dist->status }}</span>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 divide-x divide-[#E7E5DE] rounded-xl bg-[#F9F8F5] border border-[#E7E5DE] py-2 text-[11px] font-mono tabular-nums">
                        <div class="px-3">
                            <span class="text-[10px] text-[#8C8A82] font-sans block">Kirim</span>
                            <strong class="font-semibold text-[#141413]">{{ number_format($dist->sent_portions, 0, ',', '.') }} porsi</strong>
                        </div>
                        <div class="px-3">
                            <span class="text-[10px] text-[#8C8A82] font-sans block">Terima</span>
                            <strong class="font-semibold text-[#0D5C46]">{{ $dist->received_portions !== null ? number_format($dist->received_portions, 0, ',', '.') . ' porsi' : 'Menunggu' }}</strong>
                        </div>
                    </div>

                    <div class="flex items-center gap-2" onclick="event.stopPropagation()">
                        @if((Auth::user()->isAdmin() || Auth::user()->isSppg()) && $dist->status === 'Dikemas')
                        <form action="{{ route('distributions.updateStatus', $dist) }}" method="POST" class="flex-1">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="Dalam Perjalanan">
                            <button type="submit" data-loading-text="..." class="sl-btn-primary btn-press w-full min-h-[44px] rounded-[10px] text-xs font-semibold">Berangkatkan</button>
                        </form>
                        @endif
                        @if((Auth::user()->isAdmin() || Auth::user()->isSekolah()) && $dist->status === 'Dalam Perjalanan')
                        <a href="{{ route('school-receipts.index', ['filter' => 'pending']) }}" class="sl-btn-primary btn-press flex-1 min-h-[44px] inline-flex items-center justify-center rounded-[10px] text-xs font-semibold">Konfirmasi</a>
                        @endif
                        <button type="button"
                                onclick="window.dispatchEvent(new CustomEvent('open-distribution-detail', { detail: { id: {{ $dist->id }} } }))"
                                class="sl-btn-secondary btn-press flex-1 min-h-[44px] rounded-[10px] text-xs font-medium">
                            Lihat Detail
                        </button>
                    </div>
                </div>
                @endforeach
            </div>

            @if($distributions->hasPages())
            <div class="px-4 py-3.5 border-t border-[#EFECE5]">{{ $distributions->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
