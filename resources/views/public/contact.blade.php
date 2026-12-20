@extends('layouts.app')

@section('title', __('Contact & Admissions — RDH Academy'))

@section('content')
@php($sectionsToRender = $pageSections ?? app(\App\Services\LandingPageBuilderService::class)->contactDefaultSections())

@foreach($sectionsToRender as $sec)
    @if(!($sec['enabled'] ?? true))
        @continue
    @endif

    @if($sec['type'] === 'page_hero')
        <section class="rdh-hero-bg border-b border-[#E3D2B4] py-14 text-center">
            <div class="max-w-3xl mx-auto px-6">
                @if(!empty($sec['eyebrow']))
                    <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ __($sec['eyebrow']) }}</span>
                @endif
                <h1 class="font-editorial font-serif text-[clamp(34px,5vw,54px)] font-semibold text-[#2B2118]">{{ __($sec['heading'] ?? 'Contact RDH Academy') }}</h1>
                @if(!empty($sec['subtitle']))
                    <p class="text-[#7B6B58] mt-2">{{ __($sec['subtitle']) }}</p>
                @endif
            </div>
        </section>

    @elseif($sec['type'] === 'contact_form_section')
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-14 grid md:grid-cols-12 gap-8 items-start">
            <div class="md:col-span-5 bg-[#FFFDF9] border border-[#E3D2B4] p-7 outline outline-1 outline-[#A8844A]/40 -outline-offset-[8px] space-y-4">
                <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ __($sec['card_heading'] ?? 'Mirpur-6 Studio') }}</h2>
                <div class="space-y-2.5 text-sm text-[#7B6B58]">
                    <p><strong class="text-[#2B2118] font-medium">{{ __('Phone') }}:</strong> {{ \App\Models\Setting::getValue('contact_phone') }}</p>
                    <p><strong class="text-[#2B2118] font-medium">{{ __('Email') }}:</strong> <span class="break-all">{{ \App\Models\Setting::getValue('contact_email') }}</span></p>
                    <p><strong class="text-[#2B2118] font-medium">{{ __('Address') }}:</strong> {{ \App\Models\Setting::getValue('contact_address') }}</p>
                </div>
            </div>

            <div class="md:col-span-7 bg-[#FFFDF9] border border-[#E3D2B4] p-7 sm:p-8">
                <form method="POST" action="{{ route('contact.submit') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Full Name') }}</label>
                        <input type="text" name="name" required class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Email') }}</label>
                            <input type="email" name="email" required class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                        </div>
                        <div>
                            <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Phone') }}</label>
                            <input type="text" name="phone" class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Subject') }}</label>
                        <input type="text" name="subject" class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    </div>
                    <div>
                        <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Message') }}</label>
                        <textarea name="message" rows="4" required class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]"></textarea>
                    </div>
                    <button class="rdh-btn-gold cursor-pointer">{{ __('Send Enquiry') }}</button>
                </form>
            </div>
        </div>

    @else
        @include('partials.builder-custom-section', ['sec' => $sec])
    @endif
@endforeach
@endsection
