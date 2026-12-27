@extends('layouts.admin')
@section('title', 'Staff Directory')
@section('heading', 'Staff Profiles & Permission History')

@section('content')
<div class="space-y-6 text-xs">
    @if(auth()->user()->hasAnyPermission('security.roles.manage|roles.manage'))
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Add Staff Member</h2>
            <form method="POST" action="{{ route('admin.staff.store') }}" class="grid md:grid-cols-6 gap-2.5">
                @csrf
                <input type="text" name="name" required placeholder="Full Name *" class="rounded-xl border px-3 py-2">
                <input type="email" name="email" required placeholder="Email *" class="rounded-xl border px-3 py-2">
                <input type="text" name="job_title" placeholder="Job Title" class="rounded-xl border px-3 py-2">
                <select name="role_id" required class="rounded-xl border px-3 py-2">
                    @foreach($roles as $role)
                        @if($role->slug !== 'super-admin' || auth()->user()->hasRole('super-admin'))
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endif
                    @endforeach
                </select>
                <input type="password" name="password" required placeholder="Temp Password *" class="rounded-xl border px-3 py-2">
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Create Staff</button>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-stone-200 text-[11px] uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Staff Member</th>
                    <th class="px-4 py-3">Job Title</th>
                    <th class="px-4 py-3">Assigned Role</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Last Login</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach($staffMembers as $member)
                    <tr>
                        <td class="px-4 py-3"><div class="font-semibold text-stone-900">{{ $member->name }}</div><div class="text-stone-500">{{ $member->email }}</div></td>
                        <td class="px-4 py-3">{{ $member->job_title ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $member->roles->pluck('name')->join(', ') }}</td>
                        <td class="px-4 py-3">{{ ucfirst($member->status) }}</td>
                        <td class="px-4 py-3 text-stone-500">{{ $member->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-2">
        <h2 class="font-semibold text-base text-stone-900">Recent Role &amp; Permission History</h2>
        <div class="divide-y divide-stone-100">
            @forelse($roleLogs as $log)
                <div class="py-2 flex justify-between">
                    <span><strong>{{ $log->action }}</strong> by {{ $log->user?->name ?? 'System' }}</span>
                    <span class="text-stone-500">{{ $log->created_at->format('d M Y H:i') }}</span>
                </div>
            @empty
                <div class="text-stone-500">No role changes logged yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
