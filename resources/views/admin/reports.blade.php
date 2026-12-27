@extends('layouts.admin')

@section('title', 'Reports & Exports')
@section('heading', 'Sales, Enrollment & Batch Reports')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="mb-4 flex flex-wrap justify-between items-center gap-2">
    <form method="GET" action="{{ route('admin.reports.export') }}" class="flex flex-wrap items-center gap-2 text-xs">
        <select name="status" class="rounded-xl border px-3 py-2">
            <option value="all">All Order Statuses</option>
            <option value="paid">Paid</option>
            <option value="pending">Pending</option>
            <option value="refunded">Refunded</option>
        </select>
        <input type="date" name="from" class="rounded-xl border px-3 py-2">
        <input type="date" name="to" class="rounded-xl border px-3 py-2">
        <button class="px-4 py-2 rounded-xl bg-emerald-700 text-white font-semibold cursor-pointer">Export Sales CSV</button>
    </form>
    @if(auth()->user()->hasAnyPermission('reports.export') && auth()->user()->hasAnyPermission('students.view|students.manage'))
        <a href="{{ route('admin.reports.students') }}" class="px-4 py-2 rounded-xl bg-stone-950 text-amber-300 text-xs font-semibold">Export Students CSV</a>
    @endif
</div>

<div class="bg-white rounded-xl border border-stone-200 overflow-hidden mb-6">
    <div class="px-4 py-3 bg-stone-50 border-b border-stone-200 font-semibold text-sm">Course-Wise Revenue & Completion</div>
    <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase text-stone-500 border-b border-stone-200">
            <tr>
                <th class="px-4 py-2.5">Course</th>
                <th class="px-4 py-2.5">Enrollments</th>
                <th class="px-4 py-2.5">Completed</th>
                <th class="px-4 py-2.5 text-right">Paid Revenue</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @foreach($courseRevenue as $row)
                <tr>
                    <td class="px-4 py-2.5 font-medium">{{ $row['course']->title }}</td>
                    <td class="px-4 py-2.5">{{ $row['enrollments'] }}</td>
                    <td class="px-4 py-2.5">{{ $row['completed'] }}</td>
                    <td class="px-4 py-2.5 text-right font-semibold">{{ $currency }}{{ number_format($row['revenue']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="bg-white rounded-xl border border-stone-200 overflow-hidden">
    <div class="px-4 py-3 bg-stone-50 border-b border-stone-200 font-semibold text-sm">Batch Attendance Summary</div>
    <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase text-stone-500 border-b border-stone-200">
            <tr>
                <th class="px-4 py-2.5">Batch</th>
                <th class="px-4 py-2.5">Course</th>
                <th class="px-4 py-2.5">Enrolled</th>
                <th class="px-4 py-2.5">Attendance Records</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @foreach($batches as $batch)
                <tr>
                    <td class="px-4 py-2.5 font-medium">{{ $batch->name }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $batch->course->title }}</td>
                    <td class="px-4 py-2.5">{{ $batch->students->count() }} / {{ $batch->seat_limit }}</td>
                    <td class="px-4 py-2.5">{{ $batch->attendances->count() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
