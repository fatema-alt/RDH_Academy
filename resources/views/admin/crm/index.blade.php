@extends('layouts.admin')
@section('title', 'CRM & Leads')
@section('heading', 'CRM Dashboard & Lead Pipeline')

@section('content')
<div class="space-y-6 text-xs">
    {{-- KPI Summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3">
        <div class="bg-white rounded-2xl border border-stone-200 p-3.5">
            <div class="text-[10px] uppercase font-semibold text-stone-500">Total Leads</div>
            <div class="text-xl font-bold text-stone-900 mt-0.5">{{ $stats['total'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-3.5">
            <div class="text-[10px] uppercase font-semibold text-stone-500">New</div>
            <div class="text-xl font-bold text-amber-700 mt-0.5">{{ $stats['new'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-3.5">
            <div class="text-[10px] uppercase font-semibold text-stone-500">Contacted</div>
            <div class="text-xl font-bold text-stone-900 mt-0.5">{{ $stats['contacted'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-3.5">
            <div class="text-[10px] uppercase font-semibold text-stone-500">Interested</div>
            <div class="text-xl font-bold text-stone-900 mt-0.5">{{ $stats['interested'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-3.5">
            <div class="text-[10px] uppercase font-semibold text-stone-500">Follow-ups</div>
            <div class="text-xl font-bold text-stone-900 mt-0.5">{{ $stats['pending_follow_ups'] }}</div>
            @if($stats['overdue_follow_ups'] > 0)
                <div class="text-[10px] text-rose-700 font-semibold">{{ $stats['overdue_follow_ups'] }} overdue</div>
            @endif
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-3.5">
            <div class="text-[10px] uppercase font-semibold text-stone-500">Converted</div>
            <div class="text-xl font-bold text-emerald-700 mt-0.5">{{ $stats['converted'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-3.5">
            <div class="text-[10px] uppercase font-semibold text-stone-500">Lost</div>
            <div class="text-xl font-bold text-rose-700 mt-0.5">{{ $stats['lost'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-3.5">
            <div class="text-[10px] uppercase font-semibold text-stone-500">Conversion %</div>
            <div class="text-xl font-bold text-amber-700 mt-0.5">{{ $stats['conversion_rate'] }}%</div>
        </div>
    </div>

    {{-- Analytics Row --}}
    <div class="grid md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-stone-200 p-4 space-y-2">
            <div class="font-semibold text-sm text-stone-900">Lead Source Performance</div>
            @forelse($sourceStats as $s)
                <div class="flex justify-between py-1 border-b border-stone-100">
                    <span>{{ ucfirst(str_replace('_', ' ', $s->source)) }}</span>
                    <span><strong>{{ $s->total }}</strong> ({{ $s->converted }} conv.)</span>
                </div>
            @empty
                <div class="text-stone-500">No lead source data yet.</div>
            @endforelse
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 space-y-2">
            <div class="font-semibold text-sm text-stone-900">Top Course Interest</div>
            @forelse($courseInterest as $ci)
                <div class="flex justify-between py-1 border-b border-stone-100">
                    <span class="truncate pr-2">{{ $ci->course?->title ?? 'Course' }}</span>
                    <strong>{{ $ci->total }}</strong>
                </div>
            @empty
                <div class="text-stone-500">No course interest recorded yet.</div>
            @endforelse
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 space-y-2">
            <div class="font-semibold text-sm text-stone-900">Officer Performance</div>
            @forelse($officerStats as $os)
                <div class="flex justify-between py-1 border-b border-stone-100">
                    <span>{{ $os->assignedOfficer?->name ?? 'Officer' }}</span>
                    <span><strong>{{ $os->total }}</strong> ({{ $os->converted }} conv.)</span>
                </div>
            @empty
                <div class="text-stone-500">No officer assignments yet.</div>
            @endforelse
        </div>
    </div>

    {{-- Create Lead --}}
    @if(auth()->user()->hasAnyPermission('crm.leads.create|crm.leads.update|orders.manage'))
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold text-base text-stone-900">Create Lead Manually</h2>
                <form method="POST" action="{{ route('admin.crm.sync') }}">
                    @csrf
                    <button class="px-3 py-1.5 rounded-xl border border-amber-500/40 text-amber-700 font-semibold hover:bg-amber-50 cursor-pointer">
                        Sync Website Enquiries &amp; Carts
                    </button>
                </form>
            </div>
            <form method="POST" action="{{ route('admin.crm.store') }}" class="grid md:grid-cols-4 gap-2.5">
                @csrf
                <input type="text" name="name" required placeholder="Lead Name *" class="rounded-xl border px-3 py-2">
                <input type="email" name="email" placeholder="Email" class="rounded-xl border px-3 py-2">
                <input type="text" name="phone" placeholder="Phone" class="rounded-xl border px-3 py-2">
                <select name="course_id" class="rounded-xl border px-3 py-2">
                    <option value="">Interested Course</option>
                    @foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach
                </select>
                <select name="source" class="rounded-xl border px-3 py-2">
                    <option value="manual">Manual</option>
                    <option value="website_enquiry">Website Enquiry</option>
                    <option value="free_session">Free Session</option>
                    <option value="abandoned_cart">Abandoned Cart</option>
                    <option value="referral">Referral</option>
                    <option value="social_ad">Social Ad</option>
                </select>
                <select name="assigned_to" class="rounded-xl border px-3 py-2">
                    <option value="">Assign Officer (Optional)</option>
                    @foreach($officers as $off)<option value="{{ $off->id }}">{{ $off->name }}</option>@endforeach
                </select>
                <input type="text" name="notes" placeholder="Initial notes..." class="rounded-xl border px-3 py-2">
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold hover:bg-amber-700 cursor-pointer">Add Lead</button>
            </form>
        </div>
    @endif

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-4 flex flex-wrap items-center justify-between gap-2">
        <form method="GET" action="{{ route('admin.crm.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="status" class="rounded-xl border px-3 py-2">
                <option value="all" @selected($status === 'all')>All Stages</option>
                @foreach(\App\Models\CrmLead::STAGES as $k => $label)
                    <option value="{{ $k }}" @selected($status === $k)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="source" class="rounded-xl border px-3 py-2">
                <option value="all" @selected($source === 'all')>All Sources</option>
                @foreach(['manual', 'website_enquiry', 'free_session', 'abandoned_cart', 'referral', 'social_ad'] as $src)
                    <option value="{{ $src }}" @selected($source === $src)>{{ ucfirst(str_replace('_', ' ', $src)) }}</option>
                @endforeach
            </select>
            <input type="text" name="q" value="{{ $search }}" placeholder="Search name, email, phone..." class="rounded-xl border px-3 py-2 w-60">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Filter</button>
        </form>
        <a href="{{ route('admin.crm.admissions') }}" class="px-4 py-2 rounded-xl bg-stone-950 text-amber-300 font-semibold">View Admissions &rarr;</a>
    </div>

    {{-- Leads Table --}}
    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-stone-200 text-[11px] uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Lead</th>
                    <th class="px-4 py-3">Course &amp; Source</th>
                    <th class="px-4 py-3">Officer</th>
                    <th class="px-4 py-3">Stage</th>
                    <th class="px-4 py-3">Follow-Up</th>
                    <th class="px-4 py-3 text-right">Manage</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($leads as $lead)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-stone-900">{{ $lead->name }}</div>
                            <div class="text-stone-500">{{ $lead->phone ?: $lead->email }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $lead->course?->title ?? 'General' }}</div>
                            <div class="text-stone-500">{{ ucfirst(str_replace('_', ' ', $lead->source)) }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $lead->assignedOfficer?->name ?? 'Unassigned' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">
                                {{ \App\Models\CrmLead::STAGES[$lead->status] ?? ucfirst($lead->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if($lead->next_follow_up_at)
                                <span class="{{ $lead->isOverdueFollowUp() ? 'text-rose-700 font-semibold' : 'text-stone-600' }}">
                                    {{ $lead->next_follow_up_at->format('d M H:i') }}
                                    @if($lead->isOverdueFollowUp()) (Overdue) @endif
                                </span>
                            @else
                                <span class="text-stone-400">None</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.crm.show', $lead) }}" class="px-3 py-1 rounded-lg bg-stone-950 text-amber-300 font-semibold">Open Pipeline &rarr;</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">No leads found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $leads->links() }}
</div>
@endsection
