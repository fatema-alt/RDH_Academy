@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))
@php($catSlug = $course->category->slug ?? 'general')
@php($typeSlug = $course->courseType->slug ?? 'course')

<article class="rdh-course-card rdh-reveal relative bg-[#FFFDF9] border border-[#E3D2B4] rounded-2xl p-3.5 pb-6 flex flex-col text-center transition duration-300 hover:-translate-y-1 hover:border-[#A8844A] hover:shadow-[0_14px_34px_rgba(43,33,24,0.08)]"
         @if(isset($revealDelay)) data-delay="{{ $revealDelay }}" @endif
         data-category="{{ $catSlug }}"
         data-type="{{ $typeSlug }}">
    @if($course->hasDiscount())
        <span class="absolute top-6 right-6 z-10 rounded-full bg-[#FFFDF9]/95 text-[#A8844A] text-[11px] font-medium tracking-[0.1em] uppercase px-3 py-1 border border-[#E3D2B4] shadow-xs">
            {{ $course->discountPercent() }}% {{ __('OFF') }}
        </span>
    @endif

    <a href="{{ route('courses.show', $course->slug) }}"
       class="relative aspect-square w-full rounded-xl overflow-hidden block bg-gradient-to-br from-[#E6D2B2] to-[#B68E58] group">
        @if($course->thumbnail)
            <img src="{{ asset('storage/' . $course->thumbnail) }}" alt="{{ $course->title }}"
                 class="w-full h-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="w-full h-full flex flex-col items-center justify-center p-6 text-white/90">
                <svg class="w-14 h-14 stroke-current opacity-85" fill="none" stroke-width="0.9" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M12 2l2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5z"/>
                </svg>
                <span class="mt-3 font-serif italic text-sm tracking-[0.08em] text-white/95">
                    {{ $course->courseType->name }}@if($course->duration) &middot; {{ $course->duration }}@endif
                </span>
            </div>
        @endif
    </a>

    <div class="px-2.5 pt-5 flex-1 flex flex-col">
        <div class="text-[11px] font-medium uppercase tracking-[0.16em] text-[#A8844A]">
            {{ $course->category->name }}
        </div>

        <h3 class="font-serif text-[23px] font-medium text-[#2B2118] mt-1.5 leading-snug min-h-[3.2rem] flex items-center justify-center">
            <a href="{{ route('courses.show', $course->slug) }}" class="hover:text-[#A8844A] transition">
                {{ $course->title }}
            </a>
        </h3>

        <p class="text-[13px] text-[#7B6B58] mt-1">
            {{ $course->level }} &middot; {{ \Illuminate\Support\Str::limit($course->delivery_format ?: 'HD video & support', 28) }}
        </p>

        <div class="mt-auto pt-4">
            <div class="font-serif text-2xl font-medium text-[#2B2118] mb-4">
                @if(!$course->hasPriceRange() && $course->hasDiscount())
                    <s class="font-sans text-[13px] font-light text-[#7B6B58] mr-1.5">{{ $currency }}{{ number_format($course->regular_price) }}</s>
                @endif
                <span>{{ $course->priceRangeLabel($currency) }}</span>
            </div>

            <a href="{{ route('courses.show', $course->slug) }}" class="rdh-btn-gold w-full">
                {{ __('View Course') }}
            </a>
        </div>
    </div>
</article>
