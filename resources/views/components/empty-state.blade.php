@props([
    'title' => 'Belum Ada Data',
    'description' => 'Data yang sesuai dengan kriteria pencarian atau filter Anda belum tersedia.',
    'actionUrl' => null,
    'actionLabel' => null,
    'resetUrl' => null,
])

<div class="py-12 px-5 text-center flex flex-col items-center justify-center max-w-sm mx-auto">
    <div class="w-10 h-10 rounded-full bg-[#F3F2EE] border border-[#E7E5DE] flex items-center justify-center text-[#8C8A82] mb-3">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
        </svg>
    </div>
    <h4 class="text-xs font-semibold text-[#141413] tracking-tight">{{ $title }}</h4>
    <p class="text-[12px] text-[#8C8A82] mt-1 leading-relaxed">{{ $description }}</p>

    @if($actionUrl || $resetUrl)
    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
        @if($resetUrl)
        <a href="{{ $resetUrl }}" class="sl-btn-secondary btn-press inline-flex items-center gap-1.5 px-3.5 py-2 rounded-[10px] text-xs font-medium min-h-[40px]">
            Reset Filter
        </a>
        @endif
        @if($actionUrl && $actionLabel)
        <a href="{{ $actionUrl }}" class="sl-btn-ink btn-press inline-flex items-center gap-1.5 px-4 py-2 rounded-[10px] text-xs font-medium min-h-[40px]">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            <span>{{ $actionLabel }}</span>
        </a>
        @endif
    </div>
    @endif
</div>
