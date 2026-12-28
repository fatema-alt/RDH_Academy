@extends('layouts.portal')

@section('title', __('Support Tickets — RDH Academy'))

@section('content')
<div class="rdh-marble-bg min-h-[78vh] py-10">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-5 bg-[#FFFDF9] border border-[#E3D2B4] p-7 h-fit">
            <span class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#A8844A] block mb-1">{{ __('Help Desk') }}</span>
            <h1 class="font-serif text-3xl font-medium text-[#2B2118] mb-5">{{ __('Submit Support Request') }}</h1>
            <form method="POST" action="{{ route('student.tickets.store') }}" class="space-y-4 text-sm">
                @csrf
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Category') }}</label>
                    <select name="category" class="w-full border border-[#E3D2B4] bg-[#FBF7F0] text-[#2B2118] px-3.5 py-2.5 focus:outline-none focus:border-[#A8844A]">
                        <option value="course_access">{{ __('Course Access') }}</option>
                        <option value="payment">{{ __('Payment & Billing') }}</option>
                        <option value="technical">{{ __('Video Playback / Technical') }}</option>
                        <option value="general">{{ __('General') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Subject') }}</label>
                    <input type="text" name="subject" required class="w-full border border-[#E3D2B4] bg-[#FBF7F0] text-[#2B2118] px-3.5 py-2.5 focus:outline-none focus:border-[#A8844A]">
                </div>
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Related Course (Optional)') }}</label>
                    <select name="course_id" class="w-full border border-[#E3D2B4] bg-[#FBF7F0] text-[#2B2118] px-3.5 py-2.5 focus:outline-none focus:border-[#A8844A]">
                        <option value="">{{ __('None') }}</option>
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}">{{ $c->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Message') }}</label>
                    <textarea name="message" rows="4" required class="w-full border border-[#E3D2B4] bg-[#FBF7F0] text-[#2B2118] px-3.5 py-2.5 focus:outline-none focus:border-[#A8844A]"></textarea>
                </div>
                <button class="rdh-btn-gold w-full cursor-pointer">{{ __('Submit Ticket') }}</button>
            </form>
        </div>

        <div class="lg:col-span-7 space-y-4">
            <h2 class="font-serif text-3xl font-medium text-[#2B2118]">{{ __('Your Tickets') }}</h2>
            @forelse($tickets as $t)
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 space-y-2.5 text-sm">
                    <div class="flex justify-between items-center">
                        <span class="font-mono text-xs font-medium text-[#A8844A]">{{ $t->ticket_number }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs bg-[#F0E5D1] text-[#2B2118] border border-[#E3D2B4]">{{ __(ucfirst(str_replace('_', ' ', $t->status))) }}</span>
                    </div>
                    <div class="font-medium text-[#2B2118]">{{ $t->subject }}</div>
                    <p class="text-[#7B6B58] text-xs leading-relaxed">{{ $t->message }}</p>
                    @if($t->admin_reply)
                        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-xs text-emerald-950 mt-2">
                            <strong>{{ __('Support Reply:') }}</strong> {{ $t->admin_reply }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-10 text-center text-[#7B6B58] text-sm">{{ __('No support tickets yet.') }}</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
