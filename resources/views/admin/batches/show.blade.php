@extends('layouts.admin')
@section('title', $batch->name)
@section('heading', 'Batch: ' . $batch->name)

@section('content')
<div class="space-y-6 text-xs">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-base text-stone-900">Batch Settings &amp; Trainer</h2>
            <a href="{{ route('admin.batches.index') }}" class="text-amber-700 hover:underline">&larr; All Batches</a>
        </div>
        <form method="POST" action="{{ route('admin.batches.update', $batch) }}" class="grid md:grid-cols-4 gap-3">
            @csrf @method('PUT')
            <input type="text" name="name" value="{{ $batch->name }}" required class="rounded-xl border px-3 py-2">
            <select name="instructor_id" class="rounded-xl border px-3 py-2">
                <option value="">Course Default Trainer</option>
                @foreach($instructors as $trainer)
                    <option value="{{ $trainer->id }}" @selected($batch->instructor_id === $trainer->id)>{{ $trainer->name }}</option>
                @endforeach
            </select>
            <input type="number" name="seat_limit" value="{{ $batch->seat_limit }}" min="1" required class="rounded-xl border px-3 py-2">
            <select name="status" class="rounded-xl border px-3 py-2">
                @foreach(['upcoming', 'ongoing', 'completed', 'cancelled'] as $st)
                    <option value="{{ $st }}" @selected($batch->status === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <input type="date" name="start_date" value="{{ $batch->start_date?->format('Y-m-d') }}" class="rounded-xl border px-3 py-2">
            <input type="date" name="end_date" value="{{ $batch->end_date?->format('Y-m-d') }}" class="rounded-xl border px-3 py-2">
            <input type="text" name="venue" value="{{ $batch->venue }}" placeholder="Venue" class="rounded-xl border px-3 py-2">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Save Batch</button>
        </form>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
            <h2 class="font-semibold text-base text-stone-900">Schedule Class Session</h2>
            <form method="POST" action="{{ route('admin.batches.sessions.store', $batch) }}" class="grid sm:grid-cols-2 gap-2.5">
                @csrf
                <input type="text" name="title" required placeholder="Session Topic *" class="rounded-xl border px-3 py-2 sm:col-span-2">
                <input type="date" name="session_date" required class="rounded-xl border px-3 py-2">
                <select name="delivery_mode" class="rounded-xl border px-3 py-2">
                    <option value="physical">Physical</option>
                    <option value="online">Online</option>
                    <option value="hybrid">Hybrid</option>
                </select>
                <input type="text" name="start_time" placeholder="Start (e.g. 10:00 AM)" class="rounded-xl border px-3 py-2">
                <input type="text" name="end_time" placeholder="End (e.g. 12:00 PM)" class="rounded-xl border px-3 py-2">
                <input type="text" name="location" placeholder="Room / Venue" class="rounded-xl border px-3 py-2">
                <input type="text" name="meeting_link" placeholder="Meeting URL" class="rounded-xl border px-3 py-2">
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold sm:col-span-2 cursor-pointer">Add Class Session</button>
            </form>

            <div class="divide-y divide-stone-100">
                @forelse($batch->classSessions as $session)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold text-stone-900">{{ $session->title }}</div>
                            <div class="text-stone-500">{{ $session->session_date->format('d M Y') }} {{ $session->start_time }} · {{ ucfirst($session->delivery_mode) }} ({{ ucfirst($session->status) }})</div>
                        </div>
                        <form method="POST" action="{{ route('admin.class-sessions.status', $session) }}" class="flex items-center gap-1.5">
                            @csrf @method('PATCH')
                            <select name="status" class="rounded-lg border px-2 py-1">
                                @foreach(['scheduled', 'completed', 'cancelled', 'rescheduled'] as $st)
                                    <option value="{{ $st }}" @selected($session->status === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                            <button title="Update" aria-label="Update" class="inline-flex items-center justify-center p-1.5 rounded-lg bg-stone-950 text-amber-300 hover:bg-stone-800 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="text-stone-500 py-3">No sessions scheduled yet.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
            <h2 class="font-semibold text-base text-stone-900">Batch Attendance ({{ $batch->students->count() }} Students)</h2>
            <form method="POST" action="{{ route('admin.batches.session-attendance', $batch) }}" class="space-y-3">
                @csrf
                <div class="grid sm:grid-cols-2 gap-2">
                    <input type="date" name="session_date" value="{{ now()->toDateString() }}" required class="rounded-xl border px-3 py-2">
                    <select name="class_session_id" class="rounded-xl border px-3 py-2">
                        <option value="">Optional Session Link</option>
                        @foreach($batch->classSessions as $session)
                            <option value="{{ $session->id }}">{{ $session->session_date->format('d M') }} — {{ $session->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="divide-y divide-stone-100">
                    @forelse($batch->students as $bs)
                        @php($sum = $attendanceSummary[$bs->user_id] ?? ['percentage' => 100, 'present' => 0, 'total' => 0])
                        <div class="py-2 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-semibold text-stone-900">{{ $bs->user?->name }}</div>
                                <div class="text-stone-500">Attendance: {{ $sum['percentage'] }}% ({{ $sum['present'] }}/{{ $sum['total'] }})</div>
                            </div>
                            <select name="statuses[{{ $bs->user_id }}]" class="rounded-lg border px-2 py-1">
                                <option value="present">Present</option>
                                <option value="late">Late</option>
                                <option value="excused">Excused</option>
                                <option value="absent">Absent</option>
                            </select>
                        </div>
                    @empty
                        <div class="text-stone-500 py-3">No students assigned to this batch yet.</div>
                    @endforelse
                </div>
                @if($batch->students->isNotEmpty())
                    <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Save Attendance</button>
                @endif
            </form>
        </div>
    </div>
</div>
@endsection
