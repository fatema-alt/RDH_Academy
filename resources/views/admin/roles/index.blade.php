@extends('layouts.admin')

@section('title', 'Roles & Permissions')
@section('heading', 'Staff Roles & Access Control')

@section('content')
<div class="grid lg:grid-cols-2 gap-6 text-sm">
    <div class="bg-white rounded-xl border border-stone-200 p-5 space-y-3">
        <h2 class="font-semibold text-base">Assign User Role</h2>
        <div class="divide-y divide-stone-100">
            @foreach($users as $user)
                <form method="POST" action="{{ route('admin.roles.assign', $user) }}" class="py-2.5 flex items-center justify-between gap-2 text-xs">
                    @csrf
                    <div>
                        <div class="font-semibold">{{ $user->name }}</div>
                        <div class="text-stone-500">{{ $user->email }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <select name="role_id" class="rounded border border-stone-300 px-2 py-1">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" @selected($user->roles->contains('id', $role->id))>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <button class="px-3 py-1 rounded bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold">Assign</button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl border border-stone-200 p-5 space-y-3">
        <h2 class="font-semibold text-base">Role Permissions Matrix</h2>
        <div class="space-y-3 text-xs">
            @foreach($roles as $role)
                <div class="p-3 rounded-lg bg-stone-50 border border-stone-200">
                    <div class="font-semibold text-stone-900">{{ $role->name }}</div>
                    <div class="text-stone-600 mt-1">{{ $role->permissions->pluck('name')->join(', ') ?: 'Student Portal Access Only' }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
