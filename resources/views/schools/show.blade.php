@extends('layouts.app', ['title' => 'Detail Sekolah', 'header' => 'Detail Sekolah Penerima'])

@section('content')
<div class="space-y-6" data-reveal-group>

    <!-- De-Boxed Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div class="min-w-0">
            <div class="flex items-center gap-2 font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">
                <a href="{{ route('schools.index') }}" class="hover:text-[#141413] transition-colors">Master Sekolah</a>
                <span>/</span>
                <span class="text-[#0D5C46] font-semibold tabular-nums">NPSN {{ $school->npsn }}</span>
            </div>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">{{ $school->name }}</h1>
            <p class="text-xs text-[#575651] mt-1">{{ $school->address }}</p>
        </div>

        <div class="flex items-center gap-2 flex-shrink-0">
            @if(Auth::user()->isAdmin())
            <a href="{{ route('schools.edit', $school) }}" class="sl-btn-ink btn-press h-10 px-4 text-xs font-semibold rounded-[10px] inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                <span>Edit Sekolah</span>
            </a>
            @endif
            <a href="{{ route('schools.index') }}" class="sl-btn-secondary btn-press h-10 px-3.5 text-xs font-medium rounded-[10px] inline-flex items-center gap-1.5 text-[#575651]">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    <!-- Unified 4-Column Metadata Strip -->
    <div data-reveal class="sl-surface grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 divide-x-0 sm:divide-x divide-[#EFECE5] overflow-hidden">
        <div class="p-4 sm:p-5">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Kuota Siswa Aktif</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] text-[#141413] font-mono tabular-nums">{{ number_format($school->student_quota, 0, ',', '.') }} <span class="text-xs font-sans font-normal text-[#8C8A82]">siswa</span></p>
        </div>
        <div class="p-4 sm:p-5 border-l border-[#EFECE5] sm:border-l-0">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Koordinator UKS</p>
            <p class="mt-1.5 text-sm font-semibold text-[#141413] truncate">{{ $school->pic_name }}</p>
            <p class="text-[11px] text-[#8C8A82] mt-0.5">Penanggung jawab lapangan</p>
        </div>
        <div class="p-4 sm:p-5 border-t lg:border-t-0 border-[#EFECE5]">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Kontak Telepon</p>
            <p class="mt-1.5 text-sm font-mono font-semibold text-[#141413] tabular-nums">{{ $school->phone }}</p>
            <p class="text-[11px] text-[#8C8A82] mt-0.5">Jalur koordinasi</p>
        </div>
        <div class="p-4 sm:p-5 border-t lg:border-t-0 border-l border-[#EFECE5] lg:border-l-0">
            <p class="font-mono text-[10px] uppercase tracking-[0.08em] text-[#8C8A82]">Petugas Sekolah</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-[-0.03em] text-[#0D5C46] font-mono tabular-nums">{{ $school->users->count() }} <span class="text-xs font-sans font-normal text-[#8C8A82]">akun</span></p>
        </div>
    </div>

    <!-- Recent Distributions Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-[#EFECE5]">
            <h2 class="text-sm font-semibold text-[#141413] tracking-[-0.015em]">Riwayat Pengiriman &amp; Penerimaan Terakhir</h2>
            <p class="text-[11px] text-[#8C8A82] mt-0.5">Logistik pengiriman makanan bergizi ke {{ $school->name }}</p>
        </div>

        @if($recentDistributions->isEmpty())
            <x-empty-state
                title="Belum Ada Riwayat Distribusi"
                description="Belum ada pengiriman makanan bergizi yang tercatat untuk sekolah ini." />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[420px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4 whitespace-nowrap">Tanggal &amp; SPPG</th>
                            <th class="py-3 px-3.5">Menu Makanan</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Dikirim</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Diterima</th>
                            <th class="py-3 px-3 whitespace-nowrap">Status</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap">Sisa Makanan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($recentDistributions as $dist)
                        <tr class="sl-row">
                            <td class="py-3.5 px-4 whitespace-nowrap tabular-nums">
                                <span class="font-mono font-medium text-[#141413] block">{{ $dist->created_at->format('d/m/Y') }}</span>
                                <span class="text-[10.5px] text-[#8C8A82]">{{ $dist->production->sppg->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-3.5 font-semibold text-[#141413] max-w-xs"><span class="block truncate" title="{{ $dist->production->menu->name ?? '-' }}">{{ $dist->production->menu->name ?? '-' }}</span></td>
                            <td class="py-3.5 px-3 text-right font-mono font-medium text-[#141413] whitespace-nowrap tabular-nums">{{ number_format($dist->sent_portions, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono whitespace-nowrap tabular-nums">
                                @if($dist->received_portions !== null)
                                    <span class="font-semibold text-[#0D5C46]">{{ number_format($dist->received_portions, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-[#8C8A82] font-sans italic">Belum</span>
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
                            <td class="py-3.5 px-4 text-right font-mono whitespace-nowrap tabular-nums">
                                @if($dist->foodWaste)
                                    <span class="font-semibold text-[#C23030]">{{ $dist->foodWaste->wasted_portions }} porsi</span>
                                    <span class="text-[10px] text-[#8C8A82] block">{{ $dist->foodWaste->wasted_weight_kg }} kg</span>
                                @else
                                    <span class="text-[#8C8A82]">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-[#EFECE5]">
                @foreach($recentDistributions as $dist)
                <div class="p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-mono text-[10.5px] text-[#8C8A82] tabular-nums">{{ $dist->created_at->format('d/m/Y') }} &middot; {{ $dist->production->sppg->name ?? '-' }}</span>
                            <p class="text-xs font-semibold text-[#141413] truncate mt-0.5">{{ $dist->production->menu->name ?? '-' }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-medium whitespace-nowrap {{ $dist->status === 'Diterima' ? 'text-[#0D5C46]' : 'text-[#575651]' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $dist->status === 'Diterima' ? 'bg-[#0D5C46]' : ($dist->status === 'Dalam Perjalanan' ? 'bg-[#0D5C46] mbg-live-pulse' : 'bg-[#B45309]') }}"></span>
                            <span>{{ $dist->status }}</span>
                        </span>
                    </div>
                    <div class="flex items-center justify-between font-mono text-[11px] text-[#575651] tabular-nums">
                        <span>Kirim <strong class="text-[#141413]">{{ number_format($dist->sent_portions, 0, ',', '.') }}</strong></span>
                        <span>Terima <strong class="text-[#0D5C46]">{{ $dist->received_portions !== null ? number_format($dist->received_portions, 0, ',', '.') : '—' }}</strong></span>
                        <span>Sisa <strong class="text-[#C23030]">{{ $dist->foodWaste ? $dist->foodWaste->wasted_portions : '—' }}</strong></span>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
