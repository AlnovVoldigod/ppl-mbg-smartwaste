@extends('layouts.app', ['title' => 'Produksi Harian', 'header' => 'Produksi Dapur SPPG'])

@section('content')
<div class="space-y-6" data-reveal-group>

    <!-- De-Boxed Header + Inline Filters -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div>
            <p class="font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">Operasional &middot; Dapur</p>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Produksi Harian Makanan Bergizi</h1>
            <p class="text-xs text-[#575651] mt-1">Realisasi porsi masak dan alokasi distribusi harian tiap batch SPPG</p>
        </div>

        <form method="GET" action="{{ route('productions.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:flex items-center gap-2 w-full lg:w-auto">
            @if(Auth::user()->isAdmin())
            <select name="sppg_id" onchange="this.form.submit()" class="sl-input w-full lg:w-auto h-10 px-3 text-xs">
                <option value="">Semua SPPG</option>
                @foreach($sppgs as $s)
                    <option value="{{ $s->id }}" {{ request('sppg_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                @endforeach
            </select>
            @endif

            <input type="date" name="date" value="{{ request('date') }}" onchange="this.form.submit()" class="sl-input w-full lg:w-auto h-10 px-3 text-xs font-mono tabular-nums">

            <a href="{{ route('productions.create') }}" class="sl-btn-primary btn-press h-10 inline-flex items-center justify-center gap-1.5 px-4 text-xs font-semibold rounded-[10px] whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Input Produksi Baru</span>
            </a>
        </form>
    </div>

    <!-- Hairline Productions Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        @if($productions->isEmpty())
            <x-empty-state
                title="Belum Ada Riwayat Produksi"
                description="Belum ada batch produksi harian yang tercatat atau sesuai filter tanggal/SPPG."
                :resetUrl="(request('sppg_id') || request('date')) ? route('productions.index') : null"
                :actionUrl="route('productions.create')"
                actionLabel="Input Produksi Baru" />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[540px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4 whitespace-nowrap">Tanggal Masak</th>
                            <th class="py-3 px-3.5">Fasilitas SPPG</th>
                            <th class="py-3 px-3.5">Menu Hidangan</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Rencana</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Realisasi</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Terkirim</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Sisa Batch</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-[#F9F8F5]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($productions as $prod)
                        <tr class="sl-row group">
                            <td class="py-3.5 px-4 whitespace-nowrap tabular-nums">
                                <span class="font-mono font-medium text-[#141413] block">{{ $prod->production_date->format('d/m/Y') }}</span>
                                <span class="text-[10.5px] text-[#8C8A82]">{{ $prod->creator->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 font-medium text-[#575651] max-w-[180px]">
                                <span class="block truncate" title="{{ $prod->sppg->name ?? '-' }}">{{ $prod->sppg->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 max-w-[220px]">
                                <span class="font-semibold text-[#141413] block truncate" title="{{ $prod->menu->name ?? '-' }}">{{ $prod->menu->name ?? '-' }}</span>
                                <span class="text-[10.5px] text-[#8C8A82]">{{ $prod->menu->packaging_type ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono text-[#575651] whitespace-nowrap tabular-nums">{{ number_format($prod->planned_portions, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono font-semibold text-[#0D5C46] whitespace-nowrap tabular-nums">{{ number_format($prod->actual_portions, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono text-[#141413] whitespace-nowrap tabular-nums">{{ number_format($prod->distributed_portions, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono whitespace-nowrap tabular-nums">
                                @if($prod->remaining_portions > 0)
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#B45309]"><span class="w-1.5 h-1.5 rounded-full bg-[#B45309]"></span>{{ number_format($prod->remaining_portions, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-[#8C8A82]">Habis</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-white group-hover:bg-[#F9F8F5]">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('productions.show', $prod) }}" class="sl-btn-secondary btn-press px-2.5 py-1 rounded-lg text-[11.5px] font-medium">Kelola &rarr;</a>
                                    @if(Auth::user()->isAdmin() || (Auth::user()->isSppg() && Auth::user()->sppg_id === $prod->sppg_id))
                                    <a href="{{ route('productions.edit', $prod) }}" class="btn-press p-1.5 text-[#8C8A82] hover:text-[#141413] hover:bg-[#EFECE5] rounded-lg transition-colors" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                                    </a>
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
                @foreach($productions as $prod)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[10.5px] font-mono text-[#8C8A82] tabular-nums">{{ $prod->production_date->format('d/m/Y') }} &middot; {{ $prod->sppg->name ?? '-' }}</span>
                            <h4 class="text-sm font-semibold text-[#141413] truncate mt-0.5">{{ $prod->menu->name ?? '-' }}</h4>
                        </div>
                        <span class="font-mono text-[11px] font-semibold whitespace-nowrap {{ $prod->remaining_portions > 0 ? 'text-[#B45309]' : 'text-[#8C8A82]' }}">
                            {{ $prod->remaining_portions > 0 ? number_format($prod->remaining_portions, 0, ',', '.') . ' sisa' : 'Habis' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-3 divide-x divide-[#E7E5DE] rounded-xl bg-[#F9F8F5] border border-[#E7E5DE] py-2 text-[11px] font-mono tabular-nums text-center">
                        <div><span class="text-[10px] text-[#8C8A82] font-sans block">Rencana</span><strong class="font-semibold text-[#141413]">{{ number_format($prod->planned_portions, 0, ',', '.') }}</strong></div>
                        <div><span class="text-[10px] text-[#8C8A82] font-sans block">Realisasi</span><strong class="font-semibold text-[#0D5C46]">{{ number_format($prod->actual_portions, 0, ',', '.') }}</strong></div>
                        <div><span class="text-[10px] text-[#8C8A82] font-sans block">Terkirim</span><strong class="font-semibold text-[#141413]">{{ number_format($prod->distributed_portions, 0, ',', '.') }}</strong></div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('productions.show', $prod) }}" class="sl-btn-primary btn-press flex-1 min-h-[44px] inline-flex items-center justify-center rounded-[10px] text-xs font-semibold">Kelola Batch</a>
                        @if(Auth::user()->isAdmin() || (Auth::user()->isSppg() && Auth::user()->sppg_id === $prod->sppg_id))
                        <a href="{{ route('productions.edit', $prod) }}" class="sl-btn-secondary btn-press min-h-[44px] px-4 inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Edit</a>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>

            @if($productions->hasPages())
            <div class="px-4 py-3.5 border-t border-[#EFECE5]">{{ $productions->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
