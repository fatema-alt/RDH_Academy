@extends('layouts.admin')
@section('title', 'Certificates')
@section('heading', 'Certificate Management & Verification')

@section('content')
<div class="space-y-6 text-xs">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
        <h2 class="font-semibold text-base text-stone-900">Eligible Enrollments (100% Completed)</h2>
        <div class="divide-y divide-stone-100">
            @forelse($eligibleEnrollments as $enrollment)
                <div class="py-2.5 flex items-center justify-between gap-3">
                    <div>
                        <span class="font-semibold text-stone-900">{{ $enrollment->user?->name }}</span>
                        <span class="text-stone-500">— {{ $enrollment->course?->title }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.certificates.issue', $enrollment) }}">
                        @csrf
                        <button class="px-3 py-1.5 rounded-xl bg-amber-600 text-white font-semibold hover:bg-amber-700 cursor-pointer">Issue Certificate</button>
                    </form>
                </div>
            @empty
                <div class="text-stone-500 py-2">No pending 100%-completed enrollments awaiting certificate issuance.</div>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-4">
        <form method="GET" action="{{ route('admin.certificates.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="status" class="rounded-xl border px-3 py-2">
                <option value="all" @selected($status === 'all')>All Statuses</option>
                <option value="valid" @selected($status === 'valid')>Valid</option>
                <option value="revoked" @selected($status === 'revoked')>Revoked</option>
            </select>
            <input type="text" name="q" value="{{ $search }}" placeholder="Search code, student name or email..." class="rounded-xl border px-3 py-2 w-72">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-stone-200 text-[11px] uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Verification Code</th>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">Course</th>
                    <th class="px-4 py-3">Issued</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($certificates as $cert)
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-amber-700">
                            <a href="{{ route('certificates.verify', ['code' => $cert->certificate_code]) }}" target="_blank" class="hover:underline">{{ $cert->certificate_code }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $cert->user?->name }}<br><span class="text-stone-500">{{ $cert->user?->email }}</span></td>
                        <td class="px-4 py-3">{{ $cert->course?->title }}</td>
                        <td class="px-4 py-3 text-stone-500">{{ $cert->issued_at?->format('d M Y') }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $cert->status === 'valid' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ ucfirst($cert->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if($cert->status === 'valid')
                                <form method="POST" action="{{ route('admin.certificates.revoke', $cert) }}" class="inline-flex items-center gap-1.5" onsubmit="return confirm('Revoke certificate {{ $cert->certificate_code }}?');">
                                    @csrf
                                    <input type="text" name="revoked_reason" required placeholder="Revoke reason" class="rounded-lg border px-2 py-1 w-40">
                                    <button class="px-2.5 py-1 rounded-lg bg-rose-700 text-white font-semibold cursor-pointer">Revoke</button>
                                </form>
                            @else
                                <span class="text-stone-500">{{ $cert->revoked_reason }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">No certificates issued yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $certificates->links() }}
</div>
@endsection
