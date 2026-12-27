@extends('layouts.admin')
@section('title', $lead->name . ' — Lead Pipeline')
@section('heading', 'Lead Pipeline: ' . $lead->name)

@section('content')
<div class="space-y-6 text-xs">
    <div class="flex items-center justify-between">
        <div class="text-stone-600">
            Source: <strong>{{ ucfirst(str_replace('_', ' ', $lead->source)) }}</strong> ·
            Stage: <strong class="text-amber-700">{{ \App\Models\CrmLead::STAGES[$lead->status] ?? ucfirst($lead->status) }}</strong>
        </div>
        <a href="{{ route('admin.crm.index') }}" class="text-amber-700 font-semibold hover:underline">&larr; Back to CRM</a>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Stage & Assignment --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
            <h2 class="font-semibold text-base text-stone-900">Lead Details &amp; Stage</h2>
            <div class="space-y-1 text-stone-600">
                <div><strong>Email:</strong> {{ $lead->email ?: '—' }}</div>
                <div><strong>Phone:</strong> {{ $lead->phone ?: '—' }}</div>
                <div><strong>Course:</strong> {{ $lead->course?->title ?? 'General' }}</div>
            </div>

            @if($lead->status !== 'converted')
                <form method="POST" action="{{ route('admin.crm.stage', $lead) }}" class="space-y-2.5 pt-2 border-t border-stone-100">
                    @csrf @method('PATCH')
                    <select name="status" class="w-full rounded-xl border px-3 py-2">
                        @foreach(['new', 'contacted', 'interested', 'follow_up', 'admission_pending', 'lost'] as $st)
                            <option value="{{ $st }}" @selected($lead->status === $st)>{{ \App\Models\CrmLead::STAGES[$st] }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="lost_reason" value="{{ $lead->lost_reason }}" placeholder="Lost reason (if Lost)" class="w-full rounded-xl border px-3 py-2">
                    <textarea name="notes" rows="2" class="w-full rounded-xl border px-3 py-2" placeholder="Notes">{{ $lead->notes }}</textarea>
                    <button class="w-full px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Update Stage</button>
                </form>
            @endif

            @if(auth()->user()->hasAnyPermission('crm.leads.assign|orders.manage'))
                <form method="POST" action="{{ route('admin.crm.assign', $lead) }}" class="space-y-2 pt-2 border-t border-stone-100">
                    @csrf
                    <label class="block font-semibold text-stone-600">Assign Admission Officer</label>
                    <div class="flex gap-2">
                        <select name="assigned_to" class="flex-1 rounded-xl border px-3 py-2">
                            <option value="">Unassigned</option>
                            @foreach($officers as $off)
                                <option value="{{ $off->id }}" @selected($lead->assigned_to === $off->id)>{{ $off->name }}</option>
                            @endforeach
                        </select>
                        <button class="px-3 py-2 rounded-xl bg-stone-950 text-amber-300 font-semibold cursor-pointer">Assign</button>
                    </div>
                </form>
            @endif
        </div>

        {{-- Follow-Up System --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
            <h2 class="font-semibold text-base text-stone-900">Follow-Ups</h2>
            <form method="POST" action="{{ route('admin.crm.follow-ups.store', $lead) }}" class="space-y-2.5">
                @csrf
                <input type="datetime-local" name="scheduled_at" required class="w-full rounded-xl border px-3 py-2">
                <input type="text" name="outcome" placeholder="Planned action / outcome" class="w-full rounded-xl border px-3 py-2">
                <textarea name="notes" rows="2" placeholder="Follow-up notes..." class="w-full rounded-xl border px-3 py-2"></textarea>
                <button class="w-full px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Schedule Follow-Up</button>
            </form>

            <div class="divide-y divide-stone-100">
                @forelse($lead->followUps as $fu)
                    <div class="py-2.5 space-y-1">
                        <div class="flex justify-between">
                            <span class="font-semibold">{{ $fu->scheduled_at->format('d M Y H:i') }}</span>
                            <span class="{{ $fu->completed_at ? 'text-emerald-700' : ($fu->scheduled_at->isPast() ? 'text-rose-700 font-semibold' : 'text-amber-700') }}">
                                {{ $fu->completed_at ? 'Completed' : ($fu->scheduled_at->isPast() ? 'Overdue' : 'Scheduled') }}
                            </span>
                        </div>
                        <div class="text-stone-500">{{ $fu->notes }}</div>
                        @if(!$fu->completed_at)
                            <form method="POST" action="{{ route('admin.crm.follow-ups.complete', $fu) }}" class="flex gap-1.5 pt-1">
                                @csrf
                                <input type="text" name="outcome" required placeholder="Outcome" class="flex-1 rounded-lg border px-2 py-1">
                                <button class="px-2.5 py-1 rounded-lg bg-emerald-700 text-white font-semibold cursor-pointer">Complete</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="text-stone-500 py-2">No follow-ups logged yet.</div>
                @endforelse
            </div>
        </div>

        {{-- Lead Conversion to Admission --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
            <h2 class="font-semibold text-base text-stone-900">Convert Lead to Admission</h2>
            @if($lead->status === 'converted' && $lead->admission)
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 space-y-1">
                    <div class="font-semibold">Converted!</div>
                    <div>Application: <strong>{{ $lead->admission->application_number }}</strong></div>
                    <div>Course: {{ $lead->admission->course?->title }}</div>
                    @if($lead->convertedUser)
                        <a href="{{ route('admin.students.show', $lead->convertedUser) }}" class="inline-block mt-2 text-amber-800 font-semibold underline">View Student Profile &rarr;</a>
                    @endif
                </div>
            @else
                <form method="POST" action="{{ route('admin.crm.convert', $lead) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-stone-500 mb-1">Course *</label>
                        <select name="course_id" required class="w-full rounded-xl border px-3 py-2">
                            @foreach($courses as $c)
                                <option value="{{ $c->id }}" @selected($lead->course_id === $c->id)>{{ $c->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-stone-500 mb-1">Batch (Optional)</label>
                        <select name="batch_id" class="w-full rounded-xl border px-3 py-2">
                            <option value="">No Batch</option>
                            @foreach($batches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-stone-500 mb-1">Payment Status *</label>
                        <select name="payment_status" class="w-full rounded-xl border px-3 py-2">
                            <option value="unpaid">Unpaid (Pending Confirmation)</option>
                            <option value="partial">Partial</option>
                            <option value="paid">Paid (Auto-Confirm)</option>
                            <option value="waived">Waived / Scholarship (Auto-Confirm)</option>
                        </select>
                    </div>
                    <textarea name="notes" rows="2" placeholder="Admission notes..." class="w-full rounded-xl border px-3 py-2"></textarea>
                    <button class="w-full px-4 py-2 rounded-xl bg-emerald-700 text-white font-semibold hover:bg-emerald-600 cursor-pointer">
                        Convert &amp; Create Admission
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
