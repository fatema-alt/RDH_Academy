@extends('layouts.app')

@section('title', 'Book Your Free Session Seat — RDH Academy of Beautification')
@section('meta_description', $course->short_description)

@section('content')
@include('partials.ads-tracking')

@foreach($sections as $sec)
    @if(!($sec['enabled'] ?? true))
        @continue
    @endif

    @if($sec['type'] === 'hero')
        @php
            $bgClass = match($sec['bg_style'] ?? 'obsidian_gold') {
                'pure_black' => 'bg-stone-950',
                'warm_charcoal' => 'bg-neutral-900',
                default => 'bg-gradient-to-br from-stone-950 via-neutral-900 to-amber-950/60',
            };
        @endphp
        <section id="sec-hero" class="{{ $bgClass }} text-white py-14 border-b border-amber-500/20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy of Beautification" class="h-14 w-auto object-contain">
                    @if(!empty($sec['badge']))
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/20 border border-amber-400/40 text-amber-300 text-xs font-semibold tracking-wide">
                            {{ $sec['badge'] }}
                        </span>
                    @endif
                    <h1 class="font-serif text-3xl sm:text-5xl font-bold leading-tight">
                        {{ $sec['heading'] ?? $course->title }}
                    </h1>
                    <p class="text-stone-300 text-base sm:text-lg leading-relaxed">
                        {{ $sec['subtitle'] ?? $course->short_description }}
                    </p>

                    @if($batch)
                        <div class="grid sm:grid-cols-3 gap-3 text-xs pt-2">
                            <div class="bg-white/10 border border-white/15 rounded-xl p-3">
                                <div class="text-amber-300">তারিখ ও সময়</div>
                                <div class="font-semibold mt-0.5">{{ $batch->start_date?->format('d M Y') }} • {{ $course->duration }}</div>
                            </div>
                            <div class="bg-white/10 border border-white/15 rounded-xl p-3">
                                <div class="text-amber-300">মাধ্যম</div>
                                <div class="font-semibold mt-0.5">{{ $batch->venue }}</div>
                            </div>
                            <div class="bg-white/10 border border-white/15 rounded-xl p-3">
                                <div class="text-amber-300">বাকি আসন</div>
                                <div class="font-semibold mt-0.5 text-amber-300">{{ $batch->availableSeats() }} টি সিট বাকি</div>
                            </div>
                        </div>
                    @endif

                    <div class="pt-2">
                        <a href="#book-seat-form" onclick="window.rdhTrackEvent('InitiateCheckout', {content_name: 'Free Session CTA'})"
                           class="inline-block px-6 py-3 rounded-xl bg-amber-500 text-stone-950 font-bold text-sm hover:bg-amber-400 transition">
                            {{ $sec['cta_text'] ?? 'Book Your Free Session Seat ↓' }}
                        </a>
                    </div>
                </div>

                <div id="book-seat-form" class="lg:col-span-5 bg-white text-stone-900 rounded-3xl p-6 sm:p-8 shadow-2xl border border-amber-200/70 space-y-5">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-amber-700">{{ $sec['form_badge'] ?? 'Instant Seat Confirmation' }}</span>
                        <h2 class="font-serif text-2xl font-bold mt-1">{{ $sec['form_title'] ?? 'ফ্রি সেশনে আপনার সিট বুক করুন' }}</h2>
                        <p class="text-xs text-stone-500 mt-1">{{ $sec['form_subtitle'] ?? '' }}</p>
                    </div>

                    <form method="POST" action="{{ route('free-session.book') }}" class="space-y-4" id="rdh-free-session-form">
                        @csrf
                        @if($errors->any())
                            <div class="rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2.5 text-xs text-rose-700 space-y-1">
                                @foreach($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Full Name <span class="text-rose-700">*</span></label>
                            <input type="text" name="full_name" value="{{ old('full_name', auth()->user()?->name) }}" required placeholder="আপনার পূর্ণ নাম লিখুন"
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-600 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Mobile Number <span class="text-rose-700">*</span></label>
                            <input type="text" name="mobile_number" value="{{ old('mobile_number', auth()->user()?->phone) }}" required placeholder="01XXXXXXXXX"
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-600 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">WhatsApp Number <span class="text-rose-700">*</span></label>
                            <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', auth()->user()?->whatsapp ?? auth()->user()?->phone) }}" required placeholder="01XXXXXXXXX (সেশন লিংক ও রিমাইন্ডারের জন্য)"
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-600 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700 mb-1">Email Address (Optional)</label>
                            <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" placeholder="you@example.com (ঐচ্ছিক)"
                                   class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-600 focus:outline-none">
                        </div>
                        @guest
                            <div>
                                <label class="block text-xs font-semibold text-stone-700 mb-1">Password <span class="text-rose-700">*</span></label>
                                <input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="কমপক্ষে ৮ অক্ষরের পাসওয়ার্ড দিন (লগইন করার জন্য)"
                                       class="w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-amber-600 focus:outline-none">
                                <p class="text-[11px] text-stone-500 mt-1">পরবর্তীতে পোর্টালে লগইন করতে আপনার মোবাইল নম্বর ও এই পাসওয়ার্ডটি ব্যবহার করুন।</p>
                            </div>
                        @endguest

                        <button type="submit"
                                class="w-full py-3.5 rounded-xl bg-gradient-to-r from-amber-500 to-yellow-500 text-stone-950 font-bold text-sm hover:from-amber-400 hover:to-yellow-400 transition shadow-lg shadow-amber-500/20">
                            {{ $sec['submit_text'] ?? 'Book Your Free Session Seat' }}
                        </button>
                    </form>
                </div>
            </div>
        </section>
    @elseif($sec['type'] === 'founder_intro')
        @php($imageLeft = ($sec['image_position'] ?? 'right') === 'left')
        <section id="sec-founder" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12">
            @if(!empty($sec['section_heading']))
                <div class="text-center mb-6">
                    <span class="text-xs font-bold uppercase tracking-widest text-amber-600">RDH Faculty</span>
                    <h2 class="font-serif text-3xl sm:text-4xl font-bold text-stone-900 mt-1">{{ $sec['section_heading'] }}</h2>
                </div>
            @endif
            <div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-10 grid lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-6 space-y-4 {{ $imageLeft ? 'lg:order-2' : '' }}">
                    <h2 class="font-serif text-3xl sm:text-4xl font-bold" style="color: {{ $sec['accent_color'] ?? '#f59e0b' }}">{{ $sec['name'] ?? 'Umma Habiba' }}</h2>
                    <p class="font-bold text-stone-900 text-base">{{ $sec['role'] ?? '' }}</p>
                    <p class="text-sm text-stone-700 leading-relaxed">{{ $sec['bio'] ?? '' }}</p>
                    <ul class="space-y-2 text-sm text-stone-800">
                        @foreach($sec['bullets'] ?? [] as $b)
                            <li class="flex items-start gap-2">
                                <span style="color: {{ $sec['accent_color'] ?? '#f59e0b' }}">👉</span>
                                <span>{{ $b }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if(!empty($sec['quote']))
                        <blockquote class="italic font-semibold text-base leading-relaxed py-2" style="color: {{ $sec['accent_color'] ?? '#f59e0b' }}">
                            {{ $sec['quote'] }}
                        </blockquote>
                    @endif
                    @if(!empty($sec['closing_1']))
                        <p class="text-sm text-stone-700 leading-relaxed">{{ $sec['closing_1'] }}</p>
                    @endif
                    @if(!empty($sec['closing_2']))
                        <p class="text-sm text-stone-700 leading-relaxed">{{ $sec['closing_2'] }}</p>
                    @endif
                </div>

                <div class="lg:col-span-6 {{ $imageLeft ? 'lg:order-1' : '' }}">
                    <img src="{{ asset(ltrim($sec['image'] ?? '/images/founder-award-2025.webp', '/')) }}"
                         alt="{{ $sec['name'] ?? 'Founder' }}"
                         class="w-full rounded-2xl shadow-lg object-cover">
                </div>
            </div>
        </section>
    @elseif($sec['type'] === 'benefits')
        <section id="sec-benefits" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-6">
            <div class="grid lg:grid-cols-12 gap-10">
                <div class="lg:col-span-7 bg-white rounded-2xl border border-stone-200 p-6 sm:p-8 space-y-4">
                    <h2 class="font-serif text-2xl font-bold">{{ $sec['heading'] ?? 'Benefits & Learning Outcomes' }}</h2>
                    <ul class="space-y-3 text-sm text-stone-700">
                        @foreach($sec['outcomes'] ?? [] as $outcome)
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">✓</span>
                                <span>{{ $outcome }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <aside class="lg:col-span-5">
                    <div class="bg-amber-50/70 rounded-2xl border border-amber-200 p-6 space-y-3 h-full flex flex-col justify-between">
                        <div class="space-y-3">
                            <h3 class="font-serif text-lg font-bold text-stone-950">{{ $sec['side_heading'] ?? '' }}</h3>
                            <ul class="text-xs text-stone-800 space-y-2">
                                @foreach($sec['side_bullets'] ?? [] as $sb)
                                    <li>• {{ $sb }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <a href="#book-seat-form" class="inline-block w-fit mt-4 px-5 py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 text-xs font-semibold hover:bg-stone-900">
                            {{ $sec['side_cta'] ?? 'সিট কনফার্ম করুন ↑' }}
                        </a>
                    </div>
                </aside>
            </div>
        </section>
    @elseif($sec['type'] === 'testimonials' && $testimonials->isNotEmpty())
        <section id="sec-testimonials" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="mb-6">
                <h2 class="font-serif text-2xl sm:text-3xl font-bold">{{ $sec['heading'] ?? 'Student Stories' }}</h2>
                @if(!empty($sec['subtitle']))
                    <p class="text-sm text-stone-600 mt-1">{{ $sec['subtitle'] }}</p>
                @endif
            </div>
            <div class="grid md:grid-cols-3 gap-6">
                @foreach($testimonials as $t)
                    <div class="bg-white p-6 rounded-2xl border border-stone-200">
                        <div class="text-amber-500 text-sm mb-2">{{ str_repeat('★', $t->rating) }}</div>
                        <p class="text-stone-700 text-sm leading-relaxed">"{{ $t->quote }}"</p>
                        <div class="mt-4 pt-3 border-t border-stone-100">
                            <div class="font-semibold text-sm">{{ $t->student_name }}</div>
                            <div class="text-xs text-stone-500">{{ $t->course_title }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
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
