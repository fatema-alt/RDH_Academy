@extends('layouts.portal')

@section('title', 'Support Tickets — RDH Academy')

@section('content')

<div class="bg-[#0c0a09] text-stone-100 min-h-[75vh] py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-8">
        <div class="lg:col-span-5 rounded-2xl bg-stone-900/90 border border-stone-800 p-6 h-fit">
            <h1 class="font-serif text-2xl font-bold text-white mb-4">Submit Support Request</h1>
            <form method="POST" action="{{ route('student.tickets.store') }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-stone-300 mb-1">Category</label>
                    <select name="category" class="w-full rounded-xl border border-stone-700 bg-stone-950 text-white px-3 py-2">
                        <option value="course_access">Course Access</option>
                        <option value="payment">Payment &amp; Billing</option>
                        <option value="technical">Video Playback / Technical</option>
                        <option value="general">General</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-300 mb-1">Subject</label>
                    <input type="text" name="subject" required class="w-full rounded-xl border border-stone-700 bg-stone-950 text-white px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-300 mb-1">Related Course (Optional)</label>
                    <select name="course_id" class="w-full rounded-xl border border-stone-700 bg-stone-950 text-white px-3 py-2">
                        <option value="">None</option>
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}">{{ $c->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-300 mb-1">Message</label>
                    <textarea name="message" rows="4" required class="w-full rounded-xl border border-stone-700 bg-stone-950 text-white px-3 py-2"></textarea>
                </div>
                <button class="w-full py-2.5 rounded-xl bg-amber-500 text-stone-950 font-bold hover:bg-amber-400">Submit Ticket</button>
            </form>
        </div>

        <div class="lg:col-span-7 space-y-4">
            <h2 class="font-serif text-2xl font-bold text-white">Your Tickets</h2>
            @forelse($tickets as $t)
                <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-5 space-y-2 text-sm">
                    <div class="flex justify-between items-center">
                        <span class="font-mono text-xs font-bold text-amber-400">{{ $t->ticket_number }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs bg-stone-800 text-stone-200">{{ ucfirst(str_replace('_', ' ', $t->status)) }}</span>
                    </div>
                    <div class="font-semibold text-white">{{ $t->subject }}</div>
                    <p class="text-stone-300 text-xs">{{ $t->message }}</p>
                    @if($t->admin_reply)
                        <div class="p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs text-emerald-200 mt-2">
                            <strong>Support Reply:</strong> {{ $t->admin_reply }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-8 text-center text-stone-500 text-sm">No support tickets yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
