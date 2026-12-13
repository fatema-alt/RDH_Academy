@extends('layouts.app')

@section('title', 'Certificate Verification — RDH Academy')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-11 outline outline-1 outline-[#A8844A]/50 -outline-offset-[10px] text-center space-y-6">
        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block">Official Registry</span>
        <h1 class="font-serif text-[clamp(30px,4vw,44px)] font-medium text-[#2B2118]">Verify RDH Certificate</h1>
        <p class="text-sm text-[#7B6B58]">Enter a unique RDH Certificate ID (e.g. <code class="text-[#2B2118] bg-[#F0E5D1] px-1.5 py-0.5">RDH-2026-XXXXXX</code>) to verify authenticity.</p>

        <form method="GET" action="{{ route('certificates.verify') }}" class="flex flex-col sm:flex-row gap-2.5">
            <input type="text" name="code" value="{{ $code }}" placeholder="Enter Certificate ID..."
                   class="flex-1 border border-[#E3D2B4] bg-[#FBF7F0] px-4 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            <button class="rdh-btn-gold cursor-pointer">Verify</button>
        </form>

        @if($code !== '')
            @if($certificate && $certificate->status === 'valid')
                <div class="p-5 bg-emerald-50 border border-emerald-200 text-left text-sm space-y-1.5 text-emerald-950">
                    <div class="font-semibold text-emerald-900">&checkmark; Valid RDH Academy Certificate</div>
                    <div><strong>Certificate ID:</strong> {{ $certificate->certificate_code }}</div>
                    <div><strong>Student:</strong> {{ $certificate->user->name }}</div>
                    <div><strong>Course:</strong> {{ $certificate->course->title }}</div>
                    <div><strong>Issued On:</strong> {{ $certificate->issued_at->format('d M Y') }}</div>
                </div>
            @else
                <div class="p-5 bg-rose-50 border border-rose-200 text-sm text-rose-900">
                    No valid certificate found for code <strong>{{ $code }}</strong>.
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
