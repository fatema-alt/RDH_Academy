@extends('layouts.portal')

@section('title', 'My Courses — RDH Academy')

@section('content')

<div class="bg-[#0c0a09] text-stone-100 min-h-[75vh] py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div>
            <h1 class="font-serif text-3xl font-bold text-white">My courses</h1>
            <p class="text-xs text-stone-400 mt-1">Manage your active, completed, pending, and expired courses.</p>
        </div>

        @include('student.partials.upgrade-alert')

        <section class="space-y-3">
            <h2 class="font-semibold text-xs uppercase tracking-wider text-amber-400">Active Courses ({{ $active->count() }})</h2>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse($active as $enr)
                    @php $pct = $enr->completionPercentage(); @endphp
                    <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-5 space-y-3 hover:border-amber-500/40 transition">
                        <span class="text-[11px] font-semibold text-amber-400 uppercase">{{ $enr->course->courseType?->name }}</span>
                        <h3 class="font-serif text-lg font-bold text-white">{{ $enr->course->title }}</h3>
                        <div class="flex items-center gap-2">
                            <div class="flex-1 h-1.5 bg-stone-800 rounded-full overflow-hidden">
                                <div class="h-full bg-amber-500 rounded-full" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="text-xs text-stone-400">{{ $pct }}%</span>
                        </div>
                        <div class="text-xs text-stone-400">Expires: {{ $enr->expires_at?->format('d M Y') ?? 'Lifetime' }}</div>
                        <a href="{{ route('learn.player', $enr->course->slug) }}" class="block text-center py-2.5 rounded-xl bg-amber-500 text-stone-950 text-xs font-bold hover:bg-amber-400">
                            Open Lesson Player &rarr;
                        </a>
                    </div>
                @empty
                    <p class="text-sm text-stone-400 col-span-full">No active courses.</p>
                @endforelse
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-semibold text-xs uppercase tracking-wider text-emerald-400">Completed Courses ({{ $completed->count() }})</h2>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse($completed as $enr)
                    <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-5 space-y-3">
                        <h3 class="font-serif text-lg font-bold text-white">{{ $enr->course->title }}</h3>
                        @if($enr->certificate)
                            <div class="text-xs text-emerald-400 font-semibold">Certificate ID: {{ $enr->certificate->certificate_code }}</div>
                            <a href="{{ route('certificates.verify', ['code' => $enr->certificate->certificate_code]) }}" class="block text-center py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-500">View / Verify Certificate</a>
                        @endif
                        <a href="{{ route('learn.player', $enr->course->slug) }}" class="block text-center py-2 rounded-xl border border-stone-700 text-stone-200 text-xs font-semibold hover:bg-stone-800">Review Lessons</a>
                    </div>
                @empty
                    <p class="text-sm text-stone-400 col-span-full">No completed courses yet.</p>
                @endforelse
            </div>
        </section>

        <section class="grid md:grid-cols-2 gap-6">
            <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-5">
                <h2 class="font-semibold text-xs uppercase tracking-wider text-amber-400 mb-3">Pending Verification ({{ $pendingOrders->count() }})</h2>
                @forelse($pendingOrders as $order)
                    <div class="py-2.5 border-b last:border-0 border-stone-800 text-sm">
                        <div class="font-semibold text-white">Order {{ $order->order_number }}</div>
                        <div class="text-xs text-stone-400">{{ $order->items->pluck('title')->join(', ') }} — Awaiting admin payment verification</div>
                    </div>
                @empty
                    <p class="text-xs text-stone-500">No pending course orders.</p>
                @endforelse
            </div>

            <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-5">
                <h2 class="font-semibold text-xs uppercase tracking-wider text-rose-400 mb-3">Expired / Revoked ({{ $expired->count() }})</h2>
                @forelse($expired as $enr)
                    <div class="py-2.5 border-b last:border-0 border-stone-800 text-sm">
                        <div class="font-semibold text-white">{{ $enr->course->title }}</div>
                        <div class="text-xs text-rose-400">Status: {{ ucfirst($enr->status) }} {{ $enr->revoked_reason ? "({$enr->revoked_reason})" : '' }}</div>
                    </div>
                @empty
                    <p class="text-xs text-stone-500">No expired or revoked courses.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
