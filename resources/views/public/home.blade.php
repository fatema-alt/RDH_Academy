@extends('layouts.app')

@section('title', \App\Models\Setting::getValue('site_name', 'RDH Academy of Beautification'))

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<section class="bg-stone-950 border-b border-amber-500/20 w-full overflow-hidden">
    <img src="{{ asset('images/home-hero-banner.webp') }}"
         alt="RDH Academy of Beautification — Our Services"
         class="w-full h-auto max-h-[calc(100vh-4.5rem)] object-cover object-center block">
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <div class="flex items-end justify-between mb-8">
        <div>
            <h2 class="font-serif text-3xl font-bold text-stone-900">Featured Courses & Packages</h2>
            <p class="text-stone-600 mt-1">Recorded online mastery, live cohorts, studio diplomas, and bridal packages.</p>
        </div>
        <a href="{{ route('courses.index') }}" class="text-sm font-semibold text-amber-700 hover:underline">View all courses &rarr;</a>
    </div>

    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($featuredCourses as $course)
            @include('partials.course-card', ['course' => $course])
        @endforeach
    </div>
</section>

<section class="bg-white border-y border-stone-200 py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="font-serif text-3xl font-bold text-stone-900 mb-6">Specializations</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach($categories as $category)
                <a href="{{ route('courses.index', ['category' => $category->slug]) }}" class="p-5 rounded-2xl border border-stone-200 hover:border-amber-400 hover:bg-amber-50/50 transition">
                    <div class="font-semibold text-stone-900">{{ $category->name }}</div>
                    <p class="text-xs text-stone-500 mt-1">{{ $category->description }}</p>
                    <div class="text-xs font-semibold text-amber-700 mt-3">{{ $category->courses_count }} courses</div>
                </a>
            @endforeach
        </div>
    </div>
</section>

@if($founder)
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <div class="text-center mb-6">
        <span class="text-xs font-bold uppercase tracking-widest text-amber-600">RDH Faculty</span>
        <h2 class="font-serif text-3xl sm:text-4xl font-bold text-stone-900 mt-1">Meet Your Instructor</h2>
    </div>
    <div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-10 grid lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-6 space-y-4">
            <h3 class="font-serif text-3xl sm:text-4xl font-bold text-amber-500">Umma Habiba</h3>
            <p class="font-bold text-stone-900 text-base">Founder &amp; Lead Trainer, RDH Academy of Beautification</p>
            <p class="text-sm text-stone-700 leading-relaxed">
                With years of hands-on salon experience, <strong>Umma Habiba</strong> has helped hundreds of beauticians take their careers to the next level through practical, industry-focused training.
            </p>
            <ul class="space-y-2 text-sm text-stone-800">
                <li class="flex items-start gap-2"><span class="text-amber-500">👉</span><span>Worked with 10000+ salon clients</span></li>
                <li class="flex items-start gap-2"><span class="text-amber-500">👉</span><span>Trained 5000+ learners across Bangladesh</span></li>
                <li class="flex items-start gap-2"><span class="text-amber-500">👉</span><span>Specialized in <strong>Hair Rebonding, Hair Spa, Damage Treatment, and Client Consultation</strong></span></li>
            </ul>
            <blockquote class="italic font-semibold text-base leading-relaxed py-2 text-amber-500">
                “She doesn't just teach techniques — She mentors, inspires, and shows how to confidently apply skills in real client scenarios.”
            </blockquote>
            <p class="text-sm text-stone-700 leading-relaxed">{{ $founder->bio }}</p>
            <a href="{{ route('about') }}" class="inline-block mt-2 px-5 py-2.5 rounded-xl bg-stone-950 text-amber-400 text-sm font-semibold hover:bg-stone-900">
                Meet Our Trainers &rarr;
            </a>
        </div>
        <div class="lg:col-span-6">
            <img src="{{ asset('images/founder-award-2025.webp') }}"
                 alt="Umma Habiba — Founder & Lead Trainer, RDH Academy of Beautification"
                 class="w-full rounded-2xl shadow-lg object-cover">
        </div>
    </div>
</section>
@endif

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <h2 class="font-serif text-3xl font-bold mb-6">Student Stories</h2>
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

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="grid md:grid-cols-2 gap-10">
        <div>
            <h2 class="font-serif text-3xl font-bold mb-4">Frequently Asked Questions</h2>
            <div class="space-y-3">
                @foreach($faqs as $faq)
                    <details class="bg-white rounded-xl border border-stone-200 p-4">
                        <summary class="font-semibold text-sm cursor-pointer">{{ $faq->question }}</summary>
                        <p class="text-sm text-stone-600 mt-2">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-6 flex flex-col justify-between">
            <div>
                <h2 class="font-serif text-2xl font-bold mb-2">Ready to Start Your Beauty Career?</h2>
                <p class="text-sm text-stone-600 mb-6">Have questions about batches, online access, or bridal services? Reach out to our admissions desk.</p>
                <div class="space-y-2 text-sm text-stone-700">
                    <p><strong>Phone:</strong> {{ \App\Models\Setting::getValue('contact_phone') }}</p>
                    <p><strong>Email:</strong> {{ \App\Models\Setting::getValue('contact_email') }}</p>
                    <p><strong>Studio:</strong> {{ \App\Models\Setting::getValue('contact_address') }}</p>
                </div>
            </div>
            <div class="mt-6 flex gap-3">
                <a href="{{ route('courses.index') }}" class="px-5 py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 text-sm font-semibold hover:bg-stone-900">Browse Courses</a>
                <a href="{{ route('contact') }}" class="px-5 py-2.5 rounded-xl border border-stone-300 text-sm font-semibold hover:bg-stone-50">Contact Us</a>
            </div>
        </div>
    </div>
</section>
@endsection
