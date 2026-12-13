@extends('layouts.app')

@section('title', 'Checkout — RDH Academy')

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
    $bkashNo = \App\Models\Setting::getValue('bkash_number', '01632956412');
    $nagadNo = \App\Models\Setting::getValue('nagad_number', '01816692115');
    $rocketNo = \App\Models\Setting::getValue('rocket_number', '01886092117');
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <div class="mb-8">
        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-1">Enrollment</span>
        <h1 class="font-serif text-[clamp(30px,4vw,44px)] font-medium text-[#2B2118]">Checkout &amp; Enrollment</h1>
    </div>

    <form method="POST" action="{{ route('checkout.process') }}" class="grid lg:grid-cols-12 gap-8 items-start">
        @csrf
        <div class="lg:col-span-7 bg-[#FFFDF9] border border-[#E3D2B4] p-7 space-y-5">
            <h2 class="font-serif text-2xl font-medium text-[#2B2118]">Student &amp; Billing Information</h2>
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Full Name</label>
                <input type="text" name="student_name" value="{{ old('student_name', auth()->user()->name) }}" required
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Email</label>
                    <input type="email" name="student_email" value="{{ old('student_email', auth()->user()->email) }}" required
                           class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                </div>
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Phone</label>
                    <input type="text" name="student_phone" value="{{ old('student_phone', auth()->user()->phone) }}" required
                           class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                </div>
            </div>
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Billing Address</label>
                <textarea name="billing_address" rows="2" required
                          class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">{{ old('billing_address', 'Dhaka, Bangladesh') }}</textarea>
            </div>

            <div class="pt-5 border-t border-[#E3D2B4] space-y-4">
                <div>
                    <h3 class="font-serif text-xl font-medium text-[#2B2118]">Select Payment Method</h3>
                    <p class="text-xs text-[#7B6B58] mt-0.5">Choose bKash, Nagad, or Rocket, send the exact amount, and paste your Transaction ID below.</p>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <label class="mfs-option cursor-pointer border-2 p-3 text-center transition {{ old('payment_method', 'bkash') === 'bkash' ? 'border-pink-600 bg-pink-50/50' : 'border-[#E3D2B4] hover:border-[#A8844A]' }}">
                        <input type="radio" name="payment_method" value="bkash" class="sr-only" @checked(old('payment_method', 'bkash') === 'bkash') onchange="selectMfs('bkash')">
                        <div class="font-bold text-sm text-pink-700">bKash</div>
                        <div class="text-[11px] text-[#7B6B58]">Send Money</div>
                    </label>

                    <label class="mfs-option cursor-pointer border-2 p-3 text-center transition {{ old('payment_method') === 'nagad' ? 'border-orange-600 bg-orange-50/50' : 'border-[#E3D2B4] hover:border-[#A8844A]' }}">
                        <input type="radio" name="payment_method" value="nagad" class="sr-only" @checked(old('payment_method') === 'nagad') onchange="selectMfs('nagad')">
                        <div class="font-bold text-sm text-orange-700">Nagad</div>
                        <div class="text-[11px] text-[#7B6B58]">Send Money</div>
                    </label>

                    <label class="mfs-option cursor-pointer border-2 p-3 text-center transition {{ old('payment_method') === 'rocket' ? 'border-purple-600 bg-purple-50/50' : 'border-[#E3D2B4] hover:border-[#A8844A]' }}">
                        <input type="radio" name="payment_method" value="rocket" class="sr-only" @checked(old('payment_method') === 'rocket') onchange="selectMfs('rocket')">
                        <div class="font-bold text-sm text-purple-700">Rocket</div>
                        <div class="text-[11px] text-[#7B6B58]">Send Money</div>
                    </label>
                </div>

                <div id="mfs-instructions" class="bg-[#2B2118] text-[#F3E8D4] p-5 border border-[#A8844A]/40 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-[11px] uppercase tracking-[0.14em] text-[#DCC38B] font-medium" id="mfs-label">bKash Personal / Merchant Number</div>
                            <div class="text-2xl font-mono font-bold text-[#FBF7F0] mt-0.5" id="mfs-number">{{ $bkashNo }}</div>
                        </div>
                        <button type="button" onclick="copyMfsNumber()" class="px-3.5 py-2 bg-[#A8844A] text-white text-xs tracking-[0.12em] uppercase font-medium hover:bg-[#8f6e3a] cursor-pointer">
                            Copy Number
                        </button>
                    </div>

                    <div class="text-xs text-[#CDBB9C] space-y-1 border-t border-[#A8844A]/25 pt-3" id="mfs-steps"></div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Sender Mobile Number <span class="text-rose-700">*</span></label>
                        <input type="text" name="sender_number" value="{{ old('sender_number') }}" required placeholder="যে নম্বর থেকে টাকা পাঠিয়েছেন (01XXXXXXXXX)"
                               class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    </div>
                    <div>
                        <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Transaction ID (TrxID) <span class="text-rose-700">*</span></label>
                        <input type="text" name="transaction_reference" value="{{ old('transaction_reference') }}" required placeholder="e.g. 9A7B6C5D4E"
                               class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm font-mono text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    </div>
                </div>
            </div>

            <label class="flex items-start gap-2.5 text-xs text-[#7B6B58] pt-2">
                <input type="checkbox" name="terms_accepted" value="1" required class="mt-0.5 accent-[#A8844A]">
                <span>I accept the <a href="{{ route('pages.show', 'terms-and-content-policy') }}" target="_blank" class="text-[#A8844A] underline">Terms &amp; Content Protection Policy</a>. I understand my course will unlock after admin verification of the payment, and that no website can guarantee screen recording is 100% impossible.</span>
            </label>
        </div>

        <div class="lg:col-span-5 bg-[#FFFDF9] border border-[#E3D2B4] p-7 outline outline-1 outline-[#A8844A]/40 -outline-offset-[8px] space-y-5 h-fit">
            <h2 class="font-serif text-2xl font-medium text-[#2B2118]">Order Summary</h2>
            <ul class="divide-y divide-[#E3D2B4] text-sm">
                @foreach($items as $item)
                    <li class="py-2.5 flex justify-between gap-3 text-[#2B2118]">
                        <span>{{ $item->course->title }}</span>
                        <span class="font-medium">{{ $currency }}{{ number_format($item->unitPrice()) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="space-y-2 text-sm border-t border-[#E3D2B4] pt-4 text-[#7B6B58]">
                <div class="flex justify-between"><span>Subtotal</span><span class="text-[#2B2118]">{{ $currency }}{{ number_format($subtotal) }}</span></div>
                <div class="flex justify-between text-emerald-700"><span>Discount</span><span>-{{ $currency }}{{ number_format($discount) }}</span></div>
                <div class="flex justify-between font-serif font-medium text-xl pt-3 border-t border-[#E3D2B4] text-[#2B2118]">
                    <span>Total Payable</span><span class="text-[#A8844A]">{{ $currency }}{{ number_format($total) }}</span>
                </div>
            </div>
            <button class="rdh-btn-gold w-full cursor-pointer">
                Submit Payment &amp; Complete Order
            </button>
        </div>
    </form>
</div>

<script>
const mfsConfig = {
    bkash: {
        label: 'bKash Number (Send Money)',
        number: @json($bkashNo),
        steps: [
            '1. Open the <strong>bKash App</strong> or dial <strong>*247#</strong>.',
            '2. Choose <strong>Send Money</strong> and enter <strong>{{ $bkashNo }}</strong>.',
            '3. Enter exact amount: <strong>{{ $currency }}{{ number_format($total) }}</strong>.',
            '4. Confirm with your PIN, then copy the <strong>TrxID</strong> and paste it below.'
        ]
    },
    nagad: {
        label: 'Nagad Number (Send Money)',
        number: @json($nagadNo),
        steps: [
            '1. Open the <strong>Nagad App</strong> or dial <strong>*167#</strong>.',
            '2. Choose <strong>Send Money</strong> and enter <strong>{{ $nagadNo }}</strong>.',
            '3. Enter exact amount: <strong>{{ $currency }}{{ number_format($total) }}</strong>.',
            '4. Confirm with your PIN, then copy the <strong>TrxID</strong> and paste it below.'
        ]
    },
    rocket: {
        label: 'Rocket Number (Send Money)',
        number: @json($rocketNo),
        steps: [
            '1. Open the <strong>Rocket App</strong> or dial <strong>*322#</strong>.',
            '2. Choose <strong>Send Money</strong> and enter <strong>{{ $rocketNo }}</strong>.',
            '3. Enter exact amount: <strong>{{ $currency }}{{ number_format($total) }}</strong>.',
            '4. Confirm with your PIN, then copy the <strong>TrxID</strong> and paste it below.'
        ]
    }
};

function selectMfs(method) {
    const cfg = mfsConfig[method] || mfsConfig.bkash;
    document.getElementById('mfs-label').textContent = cfg.label;
    document.getElementById('mfs-number').textContent = cfg.number;
    document.getElementById('mfs-steps').innerHTML = cfg.steps.map(s => `<div>${s}</div>`).join('');

    document.querySelectorAll('.mfs-option').forEach(el => {
        const radio = el.querySelector('input[type="radio"]');
        const active = radio.value === method;
        el.classList.remove('border-pink-600', 'bg-pink-50/50', 'border-orange-600', 'bg-orange-50/50', 'border-purple-600', 'bg-purple-50/50', 'border-[#E3D2B4]');
        if (!active) {
            el.classList.add('border-[#E3D2B4]');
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
    const checked = document.querySelector('input[name="payment_method"]:checked');
    selectMfs(checked ? checked.value : 'bkash');
});
</script>
@endsection
