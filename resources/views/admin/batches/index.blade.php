@extends('layouts.admin')
@section('title', 'Batches & Sessions')
@section('heading', 'Batch & Class Session Management')

@section('content')
<div class="space-y-6 text-xs">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
        <h2 class="font-semibold text-base text-stone-900">Create New Batch</h2>
        <form method="POST" action="{{ route('admin.batches.store') }}" class="grid md:grid-cols-4 gap-3">
            @csrf
            <select name="course_id" required class="rounded-xl border px-3 py-2">
                <option value="">Select Course *</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}">{{ $course->title }}</option>
                @endforeach
            </select>
            <input type="text" name="name" required placeholder="Batch Name *" class="rounded-xl border px-3 py-2">
            <select name="instructor_id" class="rounded-xl border px-3 py-2">
                <option value="">Assigned Trainer</option>
                @foreach($instructors as $trainer)
                    <option value="{{ $trainer->id }}">{{ $trainer->name }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-xl border px-3 py-2">
                <option value="upcoming">Upcoming</option>
                <option value="ongoing">Ongoing</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <input type="date" name="start_date" class="rounded-xl border px-3 py-2" title="Start Date">
            <input type="date" name="end_date" class="rounded-xl border px-3 py-2" title="End Date">
            <input type="number" name="seat_limit" value="30" min="1" required placeholder="Capacity" class="rounded-xl border px-3 py-2">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold hover:bg-amber-700 cursor-pointer">Create Batch</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-4 flex flex-wrap items-center gap-2">
        <form method="GET" action="{{ route('admin.batches.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="status" class="rounded-xl border px-3 py-2">
                <option value="all" @selected($status === 'all')>All Statuses</option>
                <option value="upcoming" @selected($status === 'upcoming')>Upcoming</option>
                <option value="ongoing" @selected($status === 'ongoing')>Ongoing</option>
                <option value="completed" @selected($status === 'completed')>Completed</option>
                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
            </select>
            <input type="text" name="q" value="{{ $search }}" placeholder="Search batch..." class="rounded-xl border px-3 py-2 w-60">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-stone-200 text-[11px] uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Batch</th>
                    <th class="px-4 py-3">Course &amp; Trainer</th>
                    <th class="px-4 py-3">Dates</th>
                    <th class="px-4 py-3">Capacity</th>
                    <th class="px-4 py-3">Sessions</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Manage</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($batches as $batch)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-stone-900">{{ $batch->name }}</td>
                        <td class="px-4 py-3">{{ $batch->course?->title }}<br><span class="text-stone-500">{{ $batch->instructor?->name ?? 'Course Trainer' }}</span></td>
                        <td class="px-4 py-3 text-stone-500">{{ $batch->start_date?->format('d M Y') ?? 'TBD' }} — {{ $batch->end_date?->format('d M Y') ?? 'TBD' }}</td>
                        <td class="px-4 py-3">{{ $batch->students_count }} / {{ $batch->seat_limit }}</td>
                        <td class="px-4 py-3">{{ $batch->class_sessions_count }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">{{ ucfirst($batch->status) }}</span></td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.batches.show', $batch) }}" class="px-3 py-1 rounded-lg bg-stone-950 text-amber-300 font-semibold">Sessions &amp; Attendance &rarr;</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-stone-500">No batches found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $batches->links() }}
</div>
@endsection
