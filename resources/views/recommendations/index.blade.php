@extends('layouts.app', ['title' => 'Rekomendasi Kuota', 'header' => 'Smart Quota Sekolah'])

@section('content')
<div class="space-y-6" data-reveal-group>

    <!-- De-Boxed Header -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-5 border-b border-[#EFECE5]">
        <div class="max-w-2xl">
            <p class="font-mono text-[10.5px] uppercase tracking-[0.1em] text-[#8C8A82]">Analitik &middot; Smart Quota</p>
            <h1 class="sl-mask-reveal mt-1 text-2xl font-semibold tracking-[-0.03em] text-[#141413]">Rekomendasi Penyesuaian Kuota Porsi</h1>
            <p class="text-xs text-[#575651] mt-1 leading-relaxed">
                Evaluasi historis rasio sisa makanan per sekolah sasaran. Sekolah dengan rasio sisa tinggi (&gt;15%) menerima rekomendasi koreksi kuota untuk menekan pemborosan pangan.
            </p>
        </div>
        <span class="font-mono text-[11px] text-[#0D5C46] bg-[#EDF5F1] px-3 py-1.5 rounded-full whitespace-nowrap self-start md:self-auto">
            Smart Quota Engine
        </span>
    </div>

    <!-- Hairline Evaluation Ledger -->
    <div data-reveal class="sl-surface overflow-hidden">
        @if(empty($recommendations))
            <x-empty-state
                title="Belum Ada Data Evaluasi"
                description="Belum ada data sekolah yang memiliki riwayat penerimaan atau sisa pangan untuk dievaluasi." />
        @else
            <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[540px]">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                        <tr>
                            <th class="py-3 px-4 whitespace-nowrap">Sekolah Sasaran</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Kuota Riil</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Diterima</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Sisa</th>
                            <th class="py-3 px-3.5 text-center whitespace-nowrap">Rasio Sisa</th>
                            <th class="py-3 px-3.5">Evaluasi</th>
                            <th class="py-3 px-3 text-right whitespace-nowrap">Rekomendasi</th>
                            @if(Auth::user()->isAdmin())
                            <th class="py-3 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-[#F9F8F5]">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                        @foreach($recommendations as $rec)
                        <tr class="sl-row group">
                            <td class="py-3.5 px-4 max-w-[200px]">
                                <span class="font-semibold text-[#141413] block truncate" title="{{ $rec['school']->name }}">{{ $rec['school']->name }}</span>
                                <span class="text-[10px] font-mono text-[#8C8A82] tabular-nums">NPSN {{ $rec['school']->npsn }}</span>
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono font-semibold text-[#141413] whitespace-nowrap tabular-nums">{{ number_format($rec['current_quota'], 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono text-[#575651] whitespace-nowrap tabular-nums">{{ number_format($rec['total_received'], 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3 text-right font-mono font-semibold text-[#C23030] whitespace-nowrap tabular-nums">{{ number_format($rec['total_wasted'], 0, ',', '.') }}</td>
                            <td class="py-3.5 px-3.5 text-center font-mono whitespace-nowrap tabular-nums">
                                <span class="font-semibold {{ $rec['waste_rate'] > 10 ? 'text-[#C23030]' : ($rec['waste_rate'] > 5 ? 'text-[#B45309]' : 'text-[#0D5C46]') }}">{{ $rec['waste_rate'] }}%</span>
                                <div class="w-16 mx-auto bg-[#EFECE5] rounded-full h-[3px] mt-1.5 overflow-hidden" aria-hidden="true">
                                    <div class="h-full rounded-full mbg-progress-fill {{ $rec['waste_rate'] > 10 ? 'bg-[#C23030]' : ($rec['waste_rate'] > 5 ? 'bg-[#B45309]' : 'bg-[#0D5C46]') }}"
                                         data-progress-fill="{{ min(100, max(2, (float) $rec['waste_rate'])) }}"></div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3.5 max-w-xs">
                                <span class="font-semibold text-[#141413] block">{{ $rec['status'] }}</span>
                                <span class="text-[11px] text-[#8C8A82] line-clamp-2" title="{{ $rec['action_text'] }}">{{ $rec['action_text'] }}</span>
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono whitespace-nowrap tabular-nums">
                                <span class="text-sm font-semibold {{ $rec['recommended_quota'] < $rec['current_quota'] ? 'text-[#B45309]' : 'text-[#0D5C46]' }}">
                                    {{ number_format($rec['recommended_quota'], 0, ',', '.') }}
                                </span>
                                @if($rec['recommended_quota'] < $rec['current_quota'])
                                    <span class="text-[10px] text-[#B45309] block">-{{ $rec['current_quota'] - $rec['recommended_quota'] }} porsi</span>
                                @else
                                    <span class="text-[10px] text-[#8C8A82] block">Optimal</span>
                                @endif
                            </td>
                            @if(Auth::user()->isAdmin())
                            <td class="py-3.5 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-white group-hover:bg-[#F9F8F5]">
                                @if($rec['recommended_quota'] != $rec['current_quota'])
                                <form action="{{ route('recommendations.apply', $rec['school']) }}" method="POST"
                                      onsubmit="return window.mbgConfirmForm(event, { title: 'Terapkan Rekomendasi Kuota Baru', message: 'Kuota porsi {{ $rec['school']->name }} akan diperbarui dari {{ $rec['current_quota'] }} menjadi {{ $rec['recommended_quota'] }} siswa/hari.', confirmText: 'Terapkan Kuota Baru', tone: 'primary' })">
                                    @csrf
                                    <input type="hidden" name="new_quota" value="{{ $rec['recommended_quota'] }}">
                                    <button type="submit" class="sl-btn-primary btn-press px-3 py-1.5 rounded-lg text-[11px] font-semibold">Terapkan</button>
                                </form>
                                @else
                                <span class="text-[11px] font-mono text-[#8C8A82]">Sesuai</span>
                                @endif
                            </td>
                            @endif
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Rows -->
            <div class="md:hidden divide-y divide-[#EFECE5]">
                @foreach($recommendations as $rec)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-[10px] font-mono text-[#8C8A82]">NPSN {{ $rec['school']->npsn }}</span>
                            <h4 class="text-sm font-semibold text-[#141413] truncate">{{ $rec['school']->name }}</h4>
                        </div>
                        <span class="font-mono text-xs font-semibold {{ $rec['waste_rate'] > 10 ? 'text-[#C23030]' : ($rec['waste_rate'] > 5 ? 'text-[#B45309]' : 'text-[#0D5C46]') }}">{{ $rec['waste_rate'] }}%</span>
                    </div>
                    <p class="text-xs text-[#575651]">{{ $rec['action_text'] }}</p>
                    <div class="grid grid-cols-3 divide-x divide-[#E7E5DE] rounded-xl bg-[#F9F8F5] border border-[#E7E5DE] py-2 text-[11px] font-mono tabular-nums text-center">
                        <div><span class="text-[10px] text-[#8C8A82] font-sans block">Kuota</span><strong class="font-semibold text-[#141413]">{{ number_format($rec['current_quota'], 0, ',', '.') }}</strong></div>
                        <div><span class="text-[10px] text-[#8C8A82] font-sans block">Sisa</span><strong class="font-semibold text-[#C23030]">{{ number_format($rec['total_wasted'], 0, ',', '.') }}</strong></div>
                        <div><span class="text-[10px] text-[#8C8A82] font-sans block">Usulan</span><strong class="font-semibold {{ $rec['recommended_quota'] < $rec['current_quota'] ? 'text-[#B45309]' : 'text-[#0D5C46]' }}">{{ number_format($rec['recommended_quota'], 0, ',', '.') }}</strong></div>
                    </div>
                    @if(Auth::user()->isAdmin() && $rec['recommended_quota'] != $rec['current_quota'])
                    <form action="{{ route('recommendations.apply', $rec['school']) }}" method="POST"
                          onsubmit="return window.mbgConfirmForm(event, { title: 'Terapkan Rekomendasi Kuota Baru', message: 'Kuota {{ $rec['school']->name }} akan diperbarui menjadi {{ $rec['recommended_quota'] }} siswa/hari.', confirmText: 'Terapkan Kuota Baru', tone: 'primary' })">
                        @csrf
                        <input type="hidden" name="new_quota" value="{{ $rec['recommended_quota'] }}">
                        <button type="submit" class="sl-btn-primary btn-press w-full min-h-[44px] rounded-[10px] text-xs font-semibold">Terapkan Kuota ({{ $rec['recommended_quota'] }} porsi)</button>
                    </form>
                    @endif
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
