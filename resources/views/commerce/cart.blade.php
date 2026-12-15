@extends('layouts.app')

@section('title', __('Your Cart — RDH Academy'))

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <div class="mb-8">
        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-1">{{ __('Enrollment') }}</span>
        <h1 class="font-serif text-[clamp(30px,4vw,44px)] font-medium text-[#2B2118]">{{ __('Enrollment Cart') }}</h1>
    </div>

    @if($items->isEmpty())
        <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-12 text-center space-y-5">
            <p class="text-[#7B6B58]">{{ __('Your cart is currently empty.') }}</p>
            <a href="{{ route('courses.index') }}" class="rdh-btn-gold">{{ __('Browse Courses') }}</a>
        </div>
    @else
        <div class="grid lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-8 space-y-4">
                @foreach($items as $item)
                    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 flex items-center justify-between gap-4">
                        <div>
                            <h2 class="font-serif text-xl font-medium text-[#2B2118]">{{ $item->course->title }}</h2>
                            @if($item->variant)
                                <div class="text-xs text-[#7B6B58] mt-1">{{ __('Package') }}: {{ $item->variant->name }}</div>
                            @endif
                            @if($item->batch)
                                <div class="text-xs text-[#7B6B58]">{{ __('Batch') }}: {{ $item->batch->name }}</div>
                            @endif
                            <div class="font-serif text-xl font-medium text-[#A8844A] mt-2">{{ $currency }}{{ number_format($item->unitPrice()) }}</div>
                        </div>
                        <form method="POST" action="{{ route('cart.remove', $item) }}">
                            @csrf @method('DELETE')
                            <button class="text-xs tracking-[0.1em] uppercase text-rose-700 hover:underline cursor-pointer">{{ __('Remove') }}</button>
                        </form>
                    </div>
                @endforeach
            </div>

            <div class="lg:col-span-4 bg-[#FFFDF9] border border-[#E3D2B4] p-7 outline outline-1 outline-[#A8844A]/40 -outline-offset-[8px] space-y-5 h-fit">
                <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ __('Order Summary') }}</h2>

                @if(!$coupon)
                    <form method="POST" action="{{ route('cart.coupon.apply') }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="code" placeholder="{{ __('Coupon (e.g. RDH10)') }}"
                               class="flex-1 border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-2 text-xs text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                        <button class="px-4 py-2 bg-[#2B2118] text-[#F3E8D4] text-xs tracking-[0.12em] uppercase hover:bg-[#3A2D21] transition cursor-pointer">{{ __('Apply') }}</button>
                    </form>
                @else
                    <div class="flex items-center justify-between text-xs bg-emerald-50 border border-emerald-200 px-3 py-2 text-emerald-900">
                        <span>{{ __('Coupon') }} <strong>{{ $coupon->code }}</strong> {{ __('applied') }}</span>
                        <form method="POST" action="{{ route('cart.coupon.remove') }}">
                            @csrf @method('DELETE')
                            <button class="text-rose-700 underline cursor-pointer">{{ __('Remove') }}</button>
                        </form>
                    </div>
                @endif

                <div class="space-y-2 text-sm border-t border-[#E3D2B4] pt-4 text-[#7B6B58]">
                    <div class="flex justify-between"><span>{{ __('Subtotal') }}</span><span class="text-[#2B2118]">{{ $currency }}{{ number_format($subtotal) }}</span></div>
                    <div class="flex justify-between text-emerald-700"><span>{{ __('Discount') }}</span><span>-{{ $currency }}{{ number_format($discount) }}</span></div>
                    <div class="flex justify-between font-serif font-medium text-xl border-t border-[#E3D2B4] pt-3 text-[#2B2118]">
                        <span>{{ __('Total') }}</span><span class="text-[#A8844A]">{{ $currency }}{{ number_format($total) }}</span>
                    </div>
                </div>

                @auth
                    <a href="{{ route('checkout.show') }}" class="rdh-btn-gold w-full text-center">
                        {{ __('Proceed to Checkout') }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rdh-btn-gold w-full text-center">
                        {{ __('Sign In to Checkout') }}
                    </a>
                @endauth
            </div>
        </div>
    @endif
</div>
@endsection
