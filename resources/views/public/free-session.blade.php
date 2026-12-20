@extends('layouts.app')

@section('title', __('Book Your Free Session Seat — RDH Academy of Beautification'))
@section('meta_description', $course->short_description)

@section('content')

@foreach($sections as $sec)
    @if(!($sec['enabled'] ?? true))
        @continue
    @endif

    @if($sec['type'] === 'hero')
        <section id="sec-hero" class="bg-[#2B2118] text-[#F3E8D4] py-10 sm:py-14 border-b border-[#A8844A]/35">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 items-start">
                <div class="lg:col-span-7 space-y-5 pt-1">
                    @if(!empty($sec['badge']))
                        <span class="inline-flex items-center gap-2 px-3.5 py-1 bg-[#A8844A]/20 border border-[#DCC38B]/40 text-[#DCC38B] text-[11px] font-medium tracking-[0.16em] uppercase">
                            {{ str_replace([' • আসন সংখ্যা সীমিত', 'আসন সংখ্যা সীমিত'], '', $sec['badge']) }}
                        </span>
                    @endif
                    <h1 class="font-editorial font-serif text-[clamp(32px,4.5vw,52px)] font-semibold text-[#FBF7F0] leading-tight">
                        {{ $sec['heading'] ?? $course->title }}
                    </h1>
                    <p class="text-[#CDBB9C] text-base sm:text-lg leading-relaxed">
                        {{ $sec['subtitle'] ?? $course->short_description }}
                    </p>

                    @if($batch)
                        <div class="grid sm:grid-cols-2 gap-3 text-xs pt-2">
                            <div class="bg-[#3A2D21] border border-[#A8844A]/30 p-3.5">
                                <div class="text-[#DCC38B]">তারিখ ও সময়</div>
                                <div class="font-medium text-[#FBF7F0] mt-1">{{ $batch->start_date?->format('d M Y') }} &bull; {{ $course->duration }}</div>
                            </div>
                            <div class="bg-[#3A2D21] border border-[#A8844A]/30 p-3.5">
                                <div class="text-[#DCC38B]">মাধ্যম</div>
                                <div class="font-medium text-[#FBF7F0] mt-1">{{ str_ireplace('Zoom', 'Google Meet', $batch->venue) }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="pt-2">
                        <a href="#book-seat-form" onclick="window.rdhTrackEvent('InitiateCheckout', {content_name: 'Free Session CTA'})"
                           class="rdh-btn-gold">
                            {{ __($sec['cta_text'] ?? 'Book Your Free Session Seat ↓') }}
                        </a>
                    </div>
                </div>

                <div id="book-seat-form" class="lg:col-span-5 bg-[#FFFDF9] text-[#2B2118] p-7 sm:p-9 border border-[#E3D2B4] outline outline-1 outline-[#A8844A]/45 -outline-offset-[8px] space-y-5 shadow-xl">
                    <div>
                        <span class="text-[11px] font-medium uppercase tracking-[0.18em] text-[#A8844A]">{{ __($sec['form_badge'] ?? 'Instant Seat Confirmation') }}</span>
                        <h2 class="font-editorial font-serif text-2xl sm:text-3xl font-semibold text-[#2B2118] mt-1">{{ __($sec['form_title'] ?? 'ফ্রি সেশনে আপনার সিট বুক করুন') }}</h2>
                        <p class="text-xs text-[#7B6B58] mt-1">{{ __($sec['form_subtitle'] ?? '') }}</p>
                    </div>

                    <form method="POST" action="{{ route('free-session.book') }}" class="space-y-4" id="rdh-free-session-form">
                        @csrf
                        @if($errors->any())
                            <div class="bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs text-rose-700 space-y-1">
                                @foreach($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif
                        <div>
                            <label class="block text-[11px] tracking-[0.12em] uppercase font-medium text-[#2B2118] mb-1">{{ __('Full Name') }} <span class="text-rose-700">*</span></label>
                            <input type="text" name="full_name" value="{{ old('full_name', auth()->user()?->name) }}" required placeholder="আপনার পূর্ণ নাম লিখুন"
                                   class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:border-[#A8844A] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] tracking-[0.12em] uppercase font-medium text-[#2B2118] mb-1">{{ __('Mobile Number') }} <span class="text-rose-700">*</span></label>
                            <input type="text" name="mobile_number" value="{{ old('mobile_number', auth()->user()?->phone) }}" required placeholder="01XXXXXXXXX"
                                   class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:border-[#A8844A] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] tracking-[0.12em] uppercase font-medium text-[#2B2118] mb-1">{{ __('WhatsApp Number') }} <span class="text-rose-700">*</span></label>
                            <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', auth()->user()?->whatsapp ?? auth()->user()?->phone) }}" required placeholder="01XXXXXXXXX (সেশন লিংক ও রিমাইন্ডারের জন্য)"
                                   class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:border-[#A8844A] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] tracking-[0.12em] uppercase font-medium text-[#2B2118] mb-1">{{ __('Email Address (Optional)') }}</label>
                            <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" placeholder="you@example.com (ঐচ্ছিক)"
                                   class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:border-[#A8844A] focus:outline-none">
                        </div>
                        @guest
                            <div>
                                <label class="block text-[11px] tracking-[0.12em] uppercase font-medium text-[#2B2118] mb-1">{{ __('Password') }} <span class="text-rose-700">*</span></label>
                                <div class="relative">
                                    <input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="কমপক্ষে ৮ অক্ষরের পাসওয়ার্ড দিন (লগইন করার জন্য)"
                                           class="w-full border border-[#E3D2B4] bg-[#FBF7F0] pl-3.5 pr-10 py-2.5 text-sm text-[#2B2118] focus:border-[#A8844A] focus:outline-none">
                                    <button type="button" aria-label="Toggle password visibility"
                                            onclick="const i=this.previousElementSibling; i.type=i.type==='password'?'text':'password'; this.querySelector('.eye-open').classList.toggle('hidden'); this.querySelector('.eye-closed').classList.toggle('hidden');"
                                            class="absolute inset-y-0 right-0 px-3 flex items-center text-[#7B6B58] hover:text-[#A8844A] cursor-pointer">
                                        <svg class="eye-open w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-closed hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24M1 1l22 22"/></svg>
                                    </button>
                                </div>
                                <p class="text-[11px] text-[#7B6B58] mt-1">পরবর্তীতে পোর্টালে লগইন করতে আপনার মোবাইল নম্বর ও এই পাসওয়ার্ডটি ব্যবহার করুন।</p>
                            </div>
                        @endguest

                        <button type="submit" class="rdh-btn-gold w-full cursor-pointer">
                            {{ __($sec['submit_text'] ?? 'Book Your Free Session Seat') }}
                        </button>
                    </form>
                </div>
            </div>
        </section>
    @elseif($sec['type'] === 'founder_intro')
        @php($imageLeft = ($sec['image_position'] ?? 'right') === 'left')
        <section id="sec-founder" class="rdh-marble-bg py-16 border-b border-[#E3D2B4]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                @if(!empty($sec['section_heading']))
                    <div class="rdh-section-title text-center mb-10">
                        <span class="text-[11px] font-medium uppercase tracking-[0.22em] text-[#A8844A] block mb-1">RDH Faculty</span>
                        <h2 class="font-serif text-3xl sm:text-4xl font-medium text-[#2B2118]">{{ $sec['section_heading'] }}</h2>
                    </div>
                @endif
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 sm:p-11 grid lg:grid-cols-12 gap-10 items-center">
                    <div class="lg:col-span-6 space-y-4 {{ $imageLeft ? 'lg:order-2' : '' }}">
                        <h2 class="font-serif text-3xl sm:text-4xl font-medium text-[#A8844A]">{{ $sec['name'] ?? 'Umma Habiba' }}</h2>
                        <p class="font-medium text-[#2B2118] text-base">{{ $sec['role'] ?? '' }}</p>
                        <p class="text-sm text-[#7B6B58] leading-relaxed">{{ $sec['bio'] ?? '' }}</p>
                        <ul class="divide-y divide-[#E3D2B4] border-t border-b border-[#E3D2B4] text-sm text-[#2B2118]">
                            @foreach($sec['bullets'] ?? [] as $b)
                                <li class="py-2.5 flex items-start gap-2.5">
                                    <span class="text-[#A8844A]">&bull;</span>
                                    <span>{{ $b }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if(!empty($sec['quote']))
                            <blockquote class="font-script text-3xl leading-snug py-2 text-[#A8844A]">
                                {{ $sec['quote'] }}
                            </blockquote>
                        @endif
                        @if(!empty($sec['closing_1']))
                            <p class="text-sm text-[#7B6B58] leading-relaxed">{{ $sec['closing_1'] }}</p>
                        @endif
                        @if(!empty($sec['closing_2']))
                            <p class="text-sm text-[#7B6B58] leading-relaxed">{{ $sec['closing_2'] }}</p>
                        @endif
                    </div>

                    <div class="lg:col-span-6 flex justify-center {{ $imageLeft ? 'lg:order-1' : '' }}">
                        <div class="w-full max-w-[360px] aspect-[3/4] rounded-t-full rounded-b-[6px] overflow-hidden outline outline-1 outline-[#A8844A] outline-offset-[10px]">
                            <img src="{{ asset(ltrim($sec['image'] ?? '/images/founder-award-2025.webp', '/')) }}"
                                 alt="{{ $sec['name'] ?? 'Founder' }}"
                                 class="w-full h-full object-cover">
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @elseif($sec['type'] === 'benefits')
        <section id="sec-benefits" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-8">
            <div class="grid lg:grid-cols-12 gap-8">
                <div class="lg:col-span-7 bg-[#FFFDF9] border border-[#E3D2B4] p-7 sm:p-9 space-y-4">
                    <h2 class="font-serif text-3xl font-medium text-[#2B2118]">{{ __($sec['heading'] ?? 'Benefits & Learning Outcomes') }}</h2>
                    <ul class="space-y-3 text-sm text-[#7B6B58]">
                        @foreach($sec['outcomes'] ?? [] as $outcome)
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-[#F0E5D1] border border-[#A8844A]/40 text-[#A8844A] flex items-center justify-center text-xs font-medium flex-shrink-0 mt-0.5">&checkmark;</span>
                                <span>{{ $outcome }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <aside class="lg:col-span-5">
                    <div class="bg-[#F0E5D1] border border-[#E3D2B4] p-7 outline outline-1 outline-[#A8844A]/40 -outline-offset-[8px] space-y-4 h-full flex flex-col justify-between">
                        <div class="space-y-3">
                            <h3 class="font-serif text-2xl font-medium text-[#2B2118]">{{ $sec['side_heading'] ?? '' }}</h3>
                            <ul class="text-xs text-[#2B2118] space-y-2">
                                @foreach($sec['side_bullets'] ?? [] as $sb)
                                    <li>&bull; {{ $sb }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <a href="#book-seat-form" class="rdh-btn-gold w-fit mt-4">
                            {{ $sec['side_cta'] ?? 'সিট কনফার্ম করুন ↑' }}
                        </a>
                    </div>
                </aside>
            </div>
        </section>
    @elseif($sec['type'] === 'testimonials' && $testimonials->isNotEmpty())
        <section id="sec-testimonials" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="mb-8">
                <h2 class="font-serif text-3xl font-medium text-[#2B2118]">{{ $sec['heading'] ?? 'Student Stories' }}</h2>
                @if(!empty($sec['subtitle']))
                    <p class="text-sm text-[#7B6B58] mt-1">{{ $sec['subtitle'] }}</p>
                @endif
            </div>
            <div class="grid md:grid-cols-3 gap-6">
                @foreach($testimonials as $t)
                    <div class="bg-[#FFFDF9] p-7 border border-[#E3D2B4]">
                        <div class="text-[#A8844A] text-sm mb-2">{{ str_repeat('★', $t->rating) }}</div>
                        <p class="text-[#7B6B58] text-sm leading-relaxed">“{{ $t->quote }}”</p>
                        <div class="mt-4 pt-3 border-t border-[#E3D2B4]">
                            <div class="font-medium text-sm text-[#2B2118]">{{ $t->student_name }}</div>
                            <div class="text-xs text-[#7B6B58]">{{ $t->course_title }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @else
        @include('partials.builder-custom-section', ['sec' => $sec])
    @endif
@endforeach

<script>
document.addEventListener('DOMContentLoaded', () => {
    window.rdhTrackEvent('ViewContent', {
        content_name: @json($course->title),
        content_type: 'free_session',
        value: 0,
        currency: 'BDT'
    });

    const form = document.getElementById('rdh-free-session-form');
    if (form) {
        let initiated = false;
        form.addEventListener('focusin', () => {
            if (!initiated) {
                initiated = true;
                window.rdhTrackEvent('InitiateCheckout', { content_name: @json($course->title), value: 0, currency: 'BDT' });
            }
        });
    }
});
</script>
@endsection
