@extends('layouts.app')

@section('title', 'Certificate Verification — RDH Academy')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <div class="bg-white rounded-2xl border border-stone-200 p-8 text-center space-y-6">
        <h1 class="font-serif text-3xl font-bold">Verify RDH Certificate</h1>
        <p class="text-sm text-stone-600">Enter a unique RDH Certificate ID (e.g. <code>RDH-2026-XXXXXX</code>) to verify authenticity.</p>

        <form method="GET" action="{{ route('certificates.verify') }}" class="flex gap-2">
            <input type="text" name="code" value="{{ $code }}" placeholder="Enter Certificate ID..." class="flex-1 rounded-xl border border-stone-300 px-4 py-2.5 text-sm">
            <button class="px-5 py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 text-sm font-semibold hover:bg-stone-900">Verify</button>
        </form>

        @if($code !== '')
            @if($certificate && $certificate->status === 'valid')
                <div class="p-5 rounded-xl bg-emerald-50 border border-emerald-200 text-left text-sm space-y-1">
                    <div class="font-bold text-emerald-900">✓ Valid RDH Academy Certificate</div>
                    <div><strong>Certificate ID:</strong> {{ $certificate->certificate_code }}</div>
                    <div><strong>Student:</strong> {{ $certificate->user->name }}</div>
                    <div><strong>Course:</strong> {{ $certificate->course->title }}</div>
                    <div><strong>Issued On:</strong> {{ $certificate->issued_at->format('d M Y') }}</div>
                </div>
            @else
                <div class="p-5 rounded-xl bg-rose-50 border border-rose-200 text-sm text-amber-700">
                    No valid certificate found for code <strong>{{ $code }}</strong>.
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
