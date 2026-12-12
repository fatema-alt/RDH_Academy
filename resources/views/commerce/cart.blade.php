@extends('layouts.app')

@section('title', 'Your Cart — RDH Academy')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <h1 class="font-serif text-3xl font-bold mb-6">Enrollment Cart</h1>

    @if($items->isEmpty())
        <div class="bg-white rounded-2xl border border-stone-200 p-10 text-center space-y-4">
            <p class="text-stone-600">Your cart is empty.</p>
            <a href="{{ route('courses.index') }}" class="inline-block px-5 py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 text-sm font-semibold">Browse Courses</a>
        </div>
    @else
        <div class="grid lg:grid-cols-12 gap-8">
            <div class="lg:col-span-8 space-y-4">
                @foreach($items as $item)
                    <div class="bg-white rounded-2xl border border-stone-200 p-5 flex items-center justify-between gap-4">
                        <div>
                            <h2 class="font-serif text-lg font-bold">{{ $item->course->title }}</h2>
                            @if($item->variant)
                                <div class="text-xs text-stone-500">Package: {{ $item->variant->name }}</div>
                            @endif
                            @if($item->batch)
                                <div class="text-xs text-stone-500">Batch: {{ $item->batch->name }}</div>
                            @endif
                            <div class="font-semibold text-amber-700 mt-1">{{ $currency }}{{ number_format($item->unitPrice()) }}</div>
                        </div>
                        <form method="POST" action="{{ route('cart.remove', $item) }}">
                            @csrf @method('DELETE')
                            <button class="text-xs text-rose-700 hover:underline">Remove</button>
                        </form>
                    </div>
                @endforeach
            </div>

            <div class="lg:col-span-4 bg-white rounded-2xl border border-stone-200 p-6 space-y-4 h-fit">
                <h2 class="font-serif text-xl font-bold">Order Summary</h2>

                @if(!$coupon)
                    <form method="POST" action="{{ route('cart.coupon.apply') }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="code" placeholder="Coupon (e.g. RDH10)" class="flex-1 rounded-xl border border-stone-300 px-3 py-2 text-xs">
                        <button class="px-3 py-2 rounded-xl bg-stone-900 text-white text-xs font-semibold">Apply</button>
                    </form>
                @else
                    <div class="flex items-center justify-between text-xs bg-emerald-50 border border-emerald-200 px-3 py-2 rounded-xl">
                        <span>Coupon <strong>{{ $coupon->code }}</strong> applied</span>
                        <form method="POST" action="{{ route('cart.coupon.remove') }}">
                            @csrf @method('DELETE')
                            <button class="text-rose-700 underline">Remove</button>
                        </form>
                    </div>
                @endif

                <div class="space-y-2 text-sm border-t border-stone-100 pt-3">
                    <div class="flex justify-between"><span>Subtotal</span><span>{{ $currency }}{{ number_format($subtotal) }}</span></div>
                    <div class="flex justify-between text-emerald-700"><span>Discount</span><span>-{{ $currency }}{{ number_format($discount) }}</span></div>
                    <div class="flex justify-between font-bold text-base border-t border-stone-200 pt-2">
                        <span>Total</span><span class="text-amber-700">{{ $currency }}{{ number_format($total) }}</span>
                    </div>
                </div>

                @auth
                    <a href="{{ route('checkout.show') }}" class="block text-center w-full py-3 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold text-sm hover:bg-stone-900">
                        Proceed to Checkout
                    </a>
                @else
                    <a href="{{ route('login') }}" class="block text-center w-full py-3 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold text-sm hover:bg-stone-900">
                        Sign In to Checkout
                    </a>
                @endauth
            </div>
        </div>
    @endif
</div>
@endsection
