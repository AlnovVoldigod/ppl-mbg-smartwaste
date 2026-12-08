@props([
    'name',
    'value' => 0,
    'min' => 0,
    'max' => null,
    'required' => false,
    'placeholder' => '',
    'borderClass' => 'border-[#E7E5DE]',
    'bgClass' => 'bg-white',
])

<div x-data="mbgQuickStepper({ value: @js($value === '' || $value === null ? '' : (int) $value), min: {{ $min === null ? 'null' : (int) $min }}, max: {{ $max === null ? 'null' : (int) $max }} })"
     class="inline-flex w-full items-stretch rounded-[10px] border {{ $borderClass }} {{ $bgClass }} overflow-hidden focus-within:border-[#0D5C46] focus-within:ring-[3px] focus-within:ring-[#0D5C46]/10 transition-all">
    <button type="button"
            @click="step(-10)"
            aria-label="Kurangi 10"
            class="btn-press min-h-[44px] sm:min-h-[40px] min-w-[44px] sm:min-w-[42px] px-2 bg-[#F9F8F5] hover:bg-[#EFECE5] text-[11px] font-mono font-semibold text-[#575651] hover:text-[#141413] border-r border-[#E7E5DE] tabular-nums transition-colors flex-shrink-0">
        -10
    </button>
    <button type="button"
            @click="step(-1)"
            aria-label="Kurangi 1"
            class="btn-press min-h-[44px] sm:min-h-[40px] min-w-[44px] sm:min-w-[38px] px-2 bg-[#F9F8F5] hover:bg-[#EFECE5] text-[11px] font-mono font-semibold text-[#575651] hover:text-[#141413] border-r border-[#E7E5DE] tabular-nums transition-colors flex-shrink-0">
        -1
    </button>
    <input x-ref="input"
           type="number"
           name="{{ $name }}"
           value="{{ $value }}"
           x-model="val"
           @input="syncFromInput($event)"
           @if($min !== null) min="{{ $min }}" @endif
           @if($max !== null) max="{{ $max }}" @endif
           @if($required) required @endif
           @if($placeholder !== '') placeholder="{{ $placeholder }}" @endif
           class="min-w-0 flex-1 h-11 sm:h-10 px-2.5 text-center text-sm font-mono font-semibold bg-transparent border-0 focus:outline-none focus:ring-0 text-[#141413] tabular-nums">
    <button type="button"
            @click="step(1)"
            aria-label="Tambah 1"
            class="btn-press min-h-[44px] sm:min-h-[40px] min-w-[44px] sm:min-w-[38px] px-2 bg-[#F9F8F5] hover:bg-[#EDF5F1] text-[11px] font-mono font-semibold text-[#0D5C46] border-l border-[#E7E5DE] tabular-nums transition-colors flex-shrink-0">
        +1
    </button>
    <button type="button"
            @click="step(10)"
            aria-label="Tambah 10"
            class="btn-press min-h-[44px] sm:min-h-[40px] min-w-[44px] sm:min-w-[42px] px-2 bg-[#F9F8F5] hover:bg-[#EDF5F1] text-[11px] font-mono font-semibold text-[#0D5C46] border-l border-[#E7E5DE] tabular-nums transition-colors flex-shrink-0">
        +10
    </button>
</div>
