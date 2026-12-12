@if(!empty($upgradeAlert))
@php $currency = \App\Models\Setting::getValue('currency_symbol', '৳'); @endphp
<div class="rounded-2xl bg-stone-900/90 text-white border border-stone-800 p-6 space-y-4">
    <div class="space-y-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="sr-only">Pro Upgrade Alert</span>
            <h2 class="font-serif text-xl font-bold text-white mr-2">{{ $upgradeAlert['title'] }}</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($upgradeAlert['days_remaining'] !== null)
                <span class="px-2.5 py-0.5 rounded-full bg-amber-500/15 border border-amber-400/30 text-amber-300 text-[11px] font-semibold">
                    Free access: {{ $upgradeAlert['days_remaining'] }} days left
                </span>
            @endif
            @if(!empty($upgradeAlert['coupon_code']))
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 text-[11px] font-semibold">
                    Promo code {{ $upgradeAlert['coupon_code'] }}
                </span>
            @endif
        </div>
        <p class="text-xs text-stone-400 leading-relaxed">{{ $upgradeAlert['message'] }}</p>
    </div>

    @if($upgradeAlert['recommended_courses']->isNotEmpty())
        <div class="space-y-2.5 pt-1">
            @foreach($upgradeAlert['recommended_courses'] as $proCourse)
                <div class="rounded-xl bg-stone-950/80 border border-stone-800 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[11px] text-stone-400">{{ $proCourse->duration ?: $proCourse->courseType?->name }}</div>
                        <div class="font-semibold text-sm text-white truncate">{{ $proCourse->title }}</div>
                    </div>
                    <div class="flex items-center gap-3 flex-shrink-0">
                        <div class="text-right">
                            <span class="font-bold text-sm text-amber-400">{{ $currency }}{{ number_format($proCourse->effectivePrice()) }}</span>
                            @if($proCourse->hasDiscount())
                                <span class="text-xs text-stone-500 line-through ml-1">{{ $currency }}{{ number_format($proCourse->regular_price) }}</span>
                            @endif
                        </div>
                        <a href="{{ route('courses.show', $proCourse->slug) }}" class="px-3.5 py-1.5 rounded-lg bg-amber-500 text-stone-950 text-xs font-bold hover:bg-amber-400 transition">
                            Get Pro
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    <div class="pt-1">
        <a href="{{ route('courses.index') }}" class="text-xs font-semibold text-amber-400 hover:underline">Upgrade to Pro Courses &rarr;</a>
    </div>
</div>
@endif
