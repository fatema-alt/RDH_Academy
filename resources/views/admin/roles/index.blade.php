@extends('layouts.admin')

@section('title', 'Roles & Permissions')
@section('heading', 'Staff Roles & Access Control')

@section('content')
@php($canManageRoles = auth()->user()->hasAnyPermission('security.roles.manage|roles.manage'))

<div class="space-y-6 text-sm">
    @if($canManageRoles)
        {{-- Create Custom Role --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-base text-stone-900">Create Custom Role</h2>
                <span class="text-xs text-stone-500">Define new staff roles with granular module permissions</span>
            </div>

            <form method="POST" action="{{ route('admin.roles.store') }}" class="space-y-4 text-xs">
                @csrf
                <div class="grid md:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-stone-600 mb-1">Role Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Regional Coordinator" class="w-full rounded-xl border border-stone-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-stone-600 mb-1">Description</label>
                        <input type="text" name="description" placeholder="Short summary of responsibilities" class="w-full rounded-xl border border-stone-300 px-3 py-2">
                    </div>
                    <div class="flex items-end justify-between gap-3">
                        <label class="inline-flex items-center gap-2 py-2 font-medium cursor-pointer">
                            <input type="checkbox" name="is_staff" value="1" checked class="rounded border-stone-300 text-amber-600">
                            Staff Role (Admin Panel Access)
                        </label>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold hover:bg-amber-700 cursor-pointer">Create Role</button>
                    </div>
                </div>

                <details class="rounded-xl border border-stone-200 bg-stone-50 p-3">
                    <summary class="font-semibold text-stone-800 cursor-pointer">Select Permissions ({{ $permissionGroups->flatten()->count() }} available)</summary>
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-3">
                        @foreach($permissionGroups as $group => $perms)
                            <div class="space-y-1.5 bg-white rounded-xl border border-stone-200 p-3">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700">{{ $group }}</div>
                                @foreach($perms as $perm)
                                    <label class="flex items-center gap-2 text-xs text-stone-700 cursor-pointer">
                                        <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" class="rounded border-stone-300 text-amber-600">
                                        <span>{{ $perm->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </details>
            </form>
        </div>
    @endif

    <div class="grid lg:grid-cols-2 gap-6">
        {{-- Assign User Role --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Assign User Role</h2>
            <div class="divide-y divide-stone-100">
                @foreach($users as $user)
                    @php($isSelf = $user->id === auth()->id())
                    <form method="POST" action="{{ route('admin.roles.assign', $user) }}" class="py-2.5 flex items-center justify-between gap-2 text-xs">
                        @csrf
                        <div class="min-w-0">
                            <div class="font-semibold truncate">{{ $user->name }} @if($isSelf)<span class="text-[10px] text-amber-700">(You)</span>@endif</div>
                            <div class="text-stone-500 truncate">{{ $user->email }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <select name="role_id" class="rounded-lg border border-stone-300 px-2 py-1" @disabled(!$canManageRoles || $isSelf)>
                                @foreach($roles as $role)
                                    @if($role->slug !== 'super-admin' || auth()->user()->hasRole('super-admin') || $user->roles->contains('id', $role->id))
                                        <option value="{{ $role->id }}" @selected($user->roles->contains('id', $role->id))>{{ $role->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                            @if($canManageRoles && !$isSelf)
                                <button class="px-3 py-1 rounded-lg bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold cursor-pointer">Assign</button>
                            @endif
                        </div>
                    </form>
                @endforeach
            </div>
        </div>

        {{-- Role Permissions Matrix --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Role Permissions Matrix ({{ $roles->count() }} Roles)</h2>
            <div class="space-y-3 text-xs">
                @foreach($roles as $role)
                    <div class="p-3.5 rounded-xl bg-stone-50 border border-stone-200 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-semibold text-stone-900">{{ $role->name }}</span>
                                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-medium {{ $role->is_staff ? 'bg-amber-100 text-amber-800' : 'bg-stone-200 text-stone-700' }}">
                                    {{ $role->is_staff ? 'Staff' : 'Student' }}
                                </span>
                                @if($role->is_system)
                                    <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] bg-stone-200 text-stone-600">System</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                @if($canManageRoles && ($role->slug !== 'super-admin' || auth()->user()->hasRole('super-admin')))
                                    <button type="button" onclick="document.getElementById('edit-role-{{ $role->id }}').classList.toggle('hidden')"
                                            class="px-2.5 py-1 rounded-lg border border-amber-500/40 text-amber-700 font-medium hover:bg-amber-50 cursor-pointer">
                                        Edit
                                    </button>
                                @endif
                                @if($canManageRoles && !$role->is_system)
                                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Delete custom role {{ $role->name }}?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Delete" aria-label="Delete" class="inline-flex items-center justify-center p-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6h12zM10 11v6M14 11v6"/></svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        <div class="text-stone-600">
                            @if($role->slug === 'super-admin')
                                All Permissions (Full Super Admin Access)
                            @else
                                {{ $role->permissions->pluck('name')->join(', ') ?: 'No admin permissions (Student Portal Only)' }}
                            @endif
                        </div>

                        @if($canManageRoles && ($role->slug !== 'super-admin' || auth()->user()->hasRole('super-admin')))
                            <form id="edit-role-{{ $role->id }}" method="POST" action="{{ route('admin.roles.update', $role) }}" class="hidden pt-3 border-t border-stone-200 space-y-3">
                                @csrf @method('PUT')
                                <div class="grid sm:grid-cols-2 gap-2">
                                    <input type="text" name="name" value="{{ $role->name }}" required class="rounded-lg border border-stone-300 px-2.5 py-1.5">
                                    <input type="text" name="description" value="{{ $role->description }}" placeholder="Description" class="rounded-lg border border-stone-300 px-2.5 py-1.5">
                                </div>
                                @if($role->slug !== 'super-admin')
                                    <div class="grid sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto p-2 bg-white rounded-lg border border-stone-200">
                                        @foreach($permissionGroups as $group => $perms)
                                            <div class="space-y-1">
                                                <div class="text-[10px] font-bold uppercase text-amber-700">{{ $group }}</div>
                                                @foreach($perms as $perm)
                                                    <label class="flex items-center gap-1.5 text-[11px] cursor-pointer">
                                                        <input type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                                               @checked($role->permissions->contains('id', $perm->id))
                                                               class="rounded border-stone-300 text-amber-600">
                                                        <span>{{ $perm->name }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="flex justify-end">
                                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-amber-600 text-white font-semibold hover:bg-amber-700 cursor-pointer">Save Role</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
