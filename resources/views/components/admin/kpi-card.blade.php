@props([
    'label',
    'value',
    'subtext' => null,
    'href' => null,
    'tone' => 'default', // default | gold | rose | success
])

@php
    $cornerGlow = match ($tone) {
        'gold' => 'radial-gradient(circle at top right, rgba(184, 150, 88, 0.14), transparent 62%)',
        'rose' => 'radial-gradient(circle at top right, rgba(168, 107, 100, 0.14), transparent 62%)',
        'success' => 'radial-gradient(circle at top right, rgba(61, 122, 90, 0.12), transparent 62%)',
        default => 'radial-gradient(circle at top right, rgba(51, 41, 31, 0.05), transparent 62%)',
    };
    $valueClasses = match ($tone) {
        'gold' => 'text-[#8C6D36]',
        'rose' => 'text-[#A86B64]',
        'success' => 'text-[#2F6849]',
        default => 'text-[#33291F]',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif
    style="background-image: {{ $cornerGlow }};"
    {{ $attributes->merge([
        'class' => 'group relative flex flex-col justify-between rounded-2xl border border-[#EAE2D5] bg-white p-[18px] shadow-[0_2px_10px_rgba(51,41,31,0.04)] transition duration-200 hover:shadow-[0_8px_22px_rgba(51,41,31,0.07)] hover:border-[#B89658]/60'
    ]) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="text-[12px] font-semibold text-[#82776A] leading-snug">{{ $label }}</span>
        @isset($icon)
            <span class="inline-flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl bg-[#F7F3EA] text-[#B89658] border border-[#EAE2D5]">
                {{ $icon }}
            </span>
        @endisset
    </div>

    <div class="mt-3 text-[22px] font-extrabold tracking-tight leading-tight tabular-nums {{ $valueClasses }}">
        {{ $value }}
    </div>

    @if($subtext)
        <div class="mt-2 text-[12px] text-[#82776A] leading-snug">
            {{ $subtext }}
        </div>
    @endif
</{{ $tag }}>
