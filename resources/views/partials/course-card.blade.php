@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<article class="bg-white rounded-2xl border border-stone-200 overflow-hidden flex flex-col hover:shadow-md transition">
    <a href="{{ route('courses.show', $course->slug) }}" class="relative h-48 bg-gradient-to-br from-stone-950 via-neutral-900 to-amber-950/70 block overflow-hidden">
        @if($course->thumbnail)
            <img src="{{ asset('storage/' . $course->thumbnail) }}" alt="{{ $course->title }}" class="w-full h-full object-cover">
        @else
            <div class="w-full h-full flex items-center justify-center p-6 text-center">
                <span class="font-serif text-lg font-bold text-amber-400/80">{{ $course->title }}</span>
            </div>
        @endif

        <span class="absolute top-3 left-3 px-3 py-1 rounded-full text-[11px] font-semibold bg-stone-950/90 text-amber-400 border border-amber-500/25 shadow-sm">
            {{ $course->courseType->name }}
        </span>

        @if($course->hasDiscount())
            <span class="absolute top-3 right-3 px-3 py-1 rounded-full text-[11px] font-bold bg-white text-stone-900 shadow-sm">
                {{ $course->discountPercent() }}% off
            </span>
        @endif
    </a>

    <div class="p-5 flex-1 flex flex-col">
        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700">
            {{ $course->category->name }}
        </div>

        <h3 class="font-serif text-xl font-bold text-stone-950 mt-1 leading-snug flex-1">
            <a href="{{ route('courses.show', $course->slug) }}" class="hover:text-amber-700 transition">
                {{ $course->title }}
            </a>
        </h3>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-stone-500 mt-3.5">
            <span class="inline-flex items-center gap-1">
                <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                {{ $course->duration ?: 'Self-paced' }}
            </span>
            <span class="inline-flex items-center gap-1">
                <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 18V6l8 6 8-6v12"/></svg>
                {{ $course->level }}
            </span>
            <span class="inline-flex items-center gap-1">
                <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9 5 3-5 3V9z"/></svg>
                {{ \Illuminate\Support\Str::limit($course->delivery_format ?: 'HD video', 16) }}
            </span>
        </div>

        <div class="mt-4 pt-4 border-t border-stone-100 flex items-center justify-between gap-3">
            <div>
                @if(!$course->hasPriceRange() && $course->hasDiscount())
                    <span class="block text-xs text-stone-400 line-through leading-none mb-0.5">{{ $currency }}{{ number_format($course->regular_price) }}</span>
                @endif
                <span class="text-xl font-bold text-amber-700 leading-none">
                    {{ $course->priceRangeLabel($currency) }}
                </span>
            </div>

            <a href="{{ route('courses.show', $course->slug) }}"
               class="px-4 py-2.5 rounded-xl bg-stone-950 text-amber-400 text-xs font-semibold hover:bg-stone-800 transition whitespace-nowrap">
                View course &rarr;
            </a>
        </div>
    </div>
</article>
