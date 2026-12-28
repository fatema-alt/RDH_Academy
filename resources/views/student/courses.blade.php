@extends('layouts.portal')

@section('title', __('My Courses — RDH Academy'))

@section('content')
<div class="rdh-marble-bg min-h-[78vh] py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div>
            <span class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#A8844A] block mb-1">{{ __('Learning Library') }}</span>
            <h1 class="font-serif text-[clamp(28px,4vw,42px)] font-medium text-[#2B2118]">{{ __('My Courses') }}</h1>
            <p class="text-xs text-[#7B6B58] mt-1">{{ __('Manage your active, completed, pending, and expired courses.') }}</p>
        </div>

        @include('student.partials.upgrade-alert')

        <section class="space-y-4">
            <h2 class="font-medium text-xs uppercase tracking-[0.16em] text-[#A8844A]">{{ __('Active Courses') }} ({{ $active->count() }})</h2>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($active as $enr)
                    @php $pct = $enr->completionPercentage(); @endphp
                    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 space-y-3.5 hover:border-[#A8844A] transition flex flex-col">
                        <span class="text-[11px] font-medium tracking-[0.14em] text-[#A8844A] uppercase">{{ $enr->course->courseType?->name }}</span>
                        <h3 class="font-serif text-xl font-medium text-[#2B2118] flex-1">{{ $enr->course->title }}</h3>
                        <div class="flex items-center gap-2">
                            <div class="flex-1 h-1.5 bg-[#F0E5D1] rounded-full overflow-hidden">
                                <div class="h-full bg-[#A8844A] rounded-full" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="text-xs text-[#7B6B58]">{{ $pct }}%</span>
                        </div>
                        <div class="text-xs text-[#7B6B58]">{{ __('Expires') }}: {{ $enr->expires_at?->format('d M Y') ?? __('Lifetime') }}</div>
                        <a href="{{ route('learn.player', $enr->course->slug) }}" class="rdh-btn-gold w-full">
                            {{ __('Open Lesson Player') }} &rarr;
                        </a>
                        @if($enr->course->drive_link)
                            <a href="{{ route('learn.course.drive', $enr->course->slug) }}" target="_blank" rel="noopener noreferrer" class="rdh-btn-outline w-full text-center">
                                {{ $enr->course->drive_link_title ?: __('Product List / Drive') }} &nearr;
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-[#7B6B58] col-span-full">{{ __('No active courses.') }}</p>
                @endforelse
            </div>
        </section>

        <section class="space-y-4">
            <h2 class="font-medium text-xs uppercase tracking-[0.16em] text-emerald-800">{{ __('Completed Courses') }} ({{ $completed->count() }})</h2>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($completed as $enr)
                    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 space-y-3">
                        <h3 class="font-serif text-xl font-medium text-[#2B2118]">{{ $enr->course->title }}</h3>
                        @if($enr->certificate)
                            <div class="text-xs text-emerald-800 font-medium">{{ __('Certificate ID') }}: {{ $enr->certificate->certificate_code }}</div>
                            <a href="{{ route('certificates.verify', ['code' => $enr->certificate->certificate_code]) }}" class="rdh-btn-gold w-full">{{ __('View / Verify Certificate') }}</a>
                        @endif
                        <a href="{{ route('learn.player', $enr->course->slug) }}" class="rdh-btn-outline w-full">{{ __('Review Lessons') }}</a>
                        @if($enr->course->drive_link)
                            <a href="{{ route('learn.course.drive', $enr->course->slug) }}" target="_blank" rel="noopener noreferrer" class="rdh-btn-outline w-full text-center">
                                {{ $enr->course->drive_link_title ?: __('Product List / Drive') }} &nearr;
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-[#7B6B58] col-span-full">{{ __('No completed courses yet.') }}</p>
                @endforelse
            </div>
        </section>

        <section class="grid md:grid-cols-2 gap-6">
            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6">
                <h2 class="font-medium text-xs uppercase tracking-[0.16em] text-[#A8844A] mb-3">{{ __('Pending Verification') }} ({{ $pendingOrders->count() }})</h2>
                @forelse($pendingOrders as $order)
                    <div class="py-2.5 border-b last:border-0 border-[#E3D2B4] text-sm">
                        <div class="font-medium text-[#2B2118]">{{ __('Order') }} {{ $order->order_number }}</div>
                        <div class="text-xs text-[#7B6B58]">{{ $order->items->pluck('title')->join(', ') }} — {{ __('Awaiting admin payment verification') }}</div>
                    </div>
                @empty
                    <p class="text-xs text-[#7B6B58]">{{ __('No pending course orders.') }}</p>
                @endforelse
            </div>

            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6">
                <h2 class="font-medium text-xs uppercase tracking-[0.16em] text-rose-800 mb-3">{{ __('Expired / Revoked') }} ({{ $expired->count() }})</h2>
                @forelse($expired as $enr)
                    <div class="py-2.5 border-b last:border-0 border-[#E3D2B4] text-sm">
                        <div class="font-medium text-[#2B2118]">{{ $enr->course->title }}</div>
                        <div class="text-xs text-rose-800">{{ __('Status') }}: {{ __(ucfirst($enr->status)) }} {{ $enr->revoked_reason ? "({$enr->revoked_reason})" : '' }}</div>
                    </div>
                @empty
                    <p class="text-xs text-[#7B6B58]">{{ __('No expired or revoked courses.') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
