@extends('layouts.admin')
@section('title', 'Trainers & Instructors')
@section('heading', 'Trainer Profiles & Workload')

@section('content')
<div class="space-y-6 text-xs">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
        <h2 class="font-semibold text-base text-stone-900">Create Trainer Profile</h2>
        <form method="POST" action="{{ route('admin.trainers.store') }}" class="grid md:grid-cols-4 gap-3">
            @csrf
            <input type="text" name="name" required placeholder="Trainer Name *" class="rounded-xl border px-3 py-2">
            <select name="user_id" class="rounded-xl border px-3 py-2">
                <option value="">Link Staff Account (Optional)</option>
                @foreach($staffUsers as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>@endforeach
            </select>
            <input type="text" name="title" placeholder="Designation / Title" class="rounded-xl border px-3 py-2">
            <input type="text" name="phone" placeholder="Phone" class="rounded-xl border px-3 py-2">
            <input type="email" name="email" placeholder="Email" class="rounded-xl border px-3 py-2">
            <input type="text" name="qualifications" placeholder="Qualifications" class="rounded-xl border px-3 py-2">
            <input type="text" name="specializations_text" placeholder="Specializations (comma separated)" class="rounded-xl border px-3 py-2">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Save Trainer</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-stone-200 text-[11px] uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Trainer</th>
                    <th class="px-4 py-3">Qualifications &amp; Specializations</th>
                    <th class="px-4 py-3">Courses</th>
                    <th class="px-4 py-3">Batches</th>
                    <th class="px-4 py-3">Practicals Graded</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($trainers as $trainer)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-stone-900">{{ $trainer->name }}</div>
                            <div class="text-stone-500">{{ $trainer->title }} @if($trainer->user) · Linked: {{ $trainer->user->email }}@endif</div>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $trainer->qualifications ?: '—' }}</div>
                            <div class="text-stone-500">{{ implode(', ', $trainer->specializations ?? []) }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $trainer->courses->count() }}</td>
                        <td class="px-4 py-3">{{ $trainer->batches->count() }}</td>
                        <td class="px-4 py-3">{{ $trainer->practicalAssessments->count() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-stone-500">No trainers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $trainers->links() }}
</div>
@endsection
