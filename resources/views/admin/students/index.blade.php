@extends('layouts.admin')

@section('title', 'Students & Access')
@section('heading', 'Student Management & Enrollment Access')

@section('content')
<div class="space-y-4">
    @foreach($students as $student)
        <div class="bg-white rounded-xl border border-stone-200 p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="font-semibold">{{ $student->name }} <span class="text-xs text-stone-400">({{ $student->email }})</span></div>
                    <div class="text-xs text-stone-500">Phone: {{ $student->phone }} • Status: <strong>{{ ucfirst($student->status) }}</strong></div>
                </div>
                <form method="POST" action="{{ route('admin.students.toggle', $student) }}">
                    @csrf
                    <button class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $student->status === 'active' ? 'bg-rose-50 text-amber-700' : 'bg-emerald-50 text-emerald-800' }}">
                        {{ $student->status === 'active' ? 'Suspend Account' : 'Restore Account' }}
                    </button>
                </form>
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
                                <button class="px-2.5 py-1 rounded bg-stone-900 text-white font-semibold">Update</button>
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
