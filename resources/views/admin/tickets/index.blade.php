@extends('layouts.admin')

@section('title', 'Support Tickets')
@section('heading', 'Student Support Requests')

@section('content')
<div class="space-y-4">
    @foreach($tickets as $ticket)
        <div class="bg-white rounded-xl border border-stone-200 p-5 space-y-3 text-sm">
            <div class="flex justify-between items-center">
                <div>
                    <span class="font-mono text-xs font-bold text-stone-500">{{ $ticket->ticket_number }}</span>
                    <span class="font-semibold ml-2">{{ $ticket->subject }}</span>
                </div>
                <span class="px-2 py-0.5 rounded-full text-xs bg-stone-100">{{ ucfirst($ticket->status) }}</span>
            </div>
            <div class="text-xs text-stone-500">Student: {{ $ticket->user->name }} ({{ $ticket->user->email }}) • Category: {{ $ticket->category }}</div>
            <p class="text-stone-700 text-xs">{{ $ticket->message }}</p>

            <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" class="grid sm:grid-cols-4 gap-2 pt-2 border-t border-stone-100 text-xs">
                @csrf
                <input type="text" name="admin_reply" value="{{ $ticket->admin_reply }}" placeholder="Write support reply..." required class="sm:col-span-2 rounded-lg border border-stone-300 px-3 py-1.5">
                <select name="status" class="rounded-lg border border-stone-300 px-2 py-1.5">
                    @foreach(['open', 'in_progress', 'resolved', 'closed'] as $st)
                        <option value="{{ $st }}" @selected($ticket->status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
                <button class="rounded-lg bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold py-1.5">Send Reply</button>
            </form>
        </div>
    @endforeach
</div>
<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
