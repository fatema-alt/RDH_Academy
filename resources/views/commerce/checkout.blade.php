@extends('layouts.app')

@section('title', __('Checkout & Payment — RDH Academy'))

@push('datalayer')
<script>
window.dataLayer = window.dataLayer || [];
window.dataLayer.push({ ecommerce: null });
window.dataLayer.push(@json(app(\App\Services\DataLayerService::class)->beginCheckout($items, (float) $total)));
</script>
@endpush

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
    $bkashNo = \App\Models\Setting::getValue('bkash_number', '');
    $nagadNo = \App\Models\Setting::getValue('nagad_number', '01816692115');
    $rocketNo = \App\Models\Setting::getValue('rocket_number', '01886092117');
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <div class="mb-8">
        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-1">{{ __('Direct Enrollment') }}</span>
        <h1 class="font-serif text-[clamp(30px,4vw,44px)] font-medium text-[#2B2118]">{{ __('Checkout & Payment') }}</h1>
    </div>

    <div class="grid lg:grid-cols-12 gap-8 items-start">
        {{-- Left Column: Account (if Guest) + Payment --}}
        <div class="lg:col-span-7 space-y-6">
            @guest
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 sm:p-7 space-y-4">
                    <div class="flex items-center justify-between gap-3 flex-wrap">
                        <div>
                            <span class="text-[11px] font-medium tracking-[0.18em] uppercase text-[#A8844A] block">{{ __('Step 1') }}</span>
                            <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ __('Student Account') }}</h2>
                        </div>
                        <div class="inline-flex border border-[#E3D2B4] bg-[#FBF7F0] p-1 text-xs">
                            <button type="button" onclick="switchCheckoutAuth('new')" id="tab-auth-new"
                                    class="px-3.5 py-1.5 font-medium transition cursor-pointer bg-[#2B2118] text-[#DCC38B]">
                                {{ __('New Student') }}
                            </button>
                            <button type="button" onclick="switchCheckoutAuth('login')" id="tab-auth-login"
                                    class="px-3.5 py-1.5 font-medium transition cursor-pointer text-[#7B6B58] hover:text-[#2B2118]">
                                {{ __('Existing Student (Sign In)') }}
                            </button>
                        </div>
                    </div>

                    {{-- Inline Sign In Form (redirects right back to /checkout) --}}
                    <form method="POST" action="{{ route('login.submit') }}" id="checkout-login-box" class="hidden space-y-4 pt-2 border-t border-[#E3D2B4]">
                        @csrf
                        <input type="hidden" name="redirect_to" value="{{ route('checkout.show') }}">
                        <div>
                            <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Username, Email, or Mobile Number') }}</label>
                            <input type="text" name="email" value="{{ old('email') }}" required placeholder="{{ __('username, you@example.com, or 01XXXXXXXXX') }}"
                                   class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                        </div>
                        <div>
                            <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Password') }}</label>
                            <div class="relative">
                                <input type="password" name="password" required
                                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] pl-3.5 pr-10 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                                <button type="button" aria-label="{{ __('Toggle password visibility') }}"
                                        onclick="const i=this.previousElementSibling; i.type=i.type==='password'?'text':'password'; this.querySelector('.eye-open').classList.toggle('hidden'); this.querySelector('.eye-closed').classList.toggle('hidden');"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center text-[#7B6B58] hover:text-[#A8844A] cursor-pointer">
                                    <svg class="eye-open w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="eye-closed hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24M1 1l22 22"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs text-[#7B6B58]">
                            <label class="flex items-center gap-2"><input type="checkbox" name="remember" class="accent-[#A8844A]"> {{ __('Remember me') }}</label>
                            <a href="{{ route('password.request') }}" class="text-[#A8844A] hover:underline">{{ __('Forgot password?') }}</a>
                        </div>
                        <button type="submit" class="rdh-btn-gold w-full cursor-pointer">{{ __('Sign In & Continue to Payment') }}</button>
                    </form>
                </div>
            @endguest

            {{-- Main Checkout & Payment Form --}}
            <form method="POST" action="{{ route('checkout.process') }}" id="checkout-process-form" class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 space-y-5">
                @csrf
                <h2 class="font-serif text-2xl font-medium text-[#2B2118]">
                    @guest {{ __('Create Account & Student Details') }} @else {{ __('Student & Billing Information') }} @endguest
                </h2>
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Full Name') }}</label>
                    <input type="text" name="student_name" value="{{ old('student_name', auth()->user()?->name) }}" required
                           class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Email') }}</label>
                        <input type="email" name="student_email" value="{{ old('student_email', auth()->user()?->email) }}" required
                               class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    </div>
                    <div>
                        <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Phone') }}</label>
                        <input type="text" name="student_phone" value="{{ old('student_phone', auth()->user()?->phone) }}" required
                               class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    </div>
                </div>
                @guest
                    <div>
                        <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Create Password (min 8 chars)') }}</label>
                        <div class="relative">
                            <input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="{{ __('At least 8 characters for future login') }}"
                                   class="w-full border border-[#E3D2B4] bg-[#FBF7F0] pl-3.5 pr-10 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                            <button type="button" aria-label="{{ __('Toggle password visibility') }}"
                                    onclick="const i=this.previousElementSibling; i.type=i.type==='password'?'text':'password'; this.querySelector('.eye-open').classList.toggle('hidden'); this.querySelector('.eye-closed').classList.toggle('hidden');"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-[#7B6B58] hover:text-[#A8844A] cursor-pointer">
                                <svg class="eye-open w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="eye-closed hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24M1 1l22 22"/></svg>
                            </button>
                        </div>
                    </div>
                @endguest
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Billing Address') }}</label>
                    <textarea name="billing_address" rows="2" required
                              class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">{{ old('billing_address', __('Dhaka, Bangladesh')) }}</textarea>
                </div>

                <div class="pt-5 border-t border-[#E3D2B4] space-y-4">
                    @php
                        $enabledMethods = $enabledMethods ?? (!empty($epsEnabled) ? ['eps', 'bkash', 'nagad', 'rocket'] : ['bkash', 'nagad', 'rocket']);
                        $defaultMethod = old('payment_method', $enabledMethods[0] ?? '');
                        $gridColsClass = match (count($enabledMethods)) {
                            1 => 'grid-cols-1',
                            2 => 'grid-cols-2',
                            3 => 'grid-cols-3',
                            default => 'grid-cols-2 sm:grid-cols-4',
                        };
                    @endphp
                    <div>
                        <h3 class="font-serif text-xl font-medium text-[#2B2118]">{{ __('Select Payment Method') }}</h3>
                        <p class="text-xs text-[#7B6B58] mt-0.5">
                            @if(empty($enabledMethods))
                                {{ __('Online and manual checkout payment methods are currently disabled by the administrator.') }}
                            @elseif(!empty($epsEnabled))
                                {{ __('Pay instantly online via EPS (Cards, bKash, Nagad, Rocket & Banks) or choose an enabled manual Send Money method below.') }}
                            @else
                                {{ __('Choose an enabled payment method below, send the exact amount, and paste your Transaction ID.') }}
                            @endif
                        </p>
                    </div>

                    @if(!empty($enabledMethods))
                        <div class="grid {{ $gridColsClass }} gap-3">
                            @if(in_array('eps', $enabledMethods, true))
                                <label class="mfs-option cursor-pointer border-2 p-3 text-center transition {{ $defaultMethod === 'eps' ? 'border-emerald-700 bg-emerald-50/60' : 'border-[#E3D2B4] hover:border-[#A8844A]' }}">
                                    <input type="radio" name="payment_method" value="eps" class="sr-only" @checked($defaultMethod === 'eps') onchange="selectMfs('eps')">
                                    <div class="font-bold text-sm text-emerald-800">{{ __('EPS Online') }}</div>
                                    <div class="text-[11px] text-[#7B6B58]">{{ __('Instant Unlock') }}</div>
                                </label>
                            @endif

                            @if(in_array('bkash', $enabledMethods, true))
                                <label class="mfs-option cursor-pointer border-2 p-3 text-center transition {{ $defaultMethod === 'bkash' ? 'border-pink-600 bg-pink-50/50' : 'border-[#E3D2B4] hover:border-[#A8844A]' }}">
                                    <input type="radio" name="payment_method" value="bkash" class="sr-only" @checked($defaultMethod === 'bkash') onchange="selectMfs('bkash')">
                                    <div class="font-bold text-sm text-pink-700">{{ __('bKash') }}</div>
                                    <div class="text-[11px] text-[#7B6B58]">{{ __('Send Money') }}</div>
                                </label>
                            @endif

                            @if(in_array('nagad', $enabledMethods, true))
                                <label class="mfs-option cursor-pointer border-2 p-3 text-center transition {{ $defaultMethod === 'nagad' ? 'border-orange-600 bg-orange-50/50' : 'border-[#E3D2B4] hover:border-[#A8844A]' }}">
                                    <input type="radio" name="payment_method" value="nagad" class="sr-only" @checked($defaultMethod === 'nagad') onchange="selectMfs('nagad')">
                                    <div class="font-bold text-sm text-orange-700">{{ __('Nagad') }}</div>
                                    <div class="text-[11px] text-[#7B6B58]">{{ __('Send Money') }}</div>
                                </label>
                            @endif

                            @if(in_array('rocket', $enabledMethods, true))
                                <label class="mfs-option cursor-pointer border-2 p-3 text-center transition {{ $defaultMethod === 'rocket' ? 'border-purple-600 bg-purple-50/50' : 'border-[#E3D2B4] hover:border-[#A8844A]' }}">
                                    <input type="radio" name="payment_method" value="rocket" class="sr-only" @checked($defaultMethod === 'rocket') onchange="selectMfs('rocket')">
                                    <div class="font-bold text-sm text-purple-700">{{ __('Rocket') }}</div>
                                    <div class="text-[11px] text-[#7B6B58]">{{ __('Send Money') }}</div>
                                </label>
                            @endif
                        </div>
                    @endif

                    @if(!empty($epsEnabled))
                        <div id="eps-instructions" class="bg-white border border-[#E3D2B4] p-4 space-y-3 {{ $defaultMethod === 'eps' ? '' : 'hidden' }}">
                            <img src="{{ asset('images/eps-pay-with.png') }}" alt="{{ __('Pay with EPS') }}" class="w-full h-auto rounded border border-stone-200">
                            <p class="text-xs text-[#7B6B58]">
                                {!! __('You will be redirected to the secure :gateway gateway to pay :amount via Visa, Mastercard, Amex, bKash, Nagad, Rocket, or Bank. Your course unlocks automatically right after payment.', ['gateway' => '<strong>EPS (Easy Payment System)</strong>', 'amount' => '<strong>' . $currency . number_format($total) . '</strong>']) !!}
                            </p>
                        </div>
                    @endif

                    <div id="mfs-instructions" class="bg-[#2B2118] text-[#F3E8D4] p-5 border border-[#A8844A]/40 space-y-3 {{ $defaultMethod === 'eps' ? 'hidden' : '' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-[11px] uppercase tracking-[0.14em] text-[#DCC38B] font-medium" id="mfs-label">{{ __('bKash Personal / Merchant Number') }}</div>
                                <div class="text-2xl font-mono font-bold text-[#FBF7F0] mt-0.5" id="mfs-number">{{ $bkashNo }}</div>
                            </div>
                            <button type="button" onclick="copyMfsNumber()" class="px-3.5 py-2 bg-[#A8844A] text-white text-xs tracking-[0.12em] uppercase font-medium hover:bg-[#8f6e3a] cursor-pointer">
                                {{ __('Copy Number') }}
                            </button>
                        </div>
                        <div class="text-xs text-[#CDBB9C] space-y-1 border-t border-[#A8844A]/25 pt-3" id="mfs-steps"></div>
                    </div>

                    <div id="manual-mfs-fields" class="grid sm:grid-cols-2 gap-4 {{ $defaultMethod === 'eps' ? 'hidden' : '' }}">
                        <div>
                            <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Sender Mobile Number') }} <span class="text-rose-700">*</span></label>
                            <input type="text" name="sender_number" id="sender_number_input" value="{{ old('sender_number') }}" @if($defaultMethod !== 'eps') required @endif placeholder="{{ __('The number you sent money from (01XXXXXXXXX)') }}"
                                   class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                        </div>
                        <div>
                            <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Transaction ID (TrxID)') }} <span class="text-rose-700">*</span></label>
                            <input type="text" name="transaction_reference" id="transaction_reference_input" value="{{ old('transaction_reference') }}" @if($defaultMethod !== 'eps') required @endif placeholder="{{ __('e.g. 9A7B6C5D4E') }}"
                                   class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm font-mono text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                        </div>
                    </div>
                </div>

                <label class="flex items-start gap-2.5 text-xs text-[#7B6B58] pt-2">
                    <input type="checkbox" name="terms_accepted" value="1" required class="mt-0.5 accent-[#A8844A]">
                    <span>{!! __('I accept the :terms. I understand my course will unlock after admin verification of the payment, and that no website can guarantee screen recording is 100% impossible.', ['terms' => '<a href="' . route('pages.show', 'terms-and-content-policy') . '" target="_blank" class="text-[#A8844A] underline">' . __('Terms & Content Protection Policy') . '</a>']) !!}</span>
                </label>
            </form>
        </div>

        {{-- Right Column: Order Summary + Coupon --}}
        <div class="lg:col-span-5 bg-[#FFFDF9] border border-[#E3D2B4] p-7 outline outline-1 outline-[#A8844A]/40 -outline-offset-[8px] space-y-5 h-fit">
            <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ __('Order Summary') }}</h2>

            <ul class="divide-y divide-[#E3D2B4] text-sm">
                @foreach($items as $item)
                    <li class="py-3 flex items-start justify-between gap-3 text-[#2B2118]">
                        <div>
                            <div class="font-medium">{{ $item->course->title }}</div>
                            @if($item->variant)
                                <div class="text-xs text-[#7B6B58]">{{ __('Package') }}: {{ $item->variant->name }}</div>
                            @endif
                            @if($item->batch)
                                <div class="text-xs text-[#7B6B58]">{{ __('Batch') }}: {{ $item->batch->name }}</div>
                            @endif
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-medium">{{ $currency }}{{ number_format($item->unitPrice()) }}</div>
                            @if($items->count() > 1)
                                <form method="POST" action="{{ route('cart.remove', $item) }}" class="mt-1">
                                    @csrf @method('DELETE')
                                    <button class="text-[11px] text-rose-700 hover:underline cursor-pointer">{{ __('Remove') }}</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            {{-- Coupon Box --}}
            <div class="pt-3 border-t border-[#E3D2B4]">
                @if(!$coupon)
                    <form method="POST" action="{{ route('cart.coupon.apply') }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="code" placeholder="{{ __('Coupon code (e.g. RDH10)') }}"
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
            </div>

            <div class="space-y-2 text-sm border-t border-[#E3D2B4] pt-4 text-[#7B6B58]">
                <div class="flex justify-between"><span>{{ __('Subtotal') }}</span><span class="text-[#2B2118]">{{ $currency }}{{ number_format($subtotal) }}</span></div>
                <div class="flex justify-between text-emerald-700"><span>{{ __('Discount') }}</span><span>-{{ $currency }}{{ number_format($discount) }}</span></div>
                <div class="flex justify-between font-serif font-medium text-xl pt-3 border-t border-[#E3D2B4] text-[#2B2118]">
                    <span>{{ __('Total Payable') }}</span><span class="text-[#A8844A]">{{ $currency }}{{ number_format($total) }}</span>
                </div>
            </div>

            <button type="submit" form="checkout-process-form" id="checkout-submit-btn" class="rdh-btn-gold w-full cursor-pointer">
                {{ __('Submit Payment & Complete Order') }}
            </button>
        </div>
    </div>

    {{-- Full-Width Recommended Add-On Courses Below Both Cards --}}
    @if(isset($addOnCourses) && $addOnCourses->isNotEmpty())
        <div class="mt-10 bg-[#F0E5D1]/70 border border-[#E3D2B4] p-6 sm:p-8 space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <span class="text-[11px] font-medium tracking-[0.2em] uppercase text-[#A8844A] block">{{ __('Bundle & Learn More') }}</span>
                    <h2 class="font-serif text-2xl sm:text-3xl font-medium text-[#2B2118]">{{ __('Recommended Add-On Courses') }}</h2>
                    <p class="text-xs text-[#7B6B58] mt-1">{{ __('Want to enroll in multiple courses in one payment? Add them below — your entered details are saved automatically.') }}</p>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($addOnCourses->take(6) as $ac)
                    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-5 flex flex-col justify-between gap-4 hover:border-[#A8844A] transition">
                        <div>
                            <h3 class="font-serif text-xl font-medium text-[#2B2118] leading-snug">{{ $ac->title }}</h3>
                            <div class="mt-2 font-serif text-xl font-medium text-[#A8844A]">
                                @if($ac->hasDiscount())
                                    <s class="font-sans text-xs font-light text-[#7B6B58] mr-1.5">{{ $currency }}{{ number_format($ac->regular_price) }}</s>
                                @endif
                                <span>{{ $currency }}{{ number_format($ac->effectivePrice()) }}</span>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('cart.add', $ac) }}">
                            @csrf
                            <button type="submit" class="rdh-btn-outline w-full cursor-pointer py-2.5 text-[11px]">
                                {{ __('+ Add to Order') }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

<script>
function switchCheckoutAuth(mode) {
    const loginBox = document.getElementById('checkout-login-box');
    const processForm = document.getElementById('checkout-process-form');
    const submitBtn = document.getElementById('checkout-submit-btn');
    const tabNew = document.getElementById('tab-auth-new');
    const tabLogin = document.getElementById('tab-auth-login');
    if (!loginBox || !processForm) return;

    if (mode === 'login') {
        loginBox.classList.remove('hidden');
        processForm.classList.add('hidden');
        if (submitBtn) submitBtn.classList.add('hidden');
        tabLogin.className = 'px-3.5 py-1.5 font-medium transition cursor-pointer bg-[#2B2118] text-[#DCC38B]';
        tabNew.className = 'px-3.5 py-1.5 font-medium transition cursor-pointer text-[#7B6B58] hover:text-[#2B2118]';
    } else {
        loginBox.classList.add('hidden');
        processForm.classList.remove('hidden');
        if (submitBtn) submitBtn.classList.remove('hidden');
        tabNew.className = 'px-3.5 py-1.5 font-medium transition cursor-pointer bg-[#2B2118] text-[#DCC38B]';
        tabLogin.className = 'px-3.5 py-1.5 font-medium transition cursor-pointer text-[#7B6B58] hover:text-[#2B2118]';
    }
}

const mfsConfig = {
    bkash: {
        label: @json(__('bKash Number (Send Money)')),
        number: @json($bkashNo),
        steps: [
            @json(__('1. Open the :app or dial :code.', ['app' => '<strong>' . __('bKash App') . '</strong>', 'code' => '<strong>*247#</strong>'])),
            @json(__('2. Choose :action and enter :number.', ['action' => '<strong>' . __('Send Money') . '</strong>', 'number' => '<strong>' . $bkashNo . '</strong>'])),
            @json(__('3. Enter exact amount: :amount.', ['amount' => '<strong>' . $currency . number_format($total) . '</strong>'])),
            @json(__('4. Confirm with your PIN, then copy the :trxid and paste it below.', ['trxid' => '<strong>TrxID</strong>']))
        ]
    },
    nagad: {
        label: @json(__('Nagad Number (Send Money)')),
        number: @json($nagadNo),
        steps: [
            @json(__('1. Open the :app or dial :code.', ['app' => '<strong>' . __('Nagad App') . '</strong>', 'code' => '<strong>*167#</strong>'])),
            @json(__('2. Choose :action and enter :number.', ['action' => '<strong>' . __('Send Money') . '</strong>', 'number' => '<strong>' . $nagadNo . '</strong>'])),
            @json(__('3. Enter exact amount: :amount.', ['amount' => '<strong>' . $currency . number_format($total) . '</strong>'])),
            @json(__('4. Confirm with your PIN, then copy the :trxid and paste it below.', ['trxid' => '<strong>TrxID</strong>']))
        ]
    },
    rocket: {
        label: @json(__('Rocket Number (Send Money)')),
        number: @json($rocketNo),
        steps: [
            @json(__('1. Open the :app or dial :code.', ['app' => '<strong>' . __('Rocket App') . '</strong>', 'code' => '<strong>*322#</strong>'])),
            @json(__('2. Choose :action and enter :number.', ['action' => '<strong>' . __('Send Money') . '</strong>', 'number' => '<strong>' . $rocketNo . '</strong>'])),
            @json(__('3. Enter exact amount: :amount.', ['amount' => '<strong>' . $currency . number_format($total) . '</strong>'])),
            @json(__('4. Confirm with your PIN, then copy the :trxid and paste it below.', ['trxid' => '<strong>TrxID</strong>']))
        ]
    }
};

const checkoutBtnLabels = {
    eps: @json(__('Pay Online with EPS')),
    manual: @json(__('Submit Payment & Complete Order'))
};

function selectMfs(method) {
    const epsBox = document.getElementById('eps-instructions');
    const mfsBox = document.getElementById('mfs-instructions');
    const manualFields = document.getElementById('manual-mfs-fields');
    const senderInput = document.getElementById('sender_number_input');
    const trxInput = document.getElementById('transaction_reference_input');
    const submitBtn = document.getElementById('checkout-submit-btn');

    if (method === 'eps') {
        if (epsBox) epsBox.classList.remove('hidden');
        if (mfsBox) mfsBox.classList.add('hidden');
        if (manualFields) manualFields.classList.add('hidden');
        if (senderInput) senderInput.required = false;
        if (trxInput) trxInput.required = false;
        if (submitBtn) submitBtn.textContent = checkoutBtnLabels.eps;
    } else {
        if (epsBox) epsBox.classList.add('hidden');
        if (mfsBox) mfsBox.classList.remove('hidden');
        if (manualFields) manualFields.classList.remove('hidden');
        if (senderInput) senderInput.required = true;
        if (trxInput) trxInput.required = true;
        if (submitBtn) submitBtn.textContent = checkoutBtnLabels.manual;

        const cfg = mfsConfig[method] || mfsConfig.bkash;
        document.getElementById('mfs-label').textContent = cfg.label;
        document.getElementById('mfs-number').textContent = cfg.number;
        document.getElementById('mfs-steps').innerHTML = cfg.steps.map(s => `<div>${s}</div>`).join('');
    }

    document.querySelectorAll('.mfs-option').forEach(el => {
        const radio = el.querySelector('input[type="radio"]');
        const active = radio.value === method;
        el.classList.remove('border-emerald-700', 'bg-emerald-50/60', 'border-pink-600', 'bg-pink-50/50', 'border-orange-600', 'bg-orange-50/50', 'border-purple-600', 'bg-purple-50/50', 'border-[#E3D2B4]');
        if (!active) {
            el.classList.add('border-[#E3D2B4]');
        } else if (method === 'eps') {
            el.classList.add('border-emerald-700', 'bg-emerald-50/60');
        } else if (method === 'bkash') {
            el.classList.add('border-pink-600', 'bg-pink-50/50');
        } else if (method === 'nagad') {
            el.classList.add('border-orange-600', 'bg-orange-50/50');
        } else {
            el.classList.add('border-purple-600', 'bg-purple-50/50');
        }
    });
}

function copyMfsNumber() {
    const num = document.getElementById('mfs-number').textContent.trim();
    if (navigator.clipboard) navigator.clipboard.writeText(num);
}

document.addEventListener('DOMContentLoaded', () => {
    const draftKey = 'rdh_checkout_draft';
    const form = document.getElementById('checkout-process-form');
    const draftFields = ['student_name', 'student_email', 'student_phone', 'billing_address', 'sender_number', 'transaction_reference'];

    if (form) {
        let captureTimer = null;
        let isSubmitting = false;

        const collectLeadData = () => {
            const payload = {};
            draftFields.forEach(name => {
                const el = form.querySelector(`[name="${name}"]`);
                if (el && el.value.trim() !== '') {
                    payload[name] = el.value.trim();
                }
            });
            const pm = form.querySelector('input[name="payment_method"]:checked');
            if (pm) {
                payload.payment_method = pm.value;
            }
            return payload;
        };

        const sendAbandonedCapture = (useKeepalive = false) => {
            if (isSubmitting) return;
            const payload = collectLeadData();
            if (Object.keys(payload).length === 0) return;

            fetch(@json(route('checkout.abandoned.capture')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                },
                body: JSON.stringify(payload),
                keepalive: useKeepalive,
            }).catch(() => {});
        };

        const scheduleCapture = () => {
            clearTimeout(captureTimer);
            captureTimer = setTimeout(() => sendAbandonedCapture(false), 700);
        };

        try {
            const saved = JSON.parse(sessionStorage.getItem(draftKey) || '{}');
            draftFields.forEach(name => {
                const el = form.querySelector(`[name="${name}"]`);
                if (el && saved[name] && (name === 'billing_address' || !el.value)) {
                    el.value = saved[name];
                }
                if (el) {
                    const handleFieldUpdate = () => {
                        const cur = JSON.parse(sessionStorage.getItem(draftKey) || '{}');
                        cur[name] = el.value;
                        sessionStorage.setItem(draftKey, JSON.stringify(cur));
                        scheduleCapture();
                    };
                    el.addEventListener('input', handleFieldUpdate);
                    el.addEventListener('change', handleFieldUpdate);
                }
            });
            if (saved.payment_method) {
                const radio = form.querySelector(`input[name="payment_method"][value="${saved.payment_method}"]`);
                if (radio) radio.checked = true;
            }
            form.querySelectorAll('input[name="payment_method"]').forEach(r => {
                r.addEventListener('change', () => {
                    const cur = JSON.parse(sessionStorage.getItem(draftKey) || '{}');
                    cur.payment_method = r.value;
                    sessionStorage.setItem(draftKey, JSON.stringify(cur));
                    scheduleCapture();
                });
            });
            form.addEventListener('submit', () => {
                isSubmitting = true;
                clearTimeout(captureTimer);
                sessionStorage.removeItem(draftKey);
            });
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden') {
                    sendAbandonedCapture(true);
                }
            });
            window.addEventListener('pagehide', () => sendAbandonedCapture(true));
        } catch (e) {}
    }

    const checked = document.querySelector('input[name="payment_method"]:checked');
    selectMfs(checked ? checked.value : 'bkash');
});
</script>
@endsection
