@extends('layouts.app', ['title' => 'Pusat Kendali', 'header' => 'Pusat Kendali Operasional'])

@php
    $buildSparkline = static function (array $series): string {
        $slice = array_values(array_slice($series, -7));
        $count = count($slice);
        if ($count === 0) return '0,15 64,15';
        if ($count === 1) return '0,11 64,11';
        $max = max($slice);
        $min = min($slice);
        $span = max(1, $max - $min);
        $points = [];
        foreach ($slice as $i => $val) {
            $x = round(($i / ($count - 1)) * 64, 1);
            $y = $max === $min ? 11.0 : round(17 - (($val - $min) / $span) * 14, 1);
            $points[] = "{$x},{$y}";
        }
        return implode(' ', $points);
    };

    $producedSpark = $buildSparkline($chartProduced ?? []);
    $distributedSpark = $buildSparkline($chartDistributed ?? []);
    $wastedSpark = $buildSparkline($chartWasted ?? []);
    $distFulfillmentPct = $totalProduced > 0 ? min(100, round(($totalDistributed / $totalProduced) * 100, 1)) : null;

    $authUser = Auth::user();
    $step = $dailyOps['stepper'] ?? [
        'produced_portions' => 0,
        'production_batches' => 0,
        'dikemas_count' => 0,
        'in_transit_count' => 0,
        'active_shipping_count' => 0,
        'received_today_count' => 0,
        'today_waste_portions' => 0,
        'unverified_packaging_count' => 0,
        'verified_packaging_today' => 0,
    ];
    $packedDistributions = $dailyOps['packedDistributions'] ?? collect();
    $unverifiedPackagings = $dailyOps['unverifiedPackagings'] ?? collect();
    $incomingSchoolDistributions = $dailyOps['incomingSchoolDistributions'] ?? collect();
    $latestReceivedForWaste = $dailyOps['latestReceivedForWaste'] ?? null;
    $latestPackagingForUpdate = $dailyOps['latestPackagingForUpdate'] ?? null;
    $adminAlerts = $dailyOps['adminAlerts'] ?? [
        'pending_distributions' => 0,
        'high_waste_schools' => 0,
        'quota_adjustments' => 0,
        'unverified_packaging' => 0,
    ];

    $completedStages = 0;
    if ($step['produced_portions'] > 0) $completedStages++;
    if ($step['active_shipping_count'] > 0 || $step['received_today_count'] > 0) $completedStages++;
    if ($step['received_today_count'] > 0) $completedStages++;
    if ($step['today_waste_portions'] > 0 || $step['verified_packaging_today'] > 0) $completedStages++;
    $stepperProgressPct = max(8, min(100, (int) round(($completedStages / 4) * 100)));

    $stage1Url = $authUser->isSekolah() ? route('school-receipts.index') : route('productions.index');
    $stage2Url = $authUser->isSekolah() ? route('school-receipts.index') : route('distributions.index');
    $stage3Url = $authUser->isSppg() ? route('distributions.index', ['status' => 'Dalam Perjalanan']) : route('school-receipts.index');
    $stage4Url = $step['unverified_packaging_count'] > 0
        ? route('packaging-wastes.index', ['verified' => '0'])
        : route('food-wastes.index');

    $unitLabel = $authUser->sppg->name ?? $authUser->school->name ?? 'Koridor Operasional Surabaya–Sidoarjo';
    $wasteCreateUrl = $latestReceivedForWaste
        ? route('food-wastes.create', ['distribution_id' => $latestReceivedForWaste->id])
        : route('food-wastes.create');
    $packagingQuickUrl = $latestPackagingForUpdate
        ? route('packaging-wastes.edit', $latestPackagingForUpdate->id)
        : route('packaging-wastes.create');
@endphp

@section('content')
<div class="space-y-7" data-reveal-group>

    <!-- 1. DE-BOXED EDITORIAL HEADER + INLINE PERIOD SWITCHER & PRIMARY CTA -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div class="min-w-0">
            <p class="font-mono text-[11px] uppercase tracking-[0.1em] text-[#8C8A82] flex items-center gap-2 flex-wrap">
                <span>{{ now()->format('d M Y') }}</span>
                <span class="text-[#D4D1C7]">&middot;</span>
                <span class="text-[#575651] truncate max-w-[280px] sm:max-w-none">{{ $unitLabel }}</span>
            </p>
            <h1 class="sl-mask-reveal mt-1 text-2xl sm:text-[28px] font-semibold tracking-[-0.03em] text-[#141413] leading-tight">
                Pusat Kendali <span class="font-editorial italic font-normal text-[#0D5C46] text-[1.12em]">Operasional</span>
            </h1>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-shrink-0">
            <!-- Physical Spring Segmented Period Control -->
            <div x-data="mbgSlidingPill({ key: 'dashboard-period' })"
                 data-sliding-tabs
                 data-sliding-key="dashboard-period"
                 class="mbg-sliding-track inline-flex items-center gap-0.5 bg-[#F3F2EE] p-1 rounded-[10px] border border-[#E7E5DE] text-xs font-medium overflow-x-auto no-scrollbar max-w-full">
                <div x-ref="pill" data-sliding-pill :style="pillStyle()" class="mbg-sliding-pill bg-white rounded-[7px]" aria-hidden="true"></div>

                <a href="{{ route('dashboard', ['range' => 'today']) }}"
                   data-sliding-item
                   data-active="{{ $range === 'today' ? 'true' : 'false' }}"
                   class="mbg-sliding-item btn-press whitespace-nowrap flex-shrink-0 min-h-[34px] sm:min-h-[30px] inline-flex items-center justify-center px-3 rounded-[7px] transition-colors {{ $range === 'today' ? 'text-[#141413] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                    Hari Ini
                </a>
                <a href="{{ route('dashboard', ['range' => '7days']) }}"
                   data-sliding-item
                   data-active="{{ in_array($range, ['7days', '7d']) ? 'true' : 'false' }}"
                   class="mbg-sliding-item btn-press whitespace-nowrap flex-shrink-0 min-h-[34px] sm:min-h-[30px] inline-flex items-center justify-center px-3 rounded-[7px] transition-colors {{ in_array($range, ['7days', '7d']) ? 'text-[#141413] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                    7 Hari
                </a>
                <a href="{{ route('dashboard', ['range' => '30days']) }}"
                   data-sliding-item
                   data-active="{{ in_array($range, ['30days', '30d']) ? 'true' : 'false' }}"
                   class="mbg-sliding-item btn-press whitespace-nowrap flex-shrink-0 min-h-[34px] sm:min-h-[30px] inline-flex items-center justify-center px-3 rounded-[7px] transition-colors {{ in_array($range, ['30days', '30d']) ? 'text-[#141413] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                    30 Hari
                </a>
                <a href="{{ route('dashboard', ['range' => 'all']) }}"
                   data-sliding-item
                   data-active="{{ $range === 'all' ? 'true' : 'false' }}"
                   class="mbg-sliding-item btn-press whitespace-nowrap flex-shrink-0 min-h-[34px] sm:min-h-[30px] inline-flex items-center justify-center px-3 rounded-[7px] transition-colors {{ $range === 'all' ? 'text-[#141413] font-semibold' : 'text-[#575651] hover:text-[#141413]' }}">
                    Semua
                </a>
            </div>

            <!-- Single Role-Specific Primary CTA -->
            @if($authUser->isSppg())
                <a href="{{ route('productions.create') }}"
                   class="sl-btn-primary btn-press min-h-[42px] sm:min-h-[38px] inline-flex items-center justify-center gap-1.5 px-4 rounded-[10px] text-xs font-semibold whitespace-nowrap">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    <span>Catat Produksi Hari Ini</span>
                </a>
            @elseif($authUser->isSekolah())
                <a href="{{ $wasteCreateUrl }}"
                   class="sl-btn-primary btn-press min-h-[42px] sm:min-h-[38px] inline-flex items-center justify-center gap-1.5 px-4 rounded-[10px] text-xs font-semibold whitespace-nowrap">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                    <span>Catat Sisa Makanan + Foto</span>
                </a>
            @else
                <a href="{{ route('recommendations.index') }}"
                   class="sl-btn-ink btn-press min-h-[42px] sm:min-h-[38px] inline-flex items-center justify-center gap-1.5 px-4 rounded-[10px] text-xs font-semibold whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 text-[#34D399]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22"/></svg>
                    <span>Tinjau Rekomendasi Kuota</span>
                </a>
            @endif
        </div>
    </div>

    <!-- 2. UNIFIED HAIRLINE KPI LEDGER (Zero Cliché Pastel Icon-Box Cards!) -->
    <section data-reveal aria-label="Ringkasan Metrik Utama" class="border-y border-[#E7E5DE] grid grid-cols-2 lg:grid-cols-4">

        <!-- KPI 1: Total Produksi -->
        <div class="py-5 pr-4 lg:pr-6 border-b lg:border-b-0 border-r border-[#EFECE5] flex flex-col justify-between gap-2.5 min-w-0">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-medium text-[#8C8A82] truncate">Total Produksi</span>
                <span class="font-mono text-[10px] text-[#8C8A82] uppercase">Porsi</span>
            </div>
            <div class="flex items-end justify-between gap-2">
                <p class="text-[26px] sm:text-[32px] font-semibold tracking-[-0.035em] text-[#141413] leading-none tabular-nums count-up" data-target="{{ $totalProduced }}">0</p>
                <svg class="w-14 sm:w-16 h-5 text-[#141413] flex-shrink-0" viewBox="0 0 64 20" fill="none" aria-hidden="true">
                    <polyline class="sl-spark-line" points="{{ $producedSpark }}" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <p class="text-[11.5px] text-[#8C8A82] truncate">Siap saji dapur SPPG</p>
        </div>

        <!-- KPI 2: Terdistribusi -->
        <div class="py-5 pl-4 lg:px-6 border-b lg:border-b-0 lg:border-r border-[#EFECE5] flex flex-col justify-between gap-2.5 min-w-0">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-medium text-[#8C8A82] truncate">Terdistribusi</span>
                @if($distFulfillmentPct !== null)
                    <span class="font-mono text-[10.5px] font-medium text-[#0D5C46] tabular-nums">{{ number_format($distFulfillmentPct, 1, ',', '.') }}%</span>
                @endif
            </div>
            <div class="flex items-end justify-between gap-2">
                <p class="text-[26px] sm:text-[32px] font-semibold tracking-[-0.035em] text-[#141413] leading-none tabular-nums count-up" data-target="{{ $totalDistributed }}">0</p>
                <svg class="w-14 sm:w-16 h-5 text-[#0D5C46] flex-shrink-0" viewBox="0 0 64 20" fill="none" aria-hidden="true">
                    <polyline class="sl-spark-line" points="{{ $distributedSpark }}" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="flex items-center gap-2">
                <div class="flex-1 h-[3px] bg-[#EFECE5] rounded-full overflow-hidden" aria-hidden="true">
                    <div class="h-full bg-[#0D5C46] rounded-full mbg-progress-fill" data-progress-fill="{{ $distFulfillmentPct !== null ? round($distFulfillmentPct, 1) : 0 }}"></div>
                </div>
                <span class="text-[11px] text-[#8C8A82] whitespace-nowrap">ke sekolah</span>
            </div>
        </div>

        <!-- KPI 3: Sisa Pangan -->
        <div class="py-5 pr-4 lg:px-6 border-r border-[#EFECE5] flex flex-col justify-between gap-2.5 min-w-0">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-medium text-[#8C8A82] truncate">Sisa Pangan</span>
                @if($wastePercentage !== null)
                    <span class="font-mono text-[10.5px] font-medium tabular-nums {{ $wastePercentage > 10 ? 'text-[#C23030]' : 'text-[#575651]' }}">{{ number_format($wastePercentage, 1, ',', '.') }}%</span>
                @endif
            </div>
            <div class="flex items-end justify-between gap-2">
                <p class="text-[26px] sm:text-[32px] font-semibold tracking-[-0.035em] leading-none tabular-nums count-up {{ $totalWastedPortions > 0 ? 'text-[#C23030]' : 'text-[#141413]' }}" data-target="{{ $totalWastedPortions }}">0</p>
                <svg class="w-14 sm:w-16 h-5 text-[#C23030] flex-shrink-0" viewBox="0 0 64 20" fill="none" aria-hidden="true">
                    <polyline class="sl-spark-line" points="{{ $wastedSpark }}" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <p class="text-[11.5px] text-[#575651] font-mono tabular-nums truncate">{{ number_format($totalWastedKg, 2, ',', '.') }} kg tercatat</p>
        </div>

        <!-- KPI 4: Sirkulasi Wadah -->
        <div class="py-5 pl-4 lg:pl-6 flex flex-col justify-between gap-2.5 min-w-0">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-medium text-[#8C8A82] truncate">Sirkulasi Wadah</span>
                <span class="font-mono text-[10px] text-[#0D5C46]">SDG 12</span>
            </div>
            <div class="flex items-end justify-between gap-2">
                <p class="text-[26px] sm:text-[32px] font-semibold tracking-[-0.035em] text-[#0D5C46] leading-none tabular-nums">
                    @if($containerReturnRate !== null)
                        <span class="count-up" data-target="{{ $containerReturnRate }}" data-decimals="1">0</span><span class="text-lg font-medium">%</span>
                    @else
                        &mdash;
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if($containerReturnRate !== null)
                <div class="flex-1 h-[3px] bg-[#EFECE5] rounded-full overflow-hidden" aria-hidden="true">
                    <div class="h-full bg-[#0D5C46] rounded-full mbg-progress-fill" data-progress-fill="{{ round($containerReturnRate, 1) }}"></div>
                </div>
                @endif
                <span class="text-[11px] font-mono text-[#575651] tabular-nums whitespace-nowrap">{{ number_format($totalReturnedContainers, 0, ',', '.') }}/{{ number_format($totalSentContainers, 0, ',', '.') }}</span>
            </div>
        </div>
    </section>

    <!-- 3. SEAMLESS ARCHITECTURAL PIPELINE BAR ("Alur Operasional Hari Ini") -->
    <section data-reveal aria-label="Alur Operasional Hari Ini" class="rounded-2xl bg-[#F9F8F5] border border-[#E7E5DE] overflow-hidden">
        <!-- Top Animated Pine Progress Hairline -->
        <div class="h-[2.5px] bg-[#EAE8E1] w-full overflow-hidden" aria-hidden="true">
            <div class="h-full bg-[#0D5C46] mbg-progress-fill" data-progress-fill="{{ $stepperProgressPct }}"></div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 divide-x divide-[#E7E5DE]">
            <!-- Stage 01 -->
            <a href="{{ $stage1Url }}" class="btn-press group px-4 py-3.5 hover:bg-white transition-colors flex flex-col justify-between gap-1.5 min-w-0">
                <div class="flex items-center justify-between gap-1.5 min-w-0">
                    <span class="inline-flex items-center gap-1.5 min-w-0 flex-1">
                        <span class="font-mono text-[10px] font-semibold {{ $step['produced_portions'] > 0 ? 'text-[#0D5C46]' : 'text-[#8C8A82]' }} flex-shrink-0">01</span>
                        <span class="text-[11.5px] font-semibold text-[#141413] truncate">Produksi Dapur</span>
                    </span>
                    @if($step['produced_portions'] === 0 && !$authUser->isSekolah())
                        <span class="w-1.5 h-1.5 rounded-full bg-[#B45309] mbg-live-pulse flex-shrink-0" title="Belum tercatat hari ini"></span>
                    @elseif($step['produced_portions'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46] flex-shrink-0"></span>
                    @endif
                </div>
                <div class="flex items-baseline gap-1.5 min-w-0">
                    <span class="text-sm font-semibold text-[#141413] tabular-nums">{{ number_format($step['produced_portions'], 0, ',', '.') }}</span>
                    <span class="text-[11px] text-[#8C8A82] truncate">porsi &middot; {{ $step['production_batches'] }} batch</span>
                </div>
            </a>

            <!-- Stage 02 -->
            <a href="{{ $stage2Url }}" class="btn-press group px-4 py-3.5 hover:bg-white transition-colors flex flex-col justify-between gap-1.5 min-w-0">
                <div class="flex items-center justify-between gap-1.5 min-w-0">
                    <span class="inline-flex items-center gap-1.5 min-w-0 flex-1">
                        <span class="font-mono text-[10px] font-semibold {{ $step['active_shipping_count'] > 0 ? 'text-blue-700' : 'text-[#8C8A82]' }} flex-shrink-0">02</span>
                        <span class="text-[11.5px] font-semibold text-[#141413] truncate">Pengiriman Armada</span>
                    </span>
                    @if($step['active_shipping_count'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600 mbg-live-pulse flex-shrink-0" title="Aktif"></span>
                    @endif
                </div>
                <div class="flex items-baseline gap-1.5 min-w-0">
                    <span class="text-sm font-semibold text-[#141413] tabular-nums">{{ number_format($step['active_shipping_count'], 0, ',', '.') }}</span>
                    <span class="text-[11px] text-[#8C8A82] truncate">{{ $step['dikemas_count'] }} kemas &middot; {{ $step['in_transit_count'] }} jalan</span>
                </div>
            </a>

            <!-- Stage 03 -->
            <a href="{{ $stage3Url }}" class="btn-press group px-4 py-3.5 hover:bg-white transition-colors flex flex-col justify-between gap-1.5 min-w-0">
                <div class="flex items-center justify-between gap-1.5 min-w-0">
                    <span class="inline-flex items-center gap-1.5 min-w-0 flex-1">
                        <span class="font-mono text-[10px] font-semibold {{ $step['in_transit_count'] > 0 ? 'text-[#B45309]' : 'text-[#8C8A82]' }} flex-shrink-0">03</span>
                        <span class="text-[11.5px] font-semibold text-[#141413] truncate">Konfirmasi Sekolah</span>
                    </span>
                    @if($step['in_transit_count'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-[#B45309] mbg-live-pulse flex-shrink-0" title="Menunggu konfirmasi"></span>
                    @elseif($step['received_today_count'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46] flex-shrink-0"></span>
                    @endif
                </div>
                <div class="flex items-baseline gap-1.5 min-w-0">
                    <span class="text-sm font-semibold text-[#141413] tabular-nums">{{ number_format($step['received_today_count'], 0, ',', '.') }}</span>
                    <span class="text-[11px] text-[#8C8A82] truncate">terima &middot; {{ $step['in_transit_count'] }} tunggu</span>
                </div>
            </a>

            <!-- Stage 04 -->
            <a href="{{ $stage4Url }}" class="btn-press group px-4 py-3.5 hover:bg-white transition-colors flex flex-col justify-between gap-1.5 min-w-0">
                <div class="flex items-center justify-between gap-1.5 min-w-0">
                    <span class="inline-flex items-center gap-1.5 min-w-0 flex-1">
                        <span class="font-mono text-[10px] font-semibold {{ $step['unverified_packaging_count'] > 0 ? 'text-[#B45309]' : 'text-[#8C8A82]' }} flex-shrink-0">04</span>
                        <span class="text-[11.5px] font-semibold text-[#141413] truncate">Sisa &amp; Wadah</span>
                    </span>
                    @if($step['unverified_packaging_count'] > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-[#B45309] mbg-live-pulse flex-shrink-0" title="Menunggu verifikasi wadah"></span>
                    @endif
                </div>
                <div class="flex items-baseline gap-1.5 min-w-0">
                    <span class="text-sm font-semibold text-[#141413] tabular-nums">{{ number_format($step['today_waste_portions'], 0, ',', '.') }}</span>
                    <span class="text-[11px] text-[#8C8A82] truncate">sisa &middot; {{ $step['unverified_packaging_count'] > 0 ? $step['unverified_packaging_count'] . ' wadah pending' : $step['verified_packaging_today'] . ' sah' }}</span>
                </div>
            </a>
        </div>
    </section>

    <!-- 4. ASYMMETRIC COMMAND WORKSPACE (Left 8: Untouched 3D Map + Analytics | Right 4: Action Rail + Obsidian Weather) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- LEFT PRIMARY STAGE (8 Columns) -->
        <div class="lg:col-span-8 space-y-6 min-w-0">

            <!-- 3D Map Stage (100% Untouched Map Internals) -->
            <section data-reveal aria-label="Peta Distribusi 3D">
                <div class="flex items-baseline justify-between gap-2 mb-3">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-[#141413] tracking-[-0.015em]">Peta Pelacakan Distribusi 3D</h2>
                        <p class="text-xs text-[#8C8A82]">Titik dapur SPPG, rute armada aktif, dan sekolah penerima</p>
                    </div>
                    <a href="{{ route('distributions.index') }}" class="btn-press text-xs font-medium text-[#0D5C46] hover:text-[#094534] inline-flex items-center gap-1 whitespace-nowrap">
                        <span>Semua Rute</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <div class="min-h-[420px] sm:min-h-[480px] lg:min-h-[500px] flex flex-col">
                    @if(view()->exists('partials.overview-map'))
                        @include('partials.overview-map', ['mapData' => $mapData, 'compact' => true])
                    @else
                        <div class="flex flex-1 min-h-[420px] items-center justify-center rounded-2xl bg-[#F9F8F5] border border-dashed border-[#D4D1C7] text-xs text-[#8C8A82]">
                            Komponen peta distribusi sedang disiapkan.
                        </div>
                    @endif
                </div>
            </section>

            <!-- Google AI Studio (Gemini) Operational Route & Waste Advisor -->
            <section
                data-reveal
                aria-label="Asisten Analisis Rute dan Waste Google AI Studio"
                class="sl-surface p-5"
                x-data="{
                    focus: 'all',
                    range: '{{ $range }}',
                    loading: false,
                    error: '',
                    result: null,
                    geminiConfigured: {{ ($geminiEnabled ?? false) ? 'true' : 'false' }},
                    async runAnalysis() {
                        if (this.loading) return;
                        this.loading = true;
                        this.error = '';
                        try {
                            const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                            const res = await fetch('{{ route('api.ai.analyze') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                },
                                body: JSON.stringify({ focus: this.focus, range: this.range }),
                            });
                            if (!res.ok) throw new Error('Gagal memuat analisis AI.');
                            this.result = await res.json();
                            this.geminiConfigured = Boolean(this.result.gemini_configured);
                        } catch (e) {
                            this.error = e.message || 'Terjadi kendala saat menganalisis data operasional.';
                        } finally {
                            this.loading = false;
                        }
                    }
                }"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-[#EFECE5]">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-xs font-semibold text-[#141413] tracking-[-0.01em]">Asisten Analisis Rute &amp; Waste</h3>
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium border"
                                :class="result?.provider === 'google_ai_studio' || geminiConfigured ? 'bg-emerald-50 text-[#0D5C46] border-emerald-200' : 'bg-[#F9F8F5] text-[#575651] border-[#E5E2D9]'"
                                x-text="result?.provider_label || (geminiConfigured ? 'Google AI Studio · Gemini' : 'Analitik Lokal · Siap Google AI Studio')"
                            ></span>
                        </div>
                        <p class="text-[11px] text-[#8C8A82] mt-0.5">Evaluasi SLA mutu pangan, koridor rute Surabaya&ndash;Sidoarjo, selisih porsi, dan sisa pangan</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex items-center rounded-lg bg-[#F5F3EE] p-0.5 border border-[#E5E2D9]">
                            <button type="button" @click="focus = 'all'" :class="focus === 'all' ? 'bg-white text-[#141413] shadow-2xs font-semibold' : 'text-[#575651] hover:text-[#141413]'" class="px-2.5 py-1.5 rounded-md text-[11px] transition-colors">Semua</button>
                            <button type="button" @click="focus = 'route'" :class="focus === 'route' ? 'bg-white text-[#141413] shadow-2xs font-semibold' : 'text-[#575651] hover:text-[#141413]'" class="px-2.5 py-1.5 rounded-md text-[11px] transition-colors">Rute &amp; SLA</button>
                            <button type="button" @click="focus = 'waste'" :class="focus === 'waste' ? 'bg-white text-[#141413] shadow-2xs font-semibold' : 'text-[#575651] hover:text-[#141413]'" class="px-2.5 py-1.5 rounded-md text-[11px] transition-colors">Sisa Pangan</button>
                        </div>

                        <button
                            type="button"
                            @click="runAnalysis()"
                            :disabled="loading"
                            data-ai-analyze-btn
                            class="btn-press inline-flex items-center justify-center gap-1.5 min-h-[36px] px-3.5 rounded-lg bg-[#0D5C46] hover:bg-[#094534] disabled:opacity-60 text-white text-xs font-semibold transition-colors whitespace-nowrap"
                        >
                            <svg x-show="!loading" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/></svg>
                            <svg x-show="loading" x-cloak class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path></svg>
                            <span x-text="loading ? 'Menganalisis...' : (result ? 'Perbarui Analisis' : 'Analisis Sekarang')"></span>
                        </button>
                    </div>
                </div>

                <!-- Error Banner -->
                <div x-show="error" x-cloak class="mt-3 px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-700" x-text="error"></div>

                <!-- Initial Prompt State -->
                <div x-show="!result && !loading" class="mt-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-[#575651]">
                    <p>Klik <strong class="font-semibold text-[#141413]">Analisis Sekarang</strong> untuk merangkum kondisi distribusi, SLA mutu pangan, selisih porsi, dan prioritas mitigasi limbah sesuai peran Anda.</p>
                    <span x-show="!geminiConfigured" class="text-[11px] font-mono text-[#8C8A82] whitespace-nowrap">Gratis via GEMINI_API_KEY (.env)</span>
                </div>

                <!-- Loading Shimmer -->
                <div x-show="loading" x-cloak class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="h-20 rounded-xl skeleton-shimmer"></div>
                    <div class="h-20 rounded-xl skeleton-shimmer"></div>
                </div>

                <!-- Structured AI Output -->
                <div x-show="result && !loading" x-cloak data-ai-result-panel class="mt-4 space-y-3.5">
                    <div class="p-3.5 rounded-xl bg-[#F9F8F5] border border-[#E5E2D9]">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="text-[10px] font-mono uppercase tracking-[0.08em] text-[#8C8A82]">Ringkasan Eksekutif</span>
                            <span class="text-[10.5px] font-mono text-[#8C8A82] tabular-nums" x-text="result?.generated_at"></span>
                        </div>
                        <p class="text-xs leading-relaxed text-[#141413]" x-text="result?.analysis?.ringkasan"></p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl border border-[#EFECE5] bg-white">
                            <span class="text-[10px] font-mono uppercase tracking-[0.08em] text-[#0D5C46] block mb-1">Analisis Rute &amp; SLA Pangan</span>
                            <p class="text-xs leading-relaxed text-[#575651]" x-text="result?.analysis?.analisis_rute"></p>
                        </div>
                        <div class="p-3.5 rounded-xl border border-[#EFECE5] bg-white">
                            <span class="text-[10px] font-mono uppercase tracking-[0.08em] text-[#B45309] block mb-1">Sisa Pangan &amp; Wadah Ompreng</span>
                            <p class="text-xs leading-relaxed text-[#575651]" x-text="result?.analysis?.analisis_waste"></p>
                        </div>
                    </div>

                    <div x-show="result?.analysis?.rekomendasi_aksi?.length" class="pt-1">
                        <span class="text-[10px] font-mono uppercase tracking-[0.08em] text-[#8C8A82] block mb-2">Rekomendasi Tindakan Prioritas</span>
                        <ul class="space-y-1.5">
                            <template x-for="(item, idx) in (result?.analysis?.rekomendasi_aksi || [])" :key="idx">
                                <li class="flex items-start gap-2 text-xs text-[#141413]">
                                    <span class="mt-0.5 inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-50 text-[#0D5C46] border border-emerald-200 font-mono text-[10px] font-semibold flex-shrink-0" x-text="idx + 1"></span>
                                    <span class="leading-snug" x-text="item"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>
            </section>

            <!-- Minimalist Analytics Pair -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
                <div data-reveal class="xl:col-span-8 sl-surface p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3.5 mb-4 border-b border-[#EFECE5]">
                        <div>
                            <h3 class="text-xs font-semibold text-[#141413] tracking-[-0.01em]">Tren Produksi, Distribusi &amp; Sisa</h3>
                            <p class="text-[11px] text-[#8C8A82]">Volume harian porsi matang vs sisa pangan</p>
                        </div>
                        <div class="flex items-center gap-3 text-[11px] text-[#575651]">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-[2px] bg-[#141413]"></span>Produksi</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-[2px] bg-[#0D5C46]"></span>Distribusi</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#C23030]"></span>Sisa</span>
                        </div>
                    </div>
                    <div class="relative h-56 sm:h-60 w-full">
                        <canvas id="productionVsWasteChart" role="img" aria-label="Grafik volume produksi, distribusi, dan sisa pangan"></canvas>
                    </div>
                </div>

                <div data-reveal class="xl:col-span-4 sl-surface p-5 flex flex-col justify-between">
                    <div>
                        <div class="pb-3.5 mb-3 border-b border-[#EFECE5]">
                            <h3 class="text-xs font-semibold text-[#141413] tracking-[-0.01em]">Faktor Sisa Pangan</h3>
                            <p class="text-[11px] text-[#8C8A82]">Distribusi penyebab utama</p>
                        </div>
                        <div class="relative h-52 w-full flex items-center justify-center">
                            <canvas id="wasteCausesChart" role="img" aria-label="Diagram kategori penyebab sisa pangan"></canvas>
                        </div>
                    </div>
                    <p class="text-[10.5px] font-mono text-center text-[#8C8A82] pt-2 border-t border-[#EFECE5]">
                        Sumber: Dapur &amp; Sekolah
                    </p>
                </div>
            </div>
        </div>

        <!-- RIGHT OPERATIONAL RAIL (4 Columns) -->
        <aside class="lg:col-span-4 space-y-5 min-w-0">

            <!-- Role-Tailored Action Queue ("Tugas Prioritas Hari Ini") -->
            @if($authUser->isSppg())
            <section data-reveal aria-label="Tugas Prioritas Petugas SPPG" class="sl-surface p-5 space-y-4">
                <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#EFECE5]">
                    <div>
                        <h2 class="text-xs font-semibold uppercase tracking-[0.07em] text-[#8C8A82]">Antrean Dapur Hari Ini</h2>
                        <p class="text-sm font-semibold text-[#141413] mt-0.5 tracking-tight">Tugas Prioritas SPPG</p>
                    </div>
                    <a href="{{ route('distributions.create') }}" class="text-[11px] font-semibold text-[#0D5C46] hover:underline whitespace-nowrap">+ Pengiriman</a>
                </div>

                <!-- Packed Queue -->
                <div>
                    <div class="flex items-center justify-between text-[11px] mb-2">
                        <span class="font-medium text-[#575651]">Siap Diberangkatkan</span>
                        <span class="font-mono text-[#8C8A82] tabular-nums">{{ $packedDistributions->count() }}</span>
                    </div>
                    @if($packedDistributions->isEmpty())
                        <p class="text-xs text-[#8C8A82] py-3 border-y border-dashed border-[#E7E5DE] text-center">Semua armada terjadwal telah berangkat.</p>
                    @else
                        <div class="divide-y divide-[#EFECE5] border-y border-[#EFECE5]">
                            @foreach($packedDistributions as $packed)
                            <div class="py-2.5 flex items-center justify-between gap-2.5">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-[#141413] truncate">{{ $packed->school->name ?? '-' }}</p>
                                    <p class="text-[11px] text-[#8C8A82] font-mono tabular-nums truncate">{{ number_format($packed->sent_portions, 0, ',', '.') }} porsi &middot; {{ $packed->production->menu->name ?? 'Menu' }}</p>
                                </div>
                                <form action="{{ route('distributions.updateStatus', $packed->id) }}" method="POST" class="flex-shrink-0">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="Dalam Perjalanan">
                                    <button type="submit" data-loading-text="..." class="sl-btn-primary btn-press min-h-[34px] px-3 rounded-lg text-[11px] font-semibold whitespace-nowrap">
                                        Berangkatkan
                                    </button>
                                </form>
                            </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Returned Containers Verification -->
                <div>
                    <div class="flex items-center justify-between text-[11px] mb-2">
                        <span class="font-medium text-[#575651]">Penjemputan &amp; Sah Wadah</span>
                        <a href="{{ route('packaging-wastes.index', ['verified' => '0']) }}" class="font-mono text-[10.5px] text-[#0D5C46] hover:underline">Semua</a>
                    </div>
                    @if($unverifiedPackagings->isEmpty())
                        <p class="text-xs text-[#8C8A82] py-3 border-y border-dashed border-[#E7E5DE] text-center">Seluruh wadah pulang sudah disahkan.</p>
                    @else
                        <div class="divide-y divide-[#EFECE5] border-y border-[#EFECE5]">
                            @foreach($unverifiedPackagings as $pkg)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-[#141413] truncate">{{ $pkg->distribution->school->name ?? '-' }}</p>
                                    <p class="text-[11px] font-mono text-[#0D5C46] tabular-nums">{{ $pkg->reusable_containers_returned }}/{{ $pkg->reusable_containers_sent }} ompreng</p>
                                </div>
                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                    <a href="{{ route('packaging-wastes.edit', $pkg->id) }}" class="sl-btn-secondary btn-press min-h-[32px] px-2.5 rounded-lg text-[11px] font-medium inline-flex items-center">Catat</a>
                                    <form action="{{ route('packaging-wastes.verifyReturn', $pkg->id) }}" method="POST">
                                        @csrf
                                        @if($pkg->reusable_containers_returned == 0)
                                        <input type="hidden" name="mark_full_returned" value="1">
                                        @endif
                                        <button type="submit" data-loading-text="..." class="sl-btn-primary btn-press min-h-[32px] px-2.5 rounded-lg text-[11px] font-semibold whitespace-nowrap">
                                            Sahkan
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <a href="{{ route('packaging-wastes.index', ['verified' => '0']) }}"
                   class="sl-btn-secondary btn-press w-full min-h-[40px] rounded-[10px] text-xs font-medium inline-flex items-center justify-center gap-2">
                    <span>Verifikasi Wadah Pulang</span>
                    @if($step['unverified_packaging_count'] > 0)
                        <span class="font-mono text-[10.5px] px-1.5 py-0.5 rounded bg-[#F3F2EE] text-[#141413] tabular-nums">{{ $step['unverified_packaging_count'] }}</span>
                    @endif
                </a>
            </section>

            @elseif($authUser->isSekolah())
            <section data-reveal aria-label="Tugas Prioritas Petugas Sekolah"
                     x-data="{
                         confirmOpen: false,
                         distId: null,
                         sppgName: '',
                         menuName: '',
                         sentPortions: 0,
                         receivedPortions: 0,
                         discrepancyNotes: '',
                         openConfirm(item) {
                             this.distId = item.id;
                             this.sppgName = item.sppg;
                             this.menuName = item.menu;
                             this.sentPortions = Number(item.sent) || 0;
                             this.receivedPortions = this.sentPortions;
                             this.discrepancyNotes = '';
                             this.confirmOpen = true;
                         },
                         adjustPortions(delta) {
                             this.receivedPortions = Math.max(0, Math.min(this.sentPortions + 500, Number(this.receivedPortions || 0) + delta));
                         },
                         get diff() {
                             return Number(this.receivedPortions || 0) - Number(this.sentPortions || 0);
                         }
                     }"
                     class="sl-surface p-5 space-y-4">
                <div class="pb-3 border-b border-[#EFECE5]">
                    <h2 class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#8C8A82]">Antrean Sekolah Hari Ini</h2>
                    <p class="text-sm font-semibold text-[#141413] mt-0.5 tracking-tight">Tugas Prioritas Anda Hari Ini</p>
                </div>

                @if($incomingSchoolDistributions->isEmpty())
                    <div class="py-4 text-center border-y border-dashed border-[#E7E5DE]">
                        <p class="text-xs font-medium text-[#141413]">Semua pengiriman telah dikonfirmasi.</p>
                        <p class="text-[11px] text-[#8C8A82] mt-0.5">Tidak ada armada yang sedang menuju sekolah Anda.</p>
                    </div>
                @else
                    <div class="divide-y divide-[#EFECE5] border-y border-[#EFECE5]">
                        @foreach($incomingSchoolDistributions as $inc)
                        <div class="py-3 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-[#141413] truncate">{{ $inc->production->menu->name ?? 'Menu MBG' }}</p>
                                    <p class="text-[11px] text-[#8C8A82] truncate">{{ $inc->production->sppg->name ?? '-' }} &middot; <span class="font-mono text-[#141413]">{{ number_format($inc->sent_portions, 0, ',', '.') }} porsi</span></p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[10.5px] font-medium whitespace-nowrap {{ $inc->status === 'Dalam Perjalanan' ? 'text-blue-700' : 'text-[#8C8A82]' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $inc->status === 'Dalam Perjalanan' ? 'bg-blue-600 mbg-live-pulse' : 'bg-[#8C8A82]' }}"></span>
                                    <span>{{ $inc->status === 'Dalam Perjalanan' ? 'Di Jalan' : 'Dikemas' }}</span>
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                @if($inc->status === 'Dalam Perjalanan')
                                <button type="button"
                                        @click="openConfirm({ id: {{ $inc->id }}, sppg: @js($inc->production->sppg->name ?? '-'), menu: @js($inc->production->menu->name ?? 'Menu MBG'), sent: {{ (int) $inc->sent_portions }} })"
                                        class="sl-btn-primary btn-press flex-1 min-h-[38px] px-3 rounded-[9px] text-xs font-semibold">
                                    Konfirmasi Penerimaan
                                </button>
                                @endif
                                <button type="button"
                                        onclick="window.dispatchEvent(new CustomEvent('open-distribution-detail', { detail: { id: {{ $inc->id }} } }))"
                                        class="sl-btn-secondary btn-press min-h-[38px] px-3 rounded-[9px] text-xs font-medium {{ $inc->status !== 'Dalam Perjalanan' ? 'w-full' : '' }}">
                                    Detail
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @endif

                <div class="space-y-2 pt-1">
                    <a href="{{ route('school-receipts.index') }}" class="sl-btn-secondary btn-press w-full min-h-[40px] px-3.5 rounded-[10px] text-xs font-medium flex items-center justify-between">
                        <span>Riwayat Penerimaan Sekolah</span>
                        <span class="text-[#8C8A82]">&rarr;</span>
                    </a>
                    <a href="{{ route('packaging-wastes.index') }}" class="sl-btn-secondary btn-press w-full min-h-[40px] px-3.5 rounded-[10px] text-xs font-medium flex items-center justify-between">
                        <span>Pantau Status Penjemputan Wadah</span>
                        <span class="text-[#8C8A82]">&rarr;</span>
                    </a>
                </div>

                <!-- Inline Spring Receipt Confirmation Modal -->
                <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[85] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-label="Konfirmasi Penerimaan Sekolah">
                    <div x-show="confirmOpen"
                         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                         @click="confirmOpen = false" class="fixed inset-0 bg-[#141413]/45 backdrop-blur-[3px]"></div>

                    <div x-show="confirmOpen"
                         x-transition:enter="mbg-sheet-transition" x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                         x-transition:leave="transition ease-in duration-160" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-0 sm:scale-95"
                         class="mbg-sheet-transition relative w-full sm:max-w-md bg-white rounded-t-[22px] sm:rounded-2xl border border-[#E7E5DE] shadow-2xl overflow-hidden pb-safe">
                        <div class="px-5 py-4 border-b border-[#EFECE5] flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold text-[#141413] tracking-tight">Konfirmasi Penerimaan</h3>
                                <p class="text-[11px] text-[#8C8A82] truncate" x-text="sppgName + ' · ' + menuName"></p>
                            </div>
                            <button type="button" @click="confirmOpen = false" class="btn-press w-9 h-9 flex items-center justify-center rounded-xl text-[#8C8A82] hover:bg-[#F3F2EE]" aria-label="Tutup">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <form :action="'{{ url('/school-receipts') }}/' + distId + '/confirm'" method="POST" class="p-5 space-y-4">
                            @csrf
                            <div class="px-3.5 py-2.5 rounded-xl bg-[#F9F8F5] border border-[#E7E5DE] flex items-center justify-between text-xs">
                                <span class="text-[#575651]">Porsi Dikirim SPPG</span>
                                <span class="font-mono font-semibold text-[#141413] tabular-nums" x-text="sentPortions + ' porsi'"></span>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-[#141413] mb-1.5">Porsi Aktual Diterima di Sekolah</label>
                                <div class="inline-flex w-full items-stretch rounded-[10px] border border-[#E7E5DE] bg-white overflow-hidden focus-within:border-[#0D5C46]">
                                    <button type="button" @click="adjustPortions(-10)" class="btn-press min-h-[44px] px-2.5 bg-[#F9F8F5] hover:bg-[#EFECE5] text-[11px] font-mono font-semibold text-[#575651] border-r border-[#E7E5DE]">-10</button>
                                    <button type="button" @click="adjustPortions(-1)" class="btn-press min-h-[44px] px-3 bg-[#F9F8F5] hover:bg-[#EFECE5] text-[11px] font-mono font-semibold text-[#575651] border-r border-[#E7E5DE]">-1</button>
                                    <input type="number" name="received_portions" x-model.number="receivedPortions" min="0" :max="sentPortions + 500" required
                                           class="min-w-0 flex-1 text-center text-sm font-mono font-semibold border-0 focus:outline-none tabular-nums">
                                    <button type="button" @click="adjustPortions(1)" class="btn-press min-h-[44px] px-3 bg-[#F9F8F5] hover:bg-[#EDF5F1] text-[11px] font-mono font-semibold text-[#0D5C46] border-l border-[#E7E5DE]">+1</button>
                                    <button type="button" @click="adjustPortions(10)" class="btn-press min-h-[44px] px-2.5 bg-[#F9F8F5] hover:bg-[#EDF5F1] text-[11px] font-mono font-semibold text-[#0D5C46] border-l border-[#E7E5DE]">+10</button>
                                </div>
                                <div class="mt-2 px-3 py-1.5 rounded-lg text-[11px] font-medium border"
                                     :class="diff === 0 ? 'bg-[#EDF5F1] border-[#0D5C46]/20 text-[#0D5C46]' : (diff < 0 ? 'bg-[#FEF2F2] border-[#C23030]/25 text-[#C23030]' : 'bg-[#FFFBEB] border-[#B45309]/25 text-[#B45309]')">
                                    <template x-if="diff === 0"><span>Sesuai kiriman SPPG.</span></template>
                                    <template x-if="diff < 0"><span>Kurang <strong class="font-mono" x-text="Math.abs(diff)"></strong> porsi &mdash; wajib isi catatan selisih.</span></template>
                                    <template x-if="diff > 0"><span>Lebih <strong class="font-mono" x-text="'+' + diff"></strong> porsi &mdash; wajib isi catatan selisih.</span></template>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-[#141413] mb-1.5">
                                    Catatan Kondisi / Selisih
                                    <span x-show="diff !== 0" class="text-[#C23030] font-semibold">* (Wajib)</span>
                                    <span x-show="diff === 0" class="text-[#8C8A82] font-normal">(Opsional)</span>
                                </label>
                                <input type="text" name="discrepancy_notes" x-model="discrepancyNotes" :required="diff !== 0" :minlength="diff !== 0 ? 5 : null" placeholder="Contoh: 5 porsi kurang dari surat jalan"
                                       class="sl-input w-full h-11 px-3.5 text-xs">
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#EFECE5]">
                                <button type="button" @click="confirmOpen = false" class="sl-btn-secondary btn-press min-h-[42px] px-4 rounded-[10px] text-xs font-medium">Batal</button>
                                <button type="submit" data-loading-text="Menyimpan..." class="sl-btn-primary btn-press min-h-[42px] px-4 rounded-[10px] text-xs font-semibold">Sahkan Penerimaan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>

            @else
            <!-- Admin Priority Watchlist (Zero Pastel Rainbow Boxes!) -->
            <section data-reveal aria-label="Tugas Prioritas Admin Sistem" class="sl-surface p-5 space-y-4">
                <div class="pb-3 border-b border-[#EFECE5]">
                    <h2 class="text-[11px] font-semibold uppercase tracking-[0.07em] text-[#8C8A82]">Pengawasan Lintas Unit</h2>
                    <p class="text-sm font-semibold text-[#141413] mt-0.5 tracking-tight">Tugas Prioritas Anda Hari Ini</p>
                </div>

                <div class="divide-y divide-[#EFECE5] border-y border-[#EFECE5]">
                    <a href="{{ route('distributions.index') }}" class="btn-press py-3 flex items-center justify-between gap-3 hover:bg-[#F9F8F5] -mx-2 px-2 rounded-lg transition-colors">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $adminAlerts['pending_distributions'] > 0 ? 'bg-[#B45309]' : 'bg-[#D4D1C7]' }}"></span>
                            <span class="text-xs font-medium text-[#141413] truncate">Pengiriman Tertunda</span>
                        </span>
                        <span class="font-mono text-sm font-semibold tabular-nums {{ $adminAlerts['pending_distributions'] > 0 ? 'text-[#B45309]' : 'text-[#8C8A82]' }}">{{ $adminAlerts['pending_distributions'] }}</span>
                    </a>

                    <a href="{{ route('recommendations.index') }}" class="btn-press py-3 flex items-center justify-between gap-3 hover:bg-[#F9F8F5] -mx-2 px-2 rounded-lg transition-colors">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $adminAlerts['high_waste_schools'] > 0 ? 'bg-[#C23030]' : 'bg-[#D4D1C7]' }}"></span>
                            <span class="text-xs font-medium text-[#141413] truncate">Sekolah Waste &gt; 5%</span>
                        </span>
                        <span class="font-mono text-sm font-semibold tabular-nums {{ $adminAlerts['high_waste_schools'] > 0 ? 'text-[#C23030]' : 'text-[#8C8A82]' }}">{{ $adminAlerts['high_waste_schools'] }}</span>
                    </a>

                    <a href="{{ route('recommendations.index') }}" class="btn-press py-3 flex items-center justify-between gap-3 hover:bg-[#F9F8F5] -mx-2 px-2 rounded-lg transition-colors">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $adminAlerts['quota_adjustments'] > 0 ? 'bg-[#0D5C46]' : 'bg-[#D4D1C7]' }}"></span>
                            <span class="text-xs font-medium text-[#141413] truncate">Usulan Koreksi Kuota</span>
                        </span>
                        <span class="font-mono text-sm font-semibold tabular-nums {{ $adminAlerts['quota_adjustments'] > 0 ? 'text-[#0D5C46]' : 'text-[#8C8A82]' }}">{{ $adminAlerts['quota_adjustments'] }}</span>
                    </a>

                    <a href="{{ route('packaging-wastes.index', ['verified' => '0']) }}" class="btn-press py-3 flex items-center justify-between gap-3 hover:bg-[#F9F8F5] -mx-2 px-2 rounded-lg transition-colors">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $adminAlerts['unverified_packaging'] > 0 ? 'bg-[#B45309]' : 'bg-[#D4D1C7]' }}"></span>
                            <span class="text-xs font-medium text-[#141413] truncate">Wadah Belum Disahkan</span>
                        </span>
                        <span class="font-mono text-sm font-semibold tabular-nums {{ $adminAlerts['unverified_packaging'] > 0 ? 'text-[#B45309]' : 'text-[#8C8A82]' }}">{{ $adminAlerts['unverified_packaging'] }}</span>
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <a href="{{ route('reports.index') }}" class="sl-btn-secondary btn-press min-h-[40px] px-3 rounded-[10px] text-xs font-medium inline-flex items-center justify-center">
                        Ekspor Laporan
                    </a>
                    <a href="{{ route('recommendations.index') }}" class="sl-btn-primary btn-press min-h-[40px] px-3 rounded-[10px] text-xs font-semibold inline-flex items-center justify-center">
                        Evaluasi Kuota
                    </a>
                </div>
            </section>
            @endif

            <!-- Braun-Inspired Matte Obsidian Weather Telemetry Instrument -->
            <section data-reveal aria-labelledby="weather-title" class="sl-grain rounded-2xl bg-[#141413] text-white p-5 border border-white/10 space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-white/10">
                    <div class="min-w-0">
                        <p class="font-mono text-[10px] uppercase tracking-[0.12em] text-white/45">Telemetri Cuaca</p>
                        <h3 id="weather-title" class="text-xs font-semibold text-white truncate mt-0.5">{{ $weatherPoint->name ?? 'Lokasi SPPG' }}</h3>
                    </div>
                    <span id="weather-time" class="font-mono text-[10.5px] text-emerald-300/80 tabular-nums whitespace-nowrap">--:--</span>
                </div>

                @if($weatherPoint)
                <div id="weather-skeleton" class="space-y-3 py-2">
                    <div class="h-12 rounded-xl bg-white/10 animate-pulse"></div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="h-12 rounded-xl bg-white/10 animate-pulse"></div>
                        <div class="h-12 rounded-xl bg-white/10 animate-pulse"></div>
                    </div>
                </div>

                <div id="weather-widget-container" class="hidden space-y-4">
                    <div class="flex items-baseline justify-between gap-3">
                        <div class="flex items-baseline gap-1">
                            <span id="weather-temp" class="text-[42px] font-light tracking-[-0.04em] leading-none tabular-nums">--</span>
                            <span class="text-lg text-white/50">&deg;C</span>
                        </div>
                        <p id="weather-desc" class="text-xs text-white/75 text-right truncate">-</p>
                    </div>

                    <div class="grid grid-cols-2 divide-x divide-white/10 border-y border-white/10 py-2.5 font-mono text-xs">
                        <div class="pr-3">
                            <span class="text-[10px] text-white/45 block uppercase">Kelembapan</span>
                            <span id="weather-humidity" class="text-sm font-medium text-white tabular-nums mt-0.5 block">--%</span>
                        </div>
                        <div class="pl-3">
                            <span class="text-[10px] text-white/45 block uppercase">Angin</span>
                            <span id="weather-wind" class="text-sm font-medium text-white tabular-nums mt-0.5 block">-- km/h</span>
                        </div>
                    </div>

                    <div id="weather-safety-badge" class="rounded-xl bg-white/[0.06] border border-white/10 p-3">
                        <div class="flex items-center gap-2">
                            <span id="weather-safety-indicator" class="w-1.5 h-1.5 rounded-full bg-[#34D399] flex-shrink-0"></span>
                            <span id="weather-safety-title" class="text-xs font-medium text-white">Evaluasi Operasional</span>
                        </div>
                        <p id="weather-safety-desc" class="text-[11px] text-white/60 mt-1 leading-relaxed">
                            Menganalisis kondisi rute pengiriman makanan siap saji...
                        </p>
                    </div>
                </div>
                @else
                <p class="text-xs text-white/50 py-4">Koordinat fasilitas SPPG belum tersedia.</p>
                @endif

                <div class="flex items-center justify-between text-[10px] font-mono text-white/40 pt-1">
                    <span>OPEN-METEO</span>
                    <span class="inline-flex items-center gap-1.5 text-emerald-300/80">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#34D399] mbg-live-pulse"></span>
                        LIVE
                    </span>
                </div>
            </section>
        </aside>
    </div>

    <!-- 5. RECENT DISTRIBUTIONS LEDGER (Hairline Linear-Style Table) -->
    <section data-reveal aria-label="Distribusi Terkini">
        <div class="flex items-baseline justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm font-semibold text-[#141413] tracking-[-0.015em]">Distribusi Terkini</h2>
                <p class="text-xs text-[#8C8A82]">Pengiriman porsi makanan terbaru ke sekolah penerima</p>
            </div>
            <a href="{{ route('distributions.index') }}" class="btn-press text-xs font-medium text-[#0D5C46] hover:text-[#094534] inline-flex items-center gap-1 whitespace-nowrap">
                <span>Seluruh Distribusi</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        <div class="sl-surface overflow-hidden">
            @if($recentDistributions->isEmpty())
                <x-empty-state
                    title="Belum Ada Riwayat Distribusi"
                    description="Belum ada pengiriman makanan yang tercatat pada rentang periode yang dipilih."
                    :resetUrl="route('dashboard', ['range' => 'all'])" />
            @else
                <!-- Desktop Ledger -->
                <div data-scroll-shadow="self" class="hidden md:block overflow-x-auto max-h-[380px]">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#F9F8F5] text-[#8C8A82] font-semibold uppercase tracking-[0.06em] text-[10px] border-b border-[#E7E5DE] sticky top-0 z-10 mbg-sticky-thead">
                            <tr>
                                <th class="py-3 px-4 whitespace-nowrap">Waktu</th>
                                <th class="py-3 px-3.5">Dapur SPPG</th>
                                <th class="py-3 px-3.5">Sekolah Penerima</th>
                                <th class="py-3 px-3.5">Menu</th>
                                <th class="py-3 px-3.5 text-right whitespace-nowrap">Porsi</th>
                                <th class="py-3 px-3.5 whitespace-nowrap">Status</th>
                                <th class="py-3 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-[#F9F8F5]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EFECE5] text-[#141413]">
                            @foreach($recentDistributions as $rd)
                            <tr class="sl-row group cursor-pointer {{ session('highlighted_distribution_id') == $rd->id ? 'mbg-row-flash' : '' }}"
                                onclick="window.dispatchEvent(new CustomEvent('open-distribution-detail', { detail: { id: {{ $rd->id }} } }))">
                                <td class="py-3.5 px-4 whitespace-nowrap font-mono text-[11px] text-[#575651] tabular-nums">
                                    {{ $rd->created_at->format('d M') }}
                                    <span class="text-[#8C8A82] ml-1">{{ $rd->created_at->format('H:i') }}</span>
                                </td>
                                <td class="py-3.5 px-3.5 font-medium text-[#141413] max-w-[180px]">
                                    <span class="block truncate" title="{{ $rd->production->sppg->name ?? '-' }}">{{ $rd->production->sppg->name ?? '-' }}</span>
                                </td>
                                <td class="py-3.5 px-3.5 font-semibold text-[#141413] max-w-[200px]">
                                    <span class="block truncate" title="{{ $rd->school->name ?? '-' }}">{{ $rd->school->name ?? '-' }}</span>
                                </td>
                                <td class="py-3.5 px-3.5 text-[#575651] max-w-[200px]">
                                    <span class="block truncate" title="{{ $rd->production->menu->name ?? 'Menu MBG' }}">{{ $rd->production->menu->name ?? 'Menu MBG' }}</span>
                                </td>
                                <td class="py-3.5 px-3.5 text-right font-mono font-semibold text-[#141413] whitespace-nowrap tabular-nums">
                                    {{ number_format($rd->sent_portions, 0, ',', '.') }}
                                    @if($rd->received_portions !== null)
                                        <span class="block text-[10px] font-normal {{ $rd->discrepancy === 0 ? 'text-[#0D5C46]' : ($rd->discrepancy < 0 ? 'text-[#C23030]' : 'text-[#B45309]') }}">
                                            Terima {{ number_format($rd->received_portions, 0, ',', '.') }}@if($rd->discrepancy != 0) ({{ $rd->discrepancy > 0 ? '+'.$rd->discrepancy : $rd->discrepancy }})@endif
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 whitespace-nowrap">
                                    @if($rd->status === 'Diterima')
                                        <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#0D5C46]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>Diterima
                                        </span>
                                    @elseif($rd->status === 'Dalam Perjalanan')
                                        <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-blue-700">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600 mbg-live-pulse"></span>Dalam Perjalanan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 text-[11.5px] font-medium text-[#575651]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#A8A29E]"></span>Dikemas
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap mbg-sticky-action-col bg-white group-hover:bg-[#F9F8F5]" onclick="event.stopPropagation()">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if(($authUser->isAdmin() || $authUser->isSppg()) && $rd->status === 'Dikemas')
                                        <form action="{{ route('distributions.updateStatus', $rd->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="Dalam Perjalanan">
                                            <button type="submit" data-loading-text="..." class="sl-btn-primary btn-press px-2.5 py-1 rounded-lg text-[11px] font-semibold">
                                                Berangkatkan
                                            </button>
                                        </form>
                                        @endif
                                        <button type="button"
                                                onclick="window.dispatchEvent(new CustomEvent('open-distribution-detail', { detail: { id: {{ $rd->id }} } }))"
                                                class="btn-press px-2.5 py-1 rounded-lg text-[11.5px] font-medium text-[#575651] hover:text-[#141413] hover:bg-[#EFECE5] transition-colors">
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
                    @foreach($recentDistributions as $rd)
                    <div class="p-4 flex items-center justify-between gap-3 cursor-pointer {{ session('highlighted_distribution_id') == $rd->id ? 'mbg-row-flash' : '' }}"
                         onclick="window.dispatchEvent(new CustomEvent('open-distribution-detail', { detail: { id: {{ $rd->id }} } }))">
                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="text-xs font-semibold text-[#141413] truncate">{{ $rd->school->name ?? '-' }}</p>
                            <p class="text-[11px] text-[#8C8A82] truncate">{{ $rd->production->sppg->name ?? '-' }} &middot; {{ $rd->production->menu->name ?? 'Menu MBG' }}</p>
                            <div class="flex items-center gap-2.5 pt-0.5 text-[11px]">
                                @if($rd->status === 'Diterima')
                                    <span class="inline-flex items-center gap-1.5 font-medium text-[#0D5C46]"><span class="w-1.5 h-1.5 rounded-full bg-[#0D5C46]"></span>Diterima</span>
                                @elseif($rd->status === 'Dalam Perjalanan')
                                    <span class="inline-flex items-center gap-1.5 font-medium text-blue-700"><span class="w-1.5 h-1.5 rounded-full bg-blue-600 mbg-live-pulse"></span>Di Jalan</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 font-medium text-[#575651]"><span class="w-1.5 h-1.5 rounded-full bg-[#A8A29E]"></span>Dikemas</span>
                                @endif
                                <span class="font-mono text-[10.5px] text-[#8C8A82] tabular-nums">{{ $rd->created_at->format('d M, H:i') }}</span>
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1.5 flex-shrink-0" onclick="event.stopPropagation()">
                            <span class="font-mono text-xs font-semibold text-[#141413] tabular-nums">{{ number_format($rd->sent_portions, 0, ',', '.') }} porsi</span>
                            <div class="flex items-center gap-1.5">
                                @if(($authUser->isAdmin() || $authUser->isSppg()) && $rd->status === 'Dikemas')
                                <form action="{{ route('distributions.updateStatus', $rd->id) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="Dalam Perjalanan">
                                    <button type="submit" data-loading-text="..." class="sl-btn-primary btn-press min-h-[36px] px-2.5 rounded-lg text-[11px] font-semibold">Kirim</button>
                                </form>
                                @endif
                                <button type="button"
                                        onclick="window.dispatchEvent(new CustomEvent('open-distribution-detail', { detail: { id: {{ $rd->id }} } }))"
                                        class="sl-btn-secondary btn-press min-h-[36px] px-2.5 rounded-lg text-[11px] font-medium">
                                    Detail
                                </button>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Weather Telemetry Instrument (Open-Meteo)
    const weatherPoint = @json($weatherPoint);
    const weatherTime = document.getElementById('weather-time');
    const weatherTemp = document.getElementById('weather-temp');
    const weatherDesc = document.getElementById('weather-desc');
    const weatherHumidity = document.getElementById('weather-humidity');
    const weatherWind = document.getElementById('weather-wind');
    const weatherSafetyIndicator = document.getElementById('weather-safety-indicator');
    const weatherSafetyTitle = document.getElementById('weather-safety-title');
    const weatherSafetyDesc = document.getElementById('weather-safety-desc');

    if (weatherPoint && weatherPoint.latitude != null && weatherPoint.longitude != null) {
        const weatherUrl = new URL('{{ route("weather") }}', window.location.origin);
        weatherUrl.searchParams.set('latitude', weatherPoint.latitude);
        weatherUrl.searchParams.set('longitude', weatherPoint.longitude);

        fetch(weatherUrl, { headers: { 'Accept': 'application/json' } })
            .then(res => {
                if (!res.ok) throw new Error('Weather unavailable');
                return res.json();
            })
            .then(data => {
                const cur = data.current ?? data;
                const temp = cur.temperature_2m ?? cur.temperature ?? 29;
                const code = Number(cur.weather_code ?? 0);
                const wind = cur.wind_speed_10m ?? 12;
                const humidity = cur.relative_humidity_2m ?? 75;

                let desc = 'Cerah Berawan';
                let isRain = false;
                if (code === 0) desc = 'Langit Cerah';
                else if (code <= 3) desc = 'Cerah Berawan';
                else if (code <= 48) desc = 'Kabut Tipis';
                else if (code <= 67) { desc = 'Hujan Ringan'; isRain = true; }
                else if (code <= 82) { desc = 'Hujan Lebat'; isRain = true; }
                else if (code >= 95) { desc = 'Badai Petir'; isRain = true; }

                if (weatherTemp) weatherTemp.textContent = Math.round(temp);
                if (weatherDesc) weatherDesc.textContent = desc;
                if (weatherHumidity) weatherHumidity.textContent = Math.round(humidity) + '%';
                if (weatherWind) weatherWind.textContent = Math.round(wind) + ' km/h';
                document.getElementById('weather-skeleton')?.classList.add('hidden');
                document.getElementById('weather-widget-container')?.classList.remove('hidden');

                if (weatherTime) {
                    const now = new Date();
                    weatherTime.textContent = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0') + ' WIB';
                }

                if (weatherSafetyTitle && weatherSafetyDesc && weatherSafetyIndicator) {
                    if (isRain) {
                        weatherSafetyIndicator.className = 'w-1.5 h-1.5 rounded-full bg-amber-400 flex-shrink-0';
                        weatherSafetyTitle.textContent = 'Waspada Hujan di Rute';
                        weatherSafetyDesc.textContent = 'Jalan berpotensi licin. Pastikan wadah makanan tertutup terpal kedap air.';
                    } else if (temp >= 33) {
                        weatherSafetyIndicator.className = 'w-1.5 h-1.5 rounded-full bg-red-400 flex-shrink-0';
                        weatherSafetyTitle.textContent = 'Suhu Tinggi (>32°C)';
                        weatherSafetyDesc.textContent = 'Jaga durasi antar maksimal 45 menit untuk stabilitas kualitas pangan.';
                    } else {
                        weatherSafetyIndicator.className = 'w-1.5 h-1.5 rounded-full bg-[#34D399] flex-shrink-0';
                        weatherSafetyTitle.textContent = 'Kondisi Ideal untuk Distribusi';
                        weatherSafetyDesc.textContent = 'Suhu dan angin stabil untuk jadwal antar reguler armada SPPG.';
                    }
                }
            })
            .catch(() => {
                document.getElementById('weather-skeleton')?.classList.add('hidden');
                document.getElementById('weather-widget-container')?.classList.remove('hidden');
                if (weatherDesc) weatherDesc.textContent = 'Sementara offline';
                if (weatherTime) weatherTime.textContent = 'OFFLINE';
            });
    }

    // Minimalist Sovereign Ledger Chart.js Styling
    if (typeof Chart === 'undefined') return;

    Chart.defaults.font.family = '"Plus Jakarta Sans", -apple-system, sans-serif';
    Chart.defaults.color = '#8C8A82';

    const chartAnimation = prefersReducedMotion ? false : { duration: 600, easing: 'easeOutQuart' };

    const ctx1 = document.getElementById('productionVsWasteChart');
    if (ctx1) {
        new Chart(ctx1.getContext('2d'), {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'Produksi',
                        data: @json($chartProduced),
                        backgroundColor: '#141413',
                        borderRadius: 3,
                        barPercentage: 0.56,
                        categoryPercentage: 0.7,
                    },
                    {
                        label: 'Distribusi',
                        data: @json($chartDistributed),
                        backgroundColor: '#0D5C46',
                        borderRadius: 3,
                        barPercentage: 0.56,
                        categoryPercentage: 0.7,
                    },
                    {
                        label: 'Sisa Pangan',
                        data: @json($chartWasted),
                        type: 'line',
                        borderColor: '#C23030',
                        backgroundColor: 'rgba(194, 48, 48, 0.06)',
                        borderWidth: 1.75,
                        tension: 0.35,
                        fill: true,
                        pointBackgroundColor: '#C23030',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 1.5,
                        pointRadius: 3,
                        pointHoverRadius: 4.5,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: chartAnimation,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#141413',
                        titleColor: '#FFFFFF',
                        bodyColor: '#D4D1C7',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (c) => `${c.dataset.label}: ${Number(c.parsed.y || 0).toLocaleString('id-ID')} porsi`,
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#F1EFEA' },
                        ticks: {
                            font: { family: '"JetBrains Mono", monospace', size: 10 },
                            color: '#8C8A82',
                            callback: (val) => Number(val).toLocaleString('id-ID'),
                        }
                    },
                    x: {
                        border: { display: false },
                        grid: { display: false },
                        ticks: {
                            font: { family: '"JetBrains Mono", monospace', size: 10 },
                            color: '#8C8A82',
                            maxRotation: 0,
                            autoSkip: true,
                        }
                    }
                }
            }
        });
    }

    const ctx2 = document.getElementById('wasteCausesChart');
    if (ctx2) {
        new Chart(ctx2.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: @json($causeLabels),
                datasets: [{
                    data: @json($causeValues),
                    backgroundColor: ['#141413', '#0D5C46', '#B45309', '#C23030', '#A8A29E'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    hoverOffset: 3,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: chartAnimation,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { size: 10.5 },
                            color: '#575651',
                            boxWidth: 8,
                            padding: 10,
                            usePointStyle: true,
                        }
                    },
                    tooltip: {
                        backgroundColor: '#141413',
                        titleColor: '#FFFFFF',
                        bodyColor: '#D4D1C7',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (c) => `${c.label}: ${Number(c.parsed || 0).toLocaleString('id-ID')} porsi`,
                        }
                    }
                },
                cutout: '76%'
            }
        });
    }
});
</script>
@endpush
