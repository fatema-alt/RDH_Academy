@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'p-[18px]',
])

<section {{ $attributes->merge([
    'class' => 'rounded-2xl border border-[#EAE2D5] bg-white shadow-[0_2px_10px_rgba(51,41,31,0.04)] overflow-hidden'
]) }}>
    @if($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EAE2D5]/80 px-[18px] py-3.5">
            <div class="min-w-0">
                @if($title)
                    <h2 class="text-[14px] font-bold text-[#33291F] leading-snug">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <p class="text-[12px] text-[#82776A] mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2 flex-shrink-0">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>
</section>
