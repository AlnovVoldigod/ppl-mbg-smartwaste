@extends('layouts.app', ['title' => 'Detail SPPG', 'header' => 'Detail Satuan Pelayanan'])

@section('content')
<div class="space-y-6" data-reveal-group>

    <!-- De-Boxed Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div class="min-w-0">
            <div class="flex items-center gap-2 font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">
                <a href="{{ route('sppgs.index') }}" class="hover:text-[#141413] transition-colors">Master SPPG</a>
                <span>/</span>
                <span class="text-[#0D5C46] font-semibold">{{ $sppg->code }}</span>
            </div>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">{{ $sppg->name }}</h1>
            <p class="text-xs text-[#575651] mt-1">{{ $sppg->address }}</p>
        </div>

        <div class="flex items-center gap-2 flex-shrink-0">
            @if(Auth::user()->isAdmin())
            <a href="{{ route('sppgs.edit', $sppg) }}" class="sl-btn-ink btn-press h-10 px-4 text-xs font-semibold rounded-[10px] inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                <span>Edit SPPG</span>
            </a>
            @endif
            <a href="{{ route('sppgs.index') }}" class="sl-btn-secondary btn-press h-10 px-3.5 text-xs font-medium rounded-[10px] inline-flex items-center gap-1.5 text-[#575651]">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    <!-- Unified 4-Column Metadata Strip -->
    <div data-reveal class="sl-surface grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 divide-x-0 sm:divide-x divide-[#EFECE5] overflow-hidden">
        <div class="p-4 sm:p-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Kapasitas Harian</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] text-[#141413] font-mono tabular-nums">{{ number_format($sppg->daily_capacity, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-[#8C8A82]">porsi</span></p>
        </div>
        <div class="p-4 sm:p-5 border-l border-[#EFECE5] sm:border-l-0">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Penanggung Jawab</p>
            <p class="mt-1.5 text-sm font-semibold text-[#141413] truncate">{{ $sppg->pic_name }}</p>
            <p class="text-[11px] text-[#8C8A82] mt-0.5">Kepala Dapur SPPG</p>
        </div>
        <div class="p-4 sm:p-5 border-t lg:border-t-0 border-[#EFECE5]">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Kontak Telepon</p>
            <p class="mt-1.5 text-sm font-mono font-semibold text-[#141413] tabular-nums">{{ $sppg->phone }}</p>
            <p class="text-[11px] text-[#8C8A82] mt-0.5">Jalur koordinasi</p>
        </div>
        <div class="p-4 sm:p-5 border-t lg:border-t-0 border-l border-[#EFECE5] lg:border-l-0">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Petugas Terdaftar</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] text-[#0D5C46] font-mono tabular-nums">{{ $sppg->users->count() }} <span class="text-xs font-sans font-normal text-[#8C8A82]">akun</span></p>
        </div>
    </div>

    <!-- Recent Productions Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-[#EFECE5] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-[#141413] tracking-[-0.015em]">Riwayat Batch Produksi Terakhir</h2>
                <p class="text-[11px] text-[#8C8A82] mt-0.5">10 batch produksi masak terakhir pada fasilitas SPPG ini</p>
            </div>
            @if(Auth::user()->isAdmin() || Auth::user()->isSppg())
            <a href="{{ route('productions.create') }}" class="sl-btn-primary btn-press h-9 px-3.5 text-xs font-semibold rounded-[10px] inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Input Produksi Baru</span>
            </a>
            @endif
        </div>

        @if($recentProductions->isEmpty())
            <x-empty-state
                title="Belum Ada Batch Produksi"
                description="Belum ada riwayat batch produksi masak yang tercatat di fasilitas SPPG ini."
                :actionUrl="(Auth::user()->isAdmin() || Auth::user()->isSppg()) ? route('productions.create') : null"
                actionLabel="Input Produksi Baru" />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[420px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4 whitespace-nowrap">Tanggal</th>
                            <th class="py-3 px-3.5">Menu Makanan</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Rencana</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Realisasi</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Distribusi</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Sisa Batch</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($recentProductions as $prod)
                        <tr class="sl-row">
                            <td class="py-3.5 px-4 font-mono font-medium text-[#141413] whitespace-nowrap tabular-nums">{{ $prod->production_date->format('d/m/Y') }}</td>
                            <td class="py-3.5 px-3.5 font-semibold text-[#141413] max-w-xs"><span class="block truncate" title="{{ $prod->menu->name ?? '-' }}">{{ $prod->menu->name ?? '-' }}</span></td>
                            <td class="py-3.5 px-3 text-right font-mono text-[#575651] whitespace-nowrap tabular-nums">{{ number_format($prod->planned_portions, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono font-semibold text-[#0D5C46] whitespace-nowrap tabular-nums">{{ number_format($prod->actual_portions, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono text-[#141413] whitespace-nowrap tabular-nums">{{ number_format($prod->distributed_portions, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono whitespace-nowrap tabular-nums">
                                @if($prod->remaining_portions > 0)
                                    <span class="font-semibold text-[#B45309]">{{ number_format($prod->remaining_portions, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-[#8C8A82]">Habis</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('productions.show', $prod) }}" class="sl-btn-secondary btn-press px-2.5 py-1 rounded-lg text-[11.5px] font-medium">Rincian &rarr;</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-[#EFECE5]">
                @foreach($recentProductions as $prod)
                <div class="p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <span class="font-mono text-[10.5px] text-[#8C8A82] tabular-nums block">{{ $prod->production_date->format('d/m/Y') }}</span>
                        <p class="text-xs font-semibold text-[#141413] truncate mt-0.5">{{ $prod->menu->name ?? '-' }}</p>
                        <p class="font-mono text-[11px] text-[#575651] mt-1 tabular-nums">Realisasi <strong class="text-[#0D5C46]">{{ number_format($prod->actual_portions, 0, ',', '.') }}</strong> &middot; Sisa {{ number_format($prod->remaining_portions, 0, ',', '.') }}</p>
                    </div>
                    <a href="{{ route('productions.show', $prod) }}" class="sl-btn-secondary btn-press min-h-[38px] px-3 inline-flex items-center rounded-[10px] text-xs font-medium flex-shrink-0">Rincian</a>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
