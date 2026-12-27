@extends('layouts.admin')

@section('title', 'Support Tickets')
@section('heading', 'Student Support & Ticket Desk')

@section('content')
<div class="space-y-6 text-xs">
    {{-- Filter & Staff Performance --}}
    <div class="grid lg:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-stone-200 p-4 lg:col-span-2 flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('admin.tickets.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="status" class="rounded-xl border px-3 py-2">
                    <option value="all" @selected(($status ?? 'all') === 'all')>All Statuses</option>
                    @foreach(['open', 'in_progress', 'resolved', 'closed'] as $st)
                        <option value="{{ $st }}" @selected(($status ?? 'all') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
                <select name="priority" class="rounded-xl border px-3 py-2">
                    <option value="all" @selected(($priority ?? 'all') === 'all')>All Priorities</option>
                    @foreach(['low', 'normal', 'high', 'urgent'] as $pr)
                        <option value="{{ $pr }}" @selected(($priority ?? 'all') === $pr)>{{ ucfirst($pr) }}</option>
                    @endforeach
                </select>
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Filter</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 p-4 space-y-1">
            <div class="font-semibold text-stone-900">Staff Response Performance</div>
            @forelse($staffPerformance ?? [] as $sp)
                <div class="flex justify-between text-stone-600">
                    <span>{{ $sp->replier?->name ?? 'Staff' }}</span>
                    <span>{{ $sp->replies_count }} replies ({{ $sp->resolved_count }} resolved)</span>
                </div>
            @empty
                <div class="text-stone-500">No replies logged yet.</div>
            @endforelse
        </div>
    </div>

    <div class="space-y-4">
        @foreach($tickets as $ticket)
            <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3 text-sm">
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <div>
                        <span class="font-mono text-xs font-bold text-stone-500">{{ $ticket->ticket_number }}</span>
                        <span class="font-semibold ml-2">{{ $ticket->subject }}</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">{{ ucfirst($ticket->priority ?? 'normal') }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-stone-100">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
                    </div>
                </div>
                <div class="text-xs text-stone-500">
                    Student: {{ $ticket->user->name }} ({{ $ticket->user->email }}) · Category: {{ $ticket->category }}
                    @if($ticket->assignee) · Assigned: <strong>{{ $ticket->assignee->name }}</strong>@endif
                    @if($ticket->resolved_at) · Resolved in {{ $ticket->created_at->diffForHumans($ticket->resolved_at, true) }}@endif
                </div>
                <p class="text-stone-700 text-xs">{{ $ticket->message }}</p>

                @if($ticket->replies->isNotEmpty())
                    <div class="bg-stone-50 rounded-xl p-3 space-y-1.5 text-xs">
                        @foreach($ticket->replies->take(3) as $rep)
                            <div>
                                <strong>{{ $rep->user?->name ?? 'Staff' }}</strong>
                                @if($rep->is_internal)<span class="text-amber-700 font-semibold">[Internal Note]</span>@endif:
                                {{ $rep->message }}
                            </div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" class="grid sm:grid-cols-6 gap-2 pt-2 border-t border-stone-100 text-xs">
                    @csrf
                    <input type="text" name="admin_reply" value="{{ $ticket->admin_reply }}" placeholder="Write reply or internal note..." required class="sm:col-span-2 rounded-lg border border-stone-300 px-3 py-1.5">
                    <select name="status" class="rounded-lg border border-stone-300 px-2 py-1.5">
                        @foreach(['open', 'in_progress', 'resolved', 'closed'] as $st)
                            <option value="{{ $st }}" @selected($ticket->status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                    <select name="priority" class="rounded-lg border border-stone-300 px-2 py-1.5">
                        @foreach(['low', 'normal', 'high', 'urgent'] as $pr)
                            <option value="{{ $pr }}" @selected(($ticket->priority ?? 'normal') === $pr)>{{ ucfirst($pr) }}</option>
                        @endforeach
                    </select>
                    <select name="assigned_to" class="rounded-lg border border-stone-300 px-2 py-1.5">
                        <option value="">Unassigned</option>
                        @foreach($staffUsers ?? [] as $su)
                            <option value="{{ $su->id }}" @selected($ticket->assigned_to === $su->id)>{{ $su->name }}</option>
                        @endforeach
                    </select>
                    <div class="flex items-center gap-2">
                        <label class="inline-flex items-center gap-1"><input type="checkbox" name="is_internal" value="1"> Internal</label>
                        <button class="flex-1 rounded-lg bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold py-1.5 px-2 cursor-pointer">Send</button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
    <div class="mt-4">{{ $tickets->links() }}</div>
</div>
@endsection
