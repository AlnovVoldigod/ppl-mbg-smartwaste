@extends('layouts.app', ['title' => 'Kemasan & Wadah', 'header' => 'Sirkulasi Wadah & Sampah Kemasan'])

@section('content')
@php $canManagePackaging = Auth::user()->isAdmin() || Auth::user()->isSppg(); @endphp
<div class="space-y-6" data-reveal-group>

    <!-- De-Boxed Header + Inline Filters -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div>
            <p class="font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">Limbah &middot; Penjemputan Wadah SPPG (SDG 12)</p>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Wadah Guna Ulang &amp; Kemasan</h1>
            <p class="text-xs text-[#575651] mt-1">
                @if($canManagePackaging)
                    Penjemputan, pencatatan, dan pengesahan pengembalian wadah guna ulang (ompreng) oleh Petugas SPPG
                @else
                    Pantau status penjemputan dan pengembalian wadah guna ulang sekolah Anda (dikonfirmasi oleh Petugas SPPG saat penjemputan)
                @endif
            </p>
        </div>

        <form method="GET" action="{{ route('packaging-wastes.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:flex items-center gap-2 w-full lg:w-auto">
            <select name="return_status" onchange="this.form.submit()" class="sl-input w-full lg:w-auto h-10 px-3 text-xs">
                <option value="">Semua Status Wadah</option>
                <option value="Lengkap" {{ request('return_status') === 'Lengkap' ? 'selected' : '' }}>Lengkap</option>
                <option value="Dikembalikan Sebagian" {{ request('return_status') === 'Dikembalikan Sebagian' ? 'selected' : '' }}>Sebagian</option>
                <option value="Belum Dikembalikan" {{ request('return_status') === 'Belum Dikembalikan' ? 'selected' : '' }}>Belum Kembali</option>
            </select>

            <select name="verified" onchange="this.form.submit()" class="sl-input w-full lg:w-auto h-10 px-3 text-xs">
                <option value="">Semua Verifikasi</option>
                <option value="1" {{ request('verified') === '1' ? 'selected' : '' }}>Terverifikasi SPPG</option>
                <option value="0" {{ request('verified') === '0' ? 'selected' : '' }}>Belum Diverifikasi</option>
            </select>

            @if($canManagePackaging)
            <a href="{{ route('packaging-wastes.create') }}" class="sl-btn-primary btn-press sm:col-span-2 lg:col-span-1 h-10 inline-flex items-center justify-center gap-1.5 px-4 text-xs font-semibold rounded-[10px] whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                <span>Catat Penjemputan</span>
            </a>
            @endif
        </form>
    </div>

    @if(!$canManagePackaging)
    <div data-reveal class="px-4 py-3 rounded-xl bg-[#F9F8F5] border border-[#E7E5DE] flex items-center gap-2.5 text-xs text-[#575651]">
        <span class="w-2 h-2 rounded-full bg-[#0D5C46] flex-shrink-0"></span>
        <span><strong class="font-semibold text-[#141413]">Mode Pantau Sekolah:</strong> Konfirmasi penerimaan makanan dilakukan di menu <em>Konfirmasi Penerimaan</em>, sedangkan penjemputan &amp; verifikasi jumlah wadah kembali dikonfirmasi oleh <strong>Petugas SPPG</strong>.</span>
    </div>
    @endif

    <!-- Hairline Packaging Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        @if($packagingWastes->isEmpty())
            <x-empty-state
                title="Belum Ada Riwayat Kemasan & Wadah"
                description="Belum ada data sirkulasi wadah guna ulang atau kemasan yang tercatat sesuai filter."
                :resetUrl="(request('return_status') || request('verified') !== null) ? route('packaging-wastes.index') : null"
                :actionUrl="$canManagePackaging ? route('packaging-wastes.create') : null"
                actionLabel="Catat Penjemputan" />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[540px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-3.5 whitespace-nowrap">Tanggal</th>
                            <th class="py-3 px-3">Sekolah &amp; Menu</th>
                            <th class="py-3 px-2.5 text-right whitespace-nowrap">Wadah Kirim</th>
                            <th class="py-3 px-2.5 text-right whitespace-nowrap">Wadah Kembali</th>
                            <th class="py-3 px-3 whitespace-nowrap">Status Wadah</th>
                            <th class="py-3 px-2.5 text-right whitespace-nowrap">Sekali Pakai</th>
                            <th class="py-3 px-2.5 whitespace-nowrap">Verifikasi SPPG</th>
                            @if($canManagePackaging)
                            <th class="py-3 px-3.5 text-right whitespace-nowrap mbg-sticky-action-col bg-[#F9F8F5]">Aksi SPPG</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($packagingWastes as $pw)
                        <tr class="sl-row group {{ session('highlighted_packaging_id') == $pw->id ? 'mbg-row-flash' : '' }}">
                            <td class="py-3.5 px-3.5 whitespace-nowrap font-mono tabular-nums">
                                <span class="font-medium text-[#141413] block">{{ $pw->recorded_date->format('d/m/Y') }}</span>
                                <span class="text-[10px] text-[#8C8A82]">#DIST-{{ str_pad($pw->distribution_id, 5, '0', STR_PAD_LEFT) }}</span>
                            </td>
                            <td class="py-3.5 px-3 max-w-[195px]">
                                <span class="font-semibold text-[#141413] block truncate" title="{{ $pw->distribution->school->name ?? '-' }}">{{ $pw->distribution->school->name ?? '-' }}</span>
                                <span class="text-[11px] text-[#8C8A82] block truncate" title="{{ $pw->distribution->production->menu->name ?? '-' }}">{{ $pw->distribution->production->menu->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-2.5 text-right font-mono font-semibold text-[#141413] whitespace-nowrap tabular-nums">
                                {{ number_format($pw->reusable_containers_sent, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-2.5 text-right font-mono whitespace-nowrap tabular-nums">
                                @if($pw->reusable_containers_sent > 0)
                                    <span class="font-semibold {{ $pw->reusable_containers_returned == $pw->reusable_containers_sent ? 'text-[#0D5C46]' : 'text-[#B45309]' }}">
                                        {{ number_format($pw->reusable_containers_returned, 0, ',', '.') }}
                                    </span>
                                    <div class="w-16 ml-auto bg-[#EFECE5] rounded-full h-[3px] mt-1.5 overflow-hidden" aria-hidden="true">
                                        <div class="bg-[#0D5C46] h-full rounded-full mbg-progress-fill" data-progress-fill="{{ min(100, round(($pw->reusable_containers_returned / $pw->reusable_containers_sent) * 100)) }}"></div>
                                    </div>
                                @else
                                    <span class="text-[#8C8A82]">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 whitespace-nowrap">
                                @if($pw->reusable_containers_sent == 0)
                                    <span class="text-[11px] text-[#8C8A82]">Sekali Pakai</span>
                                @elseif($pw->return_status === 'Lengkap')
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#0D5C46]"><span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>Lengkap</span>
                                @elseif($pw->return_status === 'Dikembalikan Sebagian')
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#B45309]"><span class="w-1.5 h-1.5 rounded-full bg-[#B45309]"></span>Kurang {{ $pw->reusable_containers_sent - $pw->reusable_containers_returned }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#C23030]"><span class="w-1.5 h-1.5 rounded-full bg-[#C23030]"></span>Belum Dijemput</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-2.5 text-right font-mono whitespace-nowrap tabular-nums">
                                @if($pw->single_use_waste_count > 0 || $pw->single_use_waste_kg > 0)
                                    <span class="font-medium text-[#141413]">{{ $pw->single_use_waste_count }}</span>
                                    <span class="text-[10px] text-[#8C8A82] block">{{ $pw->single_use_waste_kg }} kg</span>
                                @else
                                    <span class="text-[#8C8A82]">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-2.5 whitespace-nowrap">
                                @if($pw->verified_by_sppg)
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#0D5C46]"><span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>Sah SPPG</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#8C8A82]"><span class="w-1.5 h-1.5 rounded-full bg-[#D4D1C7]"></span>Menunggu SPPG</span>
                                @endif
                            </td>
                            @if($canManagePackaging)
                            <td class="py-3.5 px-3.5 text-right whitespace-nowrap mbg-sticky-action-col bg-white group-hover:bg-[#F9F8F5]">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($pw->distribution?->status === 'Diterima')
                                        <a href="{{ route('packaging-wastes.edit', $pw) }}" class="sl-btn-secondary btn-press px-2.5 py-1 rounded-lg text-[11px] font-medium">Catat Wadah</a>
                                        @if(!$pw->verified_by_sppg && $pw->reusable_containers_sent > 0)
                                        <form action="{{ route('packaging-wastes.verifyReturn', $pw) }}" method="POST" class="inline">
                                            @csrf
                                            @if($pw->reusable_containers_returned == 0)
                                            <input type="hidden" name="mark_full_returned" value="1">
                                            @endif
                                            <button type="submit" data-loading-text="..." class="sl-btn-primary btn-press px-2.5 py-1 rounded-lg text-[11px] font-semibold">
                                                {{ $pw->reusable_containers_returned > 0 ? 'Sahkan' : 'Sahkan Lengkap' }}
                                            </button>
                                        </form>
                                        @endif
                                    @else
                                        <span class="text-[10.5px] font-mono text-[#8C8A82]">Tunggu Terima Sekolah</span>
                                    @endif
                                </div>
                            </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Rows -->
            <div class="md:hidden divide-y divide-[#EFECE5]">
                @foreach($packagingWastes as $pw)
                <div class="p-4 space-y-3 {{ session('highlighted_packaging_id') == $pw->id ? 'mbg-row-flash' : '' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[10.5px] font-mono text-[#8C8A82] tabular-nums">#DIST-{{ str_pad($pw->distribution_id, 5, '0', STR_PAD_LEFT) }} &middot; {{ $pw->recorded_date->format('d/m/Y') }}</span>
                            <h4 class="text-sm font-semibold text-[#141413] truncate mt-0.5">{{ $pw->distribution->school->name ?? '-' }}</h4>
                            <p class="text-[11px] text-[#575651] truncate">{{ $pw->distribution->production->menu->name ?? '-' }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-medium whitespace-nowrap {{ $pw->verified_by_sppg ? 'text-[#0D5C46]' : 'text-[#8C8A82]' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $pw->verified_by_sppg ? 'bg-[#0D5C46]' : 'bg-[#D4D1C7]' }}"></span>
                            <span>{{ $pw->verified_by_sppg ? 'Sah SPPG' : 'Menunggu' }}</span>
                        </span>
                    </div>

                    <div class="grid grid-cols-3 divide-x divide-[#E7E5DE] rounded-xl bg-[#F9F8F5] border border-[#E7E5DE] py-2 text-[11px] font-mono tabular-nums text-center">
                        <div><span class="text-[10px] text-[#8C8A82] font-sans block">Kirim</span><strong class="font-semibold text-[#141413]">{{ number_format($pw->reusable_containers_sent, 0, ',', '.') }}</strong></div>
                        <div><span class="text-[10px] text-[#8C8A82] font-sans block">Kembali</span><strong class="font-semibold text-[#0D5C46]">{{ number_format($pw->reusable_containers_returned, 0, ',', '.') }}</strong></div>
                        <div><span class="text-[10px] text-[#8C8A82] font-sans block">Sekali Pakai</span><strong class="font-semibold text-[#141413]">{{ $pw->single_use_waste_kg }} kg</strong></div>
                    </div>

                    @if($canManagePackaging && $pw->distribution?->status === 'Diterima')
                    <div class="flex items-center gap-2">
                        <a href="{{ route('packaging-wastes.edit', $pw) }}" class="sl-btn-secondary btn-press flex-1 min-h-[44px] inline-flex items-center justify-center rounded-[10px] text-xs font-medium">Catat Wadah</a>
                        @if(!$pw->verified_by_sppg && $pw->reusable_containers_sent > 0)
                        <form action="{{ route('packaging-wastes.verifyReturn', $pw) }}" method="POST" class="flex-1">
                            @csrf
                            @if($pw->reusable_containers_returned == 0)
                            <input type="hidden" name="mark_full_returned" value="1">
                            @endif
                            <button type="submit" data-loading-text="..." class="sl-btn-primary btn-press w-full min-h-[44px] rounded-[10px] text-xs font-semibold">
                                {{ $pw->reusable_containers_returned > 0 ? 'Sahkan Fisik' : 'Sahkan Lengkap' }}
                            </button>
                        </form>
                        @endif
                    </div>
                    @endif
                </div>
                @endforeach
            </div>

            @if($packagingWastes->hasPages())
            <div class="px-4 py-3.5 border-t border-[#EFECE5]">{{ $packagingWastes->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
