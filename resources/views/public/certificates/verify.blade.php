@extends('layouts.app')

@section('title', __('Certificate Verification — RDH Academy'))

@section('content')
@php($sectionsToRender = $pageSections ?? app(\App\Services\LandingPageBuilderService::class)->verifyDefaultSections())

@foreach($sectionsToRender as $sec)
    @if(!($sec['enabled'] ?? true))
        @continue
    @endif

    @if($sec['type'] === 'verify_card')
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-11 outline outline-1 outline-[#A8844A]/50 -outline-offset-[10px] text-center space-y-6">
                @if(!empty($sec['eyebrow']))
                    <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block">{{ __($sec['eyebrow']) }}</span>
                @endif
                <h1 class="font-editorial font-serif text-[clamp(30px,4vw,44px)] font-semibold text-[#2B2118]">{{ __($sec['heading'] ?? 'Verify RDH Certificate') }}</h1>
                @if(!empty($sec['subtitle']))
                    <p class="text-sm text-[#7B6B58]">{{ __($sec['subtitle']) }}</p>
                @endif

                <form method="GET" action="{{ route('certificates.verify') }}" class="flex flex-col sm:flex-row gap-2.5">
                    <input type="text" name="code" value="{{ $code }}" placeholder="{{ __('Enter Certificate ID...') }}"
                           class="flex-1 border border-[#E3D2B4] bg-[#FBF7F0] px-4 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    <button class="rdh-btn-gold cursor-pointer">{{ __('Verify') }}</button>
                </form>

                @if($code !== '')
                    @if($certificate && $certificate->status === 'valid')
                        <div class="p-5 bg-emerald-50 border border-emerald-200 text-left text-sm space-y-1.5 text-emerald-950">
                            <div class="font-semibold text-emerald-900">&checkmark; {{ __('Valid RDH Academy Certificate') }}</div>
                            <div><strong>{{ __('Certificate ID') }}:</strong> {{ $certificate->certificate_code }}</div>
                            <div><strong>{{ __('Student') }}:</strong> {{ $certificate->user->name }}</div>
                            <div><strong>{{ __('Course') }}:</strong> {{ $certificate->course->title }}</div>
                            <div><strong>{{ __('Issued On') }}:</strong> {{ $certificate->issued_at->format('d M Y') }}</div>
                        </div>
                    @else
                        <div class="p-5 bg-rose-50 border border-rose-200 text-sm text-rose-900">
                            {{ __('No valid certificate found for code') }} <strong>{{ $code }}</strong>.
                        </div>
                    @endif
                @endif
            </div>
        </div>
    @else
        @include('partials.builder-custom-section', ['sec' => $sec])
    @endif
@endforeach
@endsection
