@extends('layouts.admin')
@section('title', 'Admissions')
@section('heading', 'Admission Applications & Confirmations')

@section('content')
<div class="space-y-6 text-xs">
    <div class="bg-white rounded-2xl border border-stone-200 p-4 flex items-center justify-between">
        <form method="GET" action="{{ route('admin.crm.admissions') }}" class="flex items-center gap-2">
            <select name="status" class="rounded-xl border px-3 py-2">
                <option value="all" @selected($status === 'all')>All Applications</option>
                <option value="pending" @selected($status === 'pending')>Pending</option>
                <option value="confirmed" @selected($status === 'confirmed')>Confirmed</option>
                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
            </select>
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Filter</button>
        </form>
        <a href="{{ route('admin.crm.index') }}" class="text-amber-700 font-semibold hover:underline">&larr; Back to CRM Pipeline</a>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-stone-200 text-[11px] uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Application #</th>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">Course &amp; Batch</th>
                    <th class="px-4 py-3">Payment</th>
                    <th class="px-4 py-3">Admission</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($admissions as $adm)
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-amber-700">{{ $adm->application_number }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.students.show', $adm->user) }}" class="font-semibold text-stone-900 hover:underline">{{ $adm->user?->name }}</a>
                            <div class="text-stone-500">{{ $adm->user?->email }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $adm->course?->title }} @if($adm->batch)<br><span class="text-stone-500">{{ $adm->batch->name }}</span>@endif</td>
                        <td class="px-4 py-3">{{ ucfirst($adm->payment_status) }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $adm->admission_status === 'confirmed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ ucfirst($adm->admission_status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if($adm->admission_status === 'pending' && auth()->user()->hasAnyPermission('crm.leads.assign|orders.manage'))
                                <form method="POST" action="{{ route('admin.crm.admissions.confirm', $adm) }}">
                                    @csrf
                                    <button class="px-3 py-1 rounded-lg bg-emerald-700 text-white font-semibold cursor-pointer">Confirm Admission</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">No admissions found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $admissions->links() }}
</div>
@endsection
