@extends('layouts.admin')
@section('title', $user->name . ' — Student Profile')
@section('heading', 'Student 360° Profile: ' . $user->name)

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="space-y-6 text-xs">
    <div class="flex items-center justify-between">
        <div class="text-stone-600">Account Status: <strong class="text-stone-900">{{ ucfirst($user->status) }}</strong> · Joined {{ $user->created_at->format('d M Y') }}</div>
        <a href="{{ route('admin.students.index') }}" class="text-amber-700 font-semibold hover:underline">&larr; Back to Students</a>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Personal Info & Admin Notes --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
            <h2 class="font-semibold text-base text-stone-900">Personal &amp; Contact Details</h2>
            <form method="POST" action="{{ route('admin.students.notes.update', $user) }}" class="space-y-2.5">
                @csrf @method('PUT')
                <div>
                    <label class="block text-stone-500 mb-1">Full Name</label>
                    <input type="text" name="name" value="{{ $user->name }}" required class="w-full rounded-xl border px-3 py-2">
                </div>
                <div>
                    <label class="block text-stone-500 mb-1">Email</label>
                    <input type="text" value="{{ $user->email }}" disabled class="w-full rounded-xl border px-3 py-2 opacity-70">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-stone-500 mb-1">Phone</label>
                        <input type="text" name="phone" value="{{ $user->phone }}" class="w-full rounded-xl border px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-stone-500 mb-1">WhatsApp</label>
                        <input type="text" name="whatsapp" value="{{ $user->whatsapp }}" class="w-full rounded-xl border px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block text-stone-500 mb-1">Administrative Notes</label>
                    <textarea name="admin_notes" rows="3" class="w-full rounded-xl border px-3 py-2">{{ $user->admin_notes }}</textarea>
                </div>
                <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Save Profile &amp; Notes</button>
            </form>
        </div>

        {{-- Enrollments & Progress --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-base text-stone-900">Enrolled Courses &amp; Progress ({{ $user->enrollments->count() }})</h2>
            </div>

            @if(auth()->user()->hasAnyPermission('students.update|students.manage'))
                <form method="POST" action="{{ route('admin.students.enroll', $user) }}" class="grid sm:grid-cols-3 gap-2 bg-stone-50 p-3 rounded-xl">
                    @csrf
                    <select name="course_id" required class="rounded-lg border px-2.5 py-1.5">
                        <option value="">Grant Course Access...</option>
                        @foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach
                    </select>
                    <select name="batch_id" class="rounded-lg border px-2.5 py-1.5">
                        <option value="">No Batch</option>
                        @foreach($batches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                    </select>
                    <button class="px-3 py-1.5 rounded-lg bg-stone-950 text-amber-300 font-semibold cursor-pointer">Grant Enrollment</button>
                </form>
            @endif

            <div class="divide-y divide-stone-100">
                @forelse($user->enrollments as $enr)
                    <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold text-stone-900">{{ $enr->course?->title }}</div>
                            <div class="text-stone-500">Status: {{ ucfirst($enr->status) }} · Progress: {{ $enr->completionPercentage() }}% @if($enr->batch)· Batch: {{ $enr->batch->name }}@endif</div>
                        </div>
                        <span class="text-stone-500">{{ $enr->enrolled_at?->format('d M Y') }}</span>
                    </div>
                @empty
                    <div class="text-stone-500 py-3">No enrollments yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Payment Summary (Permission Controlled) --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-2">
            <h2 class="font-semibold text-base text-stone-900">Payment Summary</h2>
            @if($canViewPayments)
                @forelse($orders as $order)
                    <div class="py-1.5 border-b border-stone-100 flex justify-between">
                        <span class="font-mono">{{ $order->order_number }}</span>
                        <span>{{ $currency }}{{ number_format($order->total_amount) }} ({{ ucfirst($order->status) }})</span>
                    </div>
                @empty
                    <div class="text-stone-500">No orders recorded.</div>
                @endforelse
            @else
                <div class="text-stone-500 italic">Restricted — requires payment view permission.</div>
            @endif
        </div>

        {{-- Academic Records: Attendance, Exams, Assignments, Practicals, Certificates --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-2">
            <h2 class="font-semibold text-base text-stone-900">Academic &amp; Assessment Summary</h2>
            <div>Attendance Records: <strong>{{ $user->attendances->count() }}</strong></div>
            <div>Assignments Submitted: <strong>{{ $user->assignmentSubmissions->count() }}</strong></div>
            <div>Exam Attempts: <strong>{{ $user->examAttempts->count() }}</strong></div>
            <div>Practical Assessments: <strong>{{ $user->practicalAssessments->count() }}</strong></div>
            <div>Certificates Issued: <strong>{{ $user->certificates->count() }}</strong></div>
            <div>Training Kits Issued: <strong>{{ $user->kitDistributions->count() }}</strong></div>
        </div>

        {{-- Registered Devices & Support History --}}
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-2">
            <h2 class="font-semibold text-base text-stone-900">Devices &amp; Support</h2>
            <div>Active Registered Devices: <strong>{{ $user->registeredDevices->where('is_active', true)->count() }}</strong></div>
            <div>Support Tickets: <strong>{{ $user->supportTickets->count() }}</strong></div>
            @foreach($user->supportTickets->take(3) as $t)
                <div class="text-stone-600">• {{ $t->subject }} ({{ ucfirst($t->status) }})</div>
            @endforeach
        </div>
    </div>
</div>
@endsection
