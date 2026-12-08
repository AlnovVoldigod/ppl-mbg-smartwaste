@extends('layouts.app', ['title' => 'Export Laporan', 'header' => 'Pelaporan & Ekspor Data'])

@section('content')
<div class="space-y-6" data-reveal-group>

    <!-- De-Boxed Canvas Header + Export Actions -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div>
            <p class="font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">Analitik &middot; Arsip Resmi</p>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Laporan Operasional &amp; Sisa Pangan</h1>
            <p class="text-xs text-[#575651] mt-1 tabular-nums">Rentang aktif {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }} &middot; {{ count($distributions) }} baris catatan</p>
        </div>

        <!-- Strict Hierarchy: 1 Secondary PDF + 1 Primary Excel -->
        <div class="grid grid-cols-2 lg:flex items-center gap-2 w-full lg:w-auto">
            <a href="{{ route('reports.exportPdf', request()->all()) }}"
               data-no-progress
               class="sl-btn-secondary btn-press h-10 inline-flex items-center justify-center gap-1.5 px-4 text-xs font-medium rounded-[10px] whitespace-nowrap">
                <svg class="w-4 h-4 text-[#C23030]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                <span>Unduh PDF</span>
            </a>

            <a href="{{ route('reports.exportExcel', request()->all()) }}"
               data-no-progress
               class="sl-btn-primary btn-press h-10 inline-flex items-center justify-center gap-1.5 px-4 text-xs font-semibold rounded-[10px] whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                <span>Unduh Excel</span>
            </a>
        </div>
    </div>

    <!-- Unified Hairline 4-Column Summary Ledger -->
    <div data-reveal class="sl-surface grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 divide-x-0 sm:divide-x divide-[#EFECE5] overflow-hidden">
        <div class="p-4 sm:p-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Porsi Dikirim</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] text-[#141413] font-mono tabular-nums">{{ number_format($totalSent, 0, ',', '.') }}</p>
            <p class="text-[11px] text-[#8C8A82] mt-0.5">Total alokasi armada</p>
        </div>
        <div class="p-4 sm:p-5 border-l border-[#EFECE5] sm:border-l-0">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Porsi Diterima</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] text-[#0D5C46] font-mono tabular-nums">{{ number_format($totalReceived, 0, ',', '.') }}</p>
            <p class="text-[11px] text-[#8C8A82] mt-0.5">Terverifikasi sekolah</p>
        </div>
        <div class="p-4 sm:p-5 border-t lg:border-t-0 border-[#EFECE5]">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Total Sisa Pangan</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] text-[#C23030] font-mono tabular-nums">{{ number_format($totalWastedPortions, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-[#8C8A82]">porsi</span></p>
            <p class="text-[11px] text-[#8C8A82] mt-0.5">Akumulasi limbah periode</p>
        </div>
        <div class="p-4 sm:p-5 border-t lg:border-t-0 border-l border-[#EFECE5] lg:border-l-0">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Indeks Sisa Pangan</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] {{ $wasteRate > 10 ? 'text-[#C23030]' : 'text-[#0D5C46]' }} font-mono tabular-nums">{{ $wasteRate }}%</p>
            <p class="text-[11px] text-[#8C8A82] mt-0.5">{{ $wasteRate > 10 ? 'Di atas ambang 10%' : 'Dalam batas sehat' }}</p>
        </div>
    </div>

    <!-- Clean Inline Filter Strip -->
    <form method="GET" action="{{ route('reports.index') }}" data-reveal class="sl-surface p-4 sm:p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 {{ Auth::user()->isAdmin() ? 'lg:grid-cols-5' : 'lg:grid-cols-3' }} gap-3 items-end">
            <div>
                <label class="block font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82] mb-1.5">Mulai Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="sl-input w-full h-10 px-3 text-xs font-mono tabular-nums">
            </div>

            <div>
                <label class="block font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82] mb-1.5">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="sl-input w-full h-10 px-3 text-xs font-mono tabular-nums">
            </div>

            @if(Auth::user()->isAdmin())
            <div>
                <label class="block font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82] mb-1.5">Fasilitas SPPG</label>
                <select name="sppg_id" class="sl-input w-full h-10 px-3 text-xs">
                    <option value="">Semua SPPG</option>
                    @foreach($sppgs as $s)
                        <option value="{{ $s->id }}" {{ request('sppg_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82] mb-1.5">Sekolah Sasaran</label>
                <select name="school_id" class="sl-input w-full h-10 px-3 text-xs">
                    <option value="">Semua Sekolah</option>
                    @foreach($schools as $sch)
                        <option value="{{ $sch->id }}" {{ request('school_id') == $sch->id ? 'selected' : '' }}>{{ $sch->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="flex items-center gap-2">
                <button type="submit" class="sl-btn-ink btn-press flex-1 h-10 px-4 text-xs font-semibold rounded-[10px] inline-flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z"/></svg>
                    <span>Terapkan</span>
                </button>
                @if(request()->hasAny(['sppg_id', 'school_id', 'start_date', 'end_date']))
                <a href="{{ route('reports.index') }}" class="sl-btn-secondary btn-press h-10 px-3 inline-flex items-center justify-center rounded-[10px] text-xs font-medium" title="Reset filter">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <!-- Hairline Preview Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 border-b border-[#EFECE5] flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xs font-semibold text-[#141413] tracking-[-0.01em] tabular-nums">Pratinjau Data Laporan ({{ count($distributions) }} Baris)</h2>
            <span class="font-mono text-[10.5px] text-[#8C8A82] tabular-nums">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &rarr; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</span>
        </div>

        @if($distributions->isEmpty())
            <x-empty-state
                title="Data Laporan Kosong"
                description="Tidak ada data distribusi yang sesuai filter tanggal atau institusi di atas."
                :resetUrl="route('reports.index')" />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[540px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4 whitespace-nowrap">Tanggal &amp; SPPG</th>
                            <th class="py-3 px-3">Sekolah Tujuan</th>
                            <th class="py-3 px-3">Menu &amp; Wadah</th>
                            <th class="py-3 px-2.5 text-right whitespace-nowrap">Kirim</th>
                            <th class="py-3 px-2.5 text-right whitespace-nowrap">Terima</th>
                            <th class="py-3 px-2.5 text-right whitespace-nowrap">Sisa Pangan</th>
                            <th class="py-3 px-3 whitespace-nowrap">Penyebab</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap">Status Wadah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($distributions as $d)
                        <tr class="sl-row">
                            <td class="py-3.5 px-4 max-w-[165px] tabular-nums">
                                <span class="font-mono font-medium text-[#141413] block whitespace-nowrap">{{ $d->production->production_date->format('d/m/Y') }}</span>
                                <span class="text-[10.5px] text-[#8C8A82] block truncate" title="{{ $d->production->sppg->name ?? '-' }}">{{ $d->production->sppg->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3 font-semibold text-[#141413] max-w-[165px]">
                                <span class="block truncate" title="{{ $d->school->name ?? '-' }}">{{ $d->school->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3 max-w-[180px]">
                                <span class="font-medium text-[#141413] block truncate" title="{{ $d->production->menu->name ?? '-' }}">{{ $d->production->menu->name ?? '-' }}</span>
                                <span class="text-[10.5px] text-[#8C8A82] block truncate">{{ $d->production->menu->packaging_type ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-2.5 text-right font-mono font-medium text-[#141413] whitespace-nowrap tabular-nums">{{ number_format($d->sent_portions, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-2.5 text-right font-mono font-semibold text-[#0D5C46] whitespace-nowrap tabular-nums">{{ $d->received_portions !== null ? number_format($d->received_portions, 0, ',', '.') : '—' }}</td>
                            <td class="py-3.5 px-2.5 text-right font-mono whitespace-nowrap tabular-nums">
                                @if($d->foodWaste)
                                    <span class="font-semibold text-[#C23030]">{{ $d->foodWaste->wasted_portions }}</span>
                                    <span class="text-[10px] text-[#8C8A82] block">{{ $d->foodWaste->wasted_weight_kg }} kg</span>
                                @else
                                    <span class="text-[#8C8A82]">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap max-w-[130px]">
                                @if($d->foodWaste)
                                    <span class="inline-block max-w-[125px] truncate text-[11px] font-medium text-[#575651]" title="{{ $d->foodWaste->cause_category }}">{{ $d->foodWaste->cause_category }}</span>
                                @else
                                    <span class="text-[#8C8A82]">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                @if($d->packagingWaste)
                                    @php
                                        $pkgStatus = $d->packagingWaste->return_status;
                                        $pkgDot = $pkgStatus === 'Dikembalikan' ? 'bg-[#0D5C46]' : ($pkgStatus === 'Dikembalikan Sebagian' ? 'bg-[#B45309]' : 'bg-[#8C8A82]');
                                        $pkgShort = $pkgStatus === 'Dikembalikan Sebagian' ? 'Sebagian' : ($pkgStatus === 'Belum Dikembalikan' ? 'Belum' : $pkgStatus);
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#141413]" title="{{ $pkgStatus }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $pkgDot }}"></span>
                                        <span>{{ $pkgShort }}</span>
                                    </span>
                                @else
                                    <span class="text-[#8C8A82]">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Rows -->
            <div class="md:hidden divide-y divide-[#EFECE5]">
                @foreach($distributions as $d)
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-mono text-[10.5px] text-[#8C8A82] tabular-nums">{{ $d->production->production_date->format('d/m/Y') }} &middot; {{ $d->production->sppg->name ?? '-' }}</span>
                            <h4 class="text-sm font-semibold text-[#141413] truncate mt-0.5">{{ $d->school->name ?? '-' }}</h4>
                            <p class="text-[11px] text-[#575651] truncate">{{ $d->production->menu->name ?? '-' }}</p>
                        </div>
                        @if($d->packagingWaste)
                        <span class="font-mono text-[10.5px] font-medium text-[#575651] whitespace-nowrap">{{ $d->packagingWaste->return_status }}</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 divide-x divide-[#E7E5DE] rounded-xl bg-[#F9F8F5] border border-[#E7E5DE] py-2 text-[11px] font-mono tabular-nums text-center">
                        <div><span class="text-[10px] font-sans text-[#8C8A82] block">Dikirim</span><strong class="font-semibold text-[#141413]">{{ number_format($d->sent_portions, 0, ',', '.') }}</strong></div>
                        <div><span class="text-[10px] font-sans text-[#8C8A82] block">Diterima</span><strong class="font-semibold text-[#0D5C46]">{{ $d->received_portions !== null ? number_format($d->received_portions, 0, ',', '.') : '—' }}</strong></div>
                        <div><span class="text-[10px] font-sans text-[#8C8A82] block">Sisa</span><strong class="font-semibold text-[#C23030]">{{ $d->foodWaste ? $d->foodWaste->wasted_portions : '—' }}</strong></div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
