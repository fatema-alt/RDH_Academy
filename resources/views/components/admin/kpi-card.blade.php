@props([
    'label',
    'value',
    'subtext' => null,
    'href' => null,
    'tone' => 'default', // default | gold | rose | success
])

@php
    $toneClasses = match ($tone) {
        'gold' => 'border-[#B89658]/45 bg-[#FFFDF8]',
        'rose' => 'border-[#A86B64]/45 bg-[#FDF7F6]',
        'success' => 'border-[#5B8A72]/40 bg-[#F5FAF7]',
        default => 'border-[#EAE2D5] bg-white',
    };
    $valueClasses = match ($tone) {
        'gold' => 'text-[#8C6D36]',
        'rose' => 'text-[#A86B64]',
        'success' => 'text-[#3B6E52]',
        default => 'text-[#33291F]',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge([
    'class' => "group relative flex flex-col justify-between rounded-2xl border p-5 shadow-[0_1px_3px_rgba(51,41,31,0.04)] transition duration-200 hover:shadow-[0_6px_18px_rgba(51,41,31,0.06)] hover:border-[#B89658]/60 {$toneClasses}"
]) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="text-xs font-medium text-[#82776A]">{{ $label }}</span>
        @isset($icon)
            <span class="inline-flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl bg-[#F7F3EA] text-[#B89658] border border-[#EAE2D5]">
                {{ $icon }}
            </span>
        @endisset
    </div>

    <div class="mt-3 text-2xl sm:text-[26px] font-semibold tracking-tight leading-none {{ $valueClasses }}">
        {{ $value }}
    </div>

    @if($subtext)
        <div class="mt-2.5 text-xs text-[#82776A] leading-snug">
            {{ $subtext }}
        </div>
    @endif
</{{ $tag }}>
