@extends('layouts.admin')

@section('title', 'Students & Access')
@section('heading', 'Student Management & Enrollment Access')

@section('content')
<form method="GET" action="{{ route('admin.students.index') }}" class="mb-4 flex flex-wrap gap-2">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search student by name, email, or phone..."
           class="flex-1 min-w-[220px] rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm">
    <button class="px-4 py-2 rounded-xl bg-stone-950 text-amber-400 text-xs font-semibold hover:bg-stone-900 cursor-pointer">Search</button>
    @if(request('q'))
        <a href="{{ route('admin.students.index') }}" class="px-4 py-2 rounded-xl border border-stone-300 bg-white text-xs font-semibold text-stone-700 hover:bg-stone-50">Clear</a>
    @endif
</form>

<div class="space-y-4">
    @foreach($students as $student)
        <div class="bg-white rounded-xl border border-stone-200 p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="font-semibold">{{ $student->name }} <span class="text-xs text-stone-400">({{ $student->email }})</span></div>
                    <div class="text-xs text-stone-500">Phone: {{ $student->phone }} • Status: <strong>{{ ucfirst($student->status) }}</strong></div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.students.show', $student) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-stone-950 text-amber-300 hover:bg-stone-900">
                        360° Profile
                    </a>
                    <form method="POST" action="{{ route('admin.students.toggle', $student) }}">
                        @csrf
                        <button class="px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer {{ $student->status === 'active' ? 'bg-amber-50 text-amber-800 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                            {{ $student->status === 'active' ? 'Suspend Account' : 'Restore Account' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.students.destroy', $student) }}"
                          onsubmit="return rdhConfirmForm(event, 'Permanently delete {{ addslashes($student->name) }} and all their enrollments? This cannot be undone.');">
                        @csrf @method('DELETE')
                        <button class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600 text-white hover:bg-rose-700 cursor-pointer">
                            Delete Account
                        </button>
                    </form>
                </div>
            </div>

            @if($student->enrollments->isNotEmpty())
                <div class="border-t border-stone-100 pt-3 space-y-2 text-xs">
                    @foreach($student->enrollments as $enr)
                        <form method="POST" action="{{ route('admin.enrollments.update', $enr) }}" class="flex flex-wrap items-center justify-between gap-2 bg-stone-50 p-2.5 rounded-lg">
                            @csrf @method('PUT')
                            <span class="font-medium">{{ $enr->course->title }}</span>
                            <div class="flex items-center gap-2">
                                <select name="status" class="rounded border border-stone-300 px-2 py-1">
                                    @foreach(['active', 'completed', 'suspended', 'revoked', 'expired'] as $st)
                                        <option value="{{ $st }}" @selected($enr->status === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                                <input type="date" name="expires_at" value="{{ $enr->expires_at?->format('Y-m-d') }}" class="rounded border border-stone-300 px-2 py-1">
                                <button title="Update" aria-label="Update" class="inline-flex items-center justify-center p-1.5 rounded bg-stone-900 text-white hover:bg-stone-700 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </button>
                            </div>
                        </form>
                    @endforeach
                </div>
            @endif

            @if($student->registeredDevices->isNotEmpty())
                <div class="border-t border-stone-100 pt-3 space-y-2 text-xs">
                    <div class="font-semibold text-stone-700">Registered Devices ({{ $student->registeredDevices->count() }})</div>
                    @foreach($student->registeredDevices as $dev)
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-stone-50 p-2.5 rounded-lg">
                            <div>
                                <span class="font-medium">{{ $dev->device_name }}</span>
                                <span class="text-stone-400 ml-2">Last IP (audit): {{ $dev->last_ip }} • Active: {{ $dev->last_active_at?->diffForHumans() }}</span>
                            </div>
                            <form method="POST" action="{{ route('admin.devices.revoke', $dev) }}">
                                @csrf
                                <button class="px-2.5 py-1 rounded bg-rose-50 text-rose-700 font-semibold hover:bg-rose-100">Revoke Device</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</div>
<div class="mt-4">{{ $students->links() }}</div>
@endsection
