@extends('layouts.admin')
@section('title', 'Communications')
@section('heading', 'Centralized Communication & Templates')

@section('content')
<div class="space-y-6 text-xs">
    <div class="grid lg:grid-cols-2 gap-6">
        {{-- Send / Schedule Message --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Send or Schedule Message</h2>
            <form method="POST" action="{{ route('admin.communications.send') }}" class="space-y-2.5">
                @csrf
                <div class="grid sm:grid-cols-2 gap-2">
                    <select name="user_id" class="rounded-xl border px-3 py-2">
                        <option value="">Select User (Optional)</option>
                        @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>@endforeach
                    </select>
                    <input type="text" name="recipient" placeholder="Or direct email / phone" class="rounded-xl border px-3 py-2">
                </div>
                <div class="grid sm:grid-cols-3 gap-2">
                    <select name="channel" class="rounded-xl border px-3 py-2">
                        <option value="email">Email</option>
                        <option value="sms">SMS</option>
                        <option value="whatsapp">WhatsApp</option>
                    </select>
                    <select name="event_key" class="rounded-xl border px-3 py-2">
                        @foreach(\App\Models\CommunicationTemplate::EVENTS as $k => $label)
                            <option value="{{ $k }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="datetime-local" name="scheduled_at" class="rounded-xl border px-3 py-2" title="Optional Schedule">
                </div>
                <input type="text" name="subject" placeholder="Subject (for Email)" class="w-full rounded-xl border px-3 py-2">
                <textarea name="body" rows="3" required placeholder="Message body (supports @{{name}})" class="w-full rounded-xl border px-3 py-2"></textarea>
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Dispatch Message</button>
            </form>
        </div>

        {{-- Templates --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Notification &amp; Message Templates</h2>
            <form method="POST" action="{{ route('admin.communications.templates.store') }}" class="grid sm:grid-cols-3 gap-2">
                @csrf
                <input type="text" name="name" required placeholder="Template Name *" class="rounded-xl border px-3 py-2">
                <select name="event_key" class="rounded-xl border px-3 py-2">
                    @foreach(\App\Models\CommunicationTemplate::EVENTS as $k => $label)
                        <option value="{{ $k }}">{{ $label }}</option>
                    @endforeach
                </select>
                <select name="channel" class="rounded-xl border px-3 py-2">
                    <option value="email">Email</option>
                    <option value="sms">SMS</option>
                    <option value="whatsapp">WhatsApp</option>
                </select>
                <textarea name="body" rows="2" required placeholder="Body with @{{name}} variables" class="rounded-xl border px-3 py-2 sm:col-span-2"></textarea>
                <button class="px-4 py-2 rounded-xl bg-stone-950 text-amber-300 font-semibold cursor-pointer">Save Template</button>
            </form>
            <div class="divide-y divide-stone-100">
                @forelse($templates as $tpl)
                    <div class="py-2 flex justify-between">
                        <span><strong>{{ $tpl->name }}</strong> ({{ strtoupper($tpl->channel) }})</span>
                        <span class="text-stone-500">{{ $tpl->event_key }}</span>
                    </div>
                @empty
                    <div class="text-stone-500 py-2">No custom templates yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Communication History --}}
    <div class="bg-white rounded-2xl border border-stone-200 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-stone-200 text-[11px] uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3">Recipient</th>
                    <th class="px-4 py-3">Channel &amp; Event</th>
                    <th class="px-4 py-3">Delivery Status</th>
                    <th class="px-4 py-3">Provider / Consent Note</th>
                    <th class="px-4 py-3">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $log->recipient }}</td>
                        <td class="px-4 py-3 uppercase">{{ $log->channel }} · <span class="normal-case text-stone-500">{{ $log->event_key }}</span></td>
                        <td class="px-4 py-3 font-semibold">{{ $log->status }}</td>
                        <td class="px-4 py-3 text-stone-500">{{ $log->provider_note ?: '—' }}</td>
                        <td class="px-4 py-3 text-stone-500">{{ $log->created_at->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-stone-500">No communication history yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection
