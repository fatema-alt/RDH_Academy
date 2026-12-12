@extends('layouts.admin')

@section('title', 'Courses & Curriculum')
@section('heading', 'Course & Curriculum Management')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="mb-4 flex justify-end">
    <a href="{{ route('admin.courses.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 text-sm font-semibold hover:bg-stone-900 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        <span>Create Course</span>
    </a>
</div>

<div class="bg-white rounded-xl border border-stone-200 overflow-hidden">
    <table class="w-full text-sm text-left">
        <thead class="bg-stone-50 border-b border-stone-200 text-xs uppercase text-stone-500">
            <tr>
                <th class="px-4 py-3">Course</th>
                <th class="px-4 py-3">Type</th>
                <th class="px-4 py-3">Price</th>
                <th class="px-4 py-3">Lessons / Enr.</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Manage</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @foreach($courses as $course)
                <tr class="hover:bg-stone-50/70 transition">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-16 h-11 rounded-lg border border-stone-200 bg-stone-100 overflow-hidden flex items-center justify-center flex-shrink-0">
                                @if(!empty($course->thumbnail))
                                    <img src="{{ asset('storage/' . $course->thumbnail) }}" alt="{{ $course->title }}" class="w-full h-full object-cover">
                                @else
                                    <svg class="w-5 h-5 text-stone-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5V7.5A2.5 2.5 0 0 1 5.5 5h13A2.5 2.5 0 0 1 21 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 16.5z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m8 14 2.5-2.5a1.5 1.5 0 0 1 2.12 0L16 15m-2-5h.01"/>
                                    </svg>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="font-semibold text-stone-900">{{ $course->title }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-xs text-stone-600">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m15 10 4.553-2.276A1 1 0 0 1 21 8.618v6.764a1 1 0 0 1-1.447.894L15 14M5 18h8a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2z"/></svg>
                            <span>{{ $course->courseType->name }}</span>
                        </span>
                    </td>
                    <td class="px-4 py-3 font-medium text-stone-900">{{ $course->priceRangeLabel($currency) }}</td>
                    <td class="px-4 py-3 text-xs text-stone-600">
                        <div class="inline-flex items-center gap-3">
                            <span class="inline-flex items-center gap-1" title="Lessons">
                                <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                {{ $course->lessons_count }}
                            </span>
                            <span class="inline-flex items-center gap-1" title="Students">
                                <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 0 0-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 0 1 5.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 0 1 9.288 0M15 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/></svg>
                                {{ $course->enrollments_count }}
                            </span>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium {{ $course->status === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-700' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $course->status === 'published' ? 'bg-emerald-500' : 'bg-stone-400' }}"></span>
                            {{ ucfirst($course->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.courses.edit', $course) }}" title="Edit &amp; Curriculum" aria-label="Edit &amp; Curriculum"
                           class="inline-flex items-center justify-center p-2 rounded-lg text-amber-700 hover:bg-amber-50 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a2.1 2.1 0 1 1 2.97 2.97L7.5 19.79l-4 1 1-4L16.862 4.487z"/></svg>
                        </a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $courses->links() }}</div>
@endsection
