@extends('layouts.admin')

@section('title', 'Database Backups')
@section('heading', 'Database Backups')

@section('content')
<div class="space-y-6">
    <div class="grid sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-stone-200 p-4">
            <div class="text-xs text-stone-500">Database Engine</div>
            <div class="text-lg font-bold text-stone-900 mt-1 uppercase">{{ $driver }}</div>
        </div>
        <div class="bg-white rounded-xl border border-stone-200 p-4">
            <div class="text-xs text-stone-500">Active Database</div>
            <div class="text-sm font-semibold text-stone-900 mt-1.5 truncate">{{ $dbName }}</div>
        </div>
        <div class="bg-white rounded-xl border border-stone-200 p-4">
            <div class="text-xs text-stone-500">Saved Backups</div>
            <div class="text-lg font-bold text-stone-900 mt-1">{{ $files->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-stone-200 p-4">
            <div class="text-xs text-stone-500">Latest Backup</div>
            <div class="text-sm font-semibold text-stone-900 mt-1.5">
                {{ $files->isNotEmpty() ? \Carbon\Carbon::createFromTimestamp($files->first()['modified'])->diffForHumans() : 'None yet' }}
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-stone-200 p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-serif text-lg font-bold text-stone-900">Create Database Backup</h2>
            <p class="text-xs text-stone-500 mt-0.5">
                Backups are stored privately in <code class="bg-stone-100 px-1.5 py-0.5 rounded">storage/app/private/backups</code> and can be downloaded anytime.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($driver === 'sqlite')
                <form method="POST" action="{{ route('admin.backups.store') }}">
                    @csrf
                    <input type="hidden" name="format" value="sqlite">
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 text-xs font-semibold hover:bg-stone-900">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/></svg>
                        Backup SQLite (.sqlite)
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.backups.store') }}">
                    @csrf
                    <input type="hidden" name="format" value="mysql">
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                        Export for MySQL / phpMyAdmin (.sql)
                    </button>
                </form>
            @endif
            <form method="POST" action="{{ route('admin.backups.store') }}">
                @csrf
                <input type="hidden" name="format" value="sql">
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 text-stone-950 text-xs font-bold hover:bg-amber-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                    Export SQL Dump (.sql)
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-stone-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-stone-50 border-b border-stone-200 text-xs uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Backup File</th>
                    <th class="px-4 py-3">Format</th>
                    <th class="px-4 py-3">Size</th>
                    <th class="px-4 py-3">Created</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($files as $file)
                    <tr class="hover:bg-stone-50/70 transition">
                        <td class="px-4 py-3 font-mono text-xs text-stone-800">{{ $file['name'] }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-stone-100 text-stone-700">{{ $file['ext'] }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs text-stone-600">{{ number_format($file['size'] / 1024, 1) }} KB</td>
                        <td class="px-4 py-3 text-xs text-stone-500">{{ \Carbon\Carbon::createFromTimestamp($file['modified'])->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <form method="POST" action="{{ route('admin.backups.verify', $file['name']) }}">
                                    @csrf
                                    <button type="submit" title="Verify integrity" class="px-2 py-1 rounded-lg border border-emerald-200 text-emerald-700 text-[11px] font-semibold hover:bg-emerald-50 cursor-pointer">
                                        Verify
                                    </button>
                                </form>
                                <a href="{{ route('admin.backups.download', $file['name']) }}" title="Download backup" aria-label="Download backup"
                                   class="p-1.5 rounded-lg text-amber-700 hover:bg-amber-50 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                                </a>
                                <form method="POST" action="{{ route('admin.backups.destroy', $file['name']) }}" onsubmit="return rdhConfirmForm(event, 'Delete this backup file?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" title="Delete backup" aria-label="Delete backup"
                                            class="p-1.5 rounded-lg text-rose-700 hover:bg-rose-50 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-xs text-stone-500">No backups created yet. Click one of the backup buttons above to create your first backup.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
