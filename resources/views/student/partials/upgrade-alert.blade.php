@if(!empty($upgradeAlert))
@php $currency = \App\Models\Setting::getValue('currency_symbol', '৳'); @endphp
<div class="bg-[#F0E5D1] text-[#2B2118] border border-[#E3D2B4] p-6 outline outline-1 outline-[#A8844A]/35 -outline-offset-[8px] space-y-4">
    <div class="space-y-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="sr-only">{{ __('Pro Upgrade Alert') }}</span>
            <h2 class="font-serif text-2xl font-medium text-[#2B2118] mr-2">{{ $upgradeAlert['title'] }}</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($upgradeAlert['days_remaining'] !== null)
                <span class="px-2.5 py-0.5 bg-[#FFFDF9] border border-[#A8844A]/40 text-[#A8844A] text-[11px] font-medium">
                    {{ __('Free access: :days days left', ['days' => $upgradeAlert['days_remaining']]) }}
                </span>
            @endif
            @if(!empty($upgradeAlert['coupon_code']))
                <span class="px-2.5 py-0.5 bg-emerald-50 border border-emerald-200 text-emerald-900 text-[11px] font-medium">
                    {{ __('Promo code') }} {{ $upgradeAlert['coupon_code'] }}
                </span>
            @endif
        </div>
        <p class="text-xs text-[#7B6B58] leading-relaxed">{{ $upgradeAlert['message'] }}</p>
    </div>

    @if($upgradeAlert['recommended_courses']->isNotEmpty())
        <div class="space-y-2.5 pt-1">
            @foreach($upgradeAlert['recommended_courses'] as $proCourse)
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[11px] text-[#7B6B58]">{{ $proCourse->duration ?: $proCourse->courseType?->name }}</div>
                        <div class="font-medium text-sm text-[#2B2118] truncate">{{ $proCourse->title }}</div>
                    </div>
                    <div class="flex items-center gap-3 flex-shrink-0">
                        <div class="text-right">
                            <span class="font-serif font-medium text-base text-[#A8844A]">{{ $currency }}{{ number_format($proCourse->effectivePrice()) }}</span>
                            @if($proCourse->hasDiscount())
                                <span class="text-xs text-[#7B6B58] line-through ml-1">{{ $currency }}{{ number_format($proCourse->regular_price) }}</span>
                            @endif
                        </div>
                        <a href="{{ route('courses.show', $proCourse->slug) }}" class="px-4 py-2 bg-[#A8844A] text-white text-[11px] tracking-[0.12em] uppercase font-medium hover:bg-[#8f6e3a] transition">
                            {{ __('Get Pro') }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    <div class="pt-1">
        <a href="{{ route('courses.index') }}" class="text-xs font-medium uppercase tracking-[0.1em] text-[#A8844A] hover:underline">{{ __('Upgrade to Pro Courses') }} &rarr;</a>
    </div>
</div>
@endif
