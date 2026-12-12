@extends('layouts.app')

@section('title', 'About & Trainers — RDH Academy of Beautification')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">
    <div class="max-w-4xl space-y-4">
        <span class="text-xs font-semibold uppercase tracking-widest text-amber-700">আমাদের কথা • Our Story</span>
        <h1 class="font-serif text-4xl font-bold">“একটি মেয়ে যখন শেখে, সে শেখায় তার পুরো পরিবারকে।”</h1>
        <p class="text-stone-700 leading-relaxed">
            এই বিশ্বাস থেকেই যাত্রা শুরু <strong>RDH Academy of Beautification</strong>-এর। RDH Makeover &amp; Skin Care Salon-এর সাফল্যের ধারাবাহিকতায় ২০২০ সালে যাত্রা শুরু করে আমাদের একাডেমি। আমরা শুধু একটি বিউটি ট্রেনিং ইনস্টিটিউট নই; আমরা একটি স্বপ্নের কারখানা—যেখানে প্রতিটি শিক্ষার্থী শেখে, গড়ে ওঠে এবং হয়ে ওঠে আত্মবিশ্বাসী একজন নারী উদ্যোক্তা।
        </p>
    </div>

    <div class="grid md:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-6 space-y-2">
            <div class="text-xs font-bold text-amber-700 uppercase">১. Quality Education</div>
            <h2 class="font-serif text-xl font-bold">আন্তর্জাতিক মানের শিক্ষা</h2>
            <p class="text-sm text-stone-600">আমাদের প্রতিটি কোর্স ডিজাইন করা হয়েছে আন্তর্জাতিক মান বজায় রেখে, যেখানে শিক্ষার্থীরা সর্বাধুনিক টেকনিক ও ট্রেন্ড শেখেন।</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-6 space-y-2">
            <div class="text-xs font-bold text-amber-700 uppercase">২. Practical Exposure</div>
            <h2 class="font-serif text-xl font-bold">৮০% প্র্যাকটিক্যাল ও ২০% থিওরি</h2>
            <p class="text-sm text-stone-600">শুধু থিওরি নয়, লাইভ মডেল নিয়ে প্র্যাকটিস এবং রিয়েল ক্লায়েন্ট হ্যান্ডলিং-এর মাধ্যমে হাতে-কলমে শেখানো হয়।</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-6 space-y-2">
            <div class="text-xs font-bold text-amber-700 uppercase">৩. Women Empowerment</div>
            <h2 class="font-serif text-xl font-bold">নারীদের স্বাবলম্বী করা</h2>
            <p class="text-sm text-stone-600">আমাদের লক্ষ্য—প্রতিটি নারী যেন দক্ষতা অর্জন করে নিজের পায়ে দাঁড়াতে পারেন এবং পরিবারে আর্থিকভাবে অবদান রাখতে পারেন।</p>
        </div>
    </div>

    <div>
        <h2 class="font-serif text-2xl font-bold mb-6">প্রতিষ্ঠাতা ও প্রশিক্ষক • Founder &amp; Faculty</h2>
        <div class="grid md:grid-cols-2 gap-6">
            @foreach($instructors as $inst)
                <div class="bg-white rounded-2xl border border-stone-200 p-6 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-serif text-xl font-bold">{{ $inst->name }}</h3>
                            <p class="text-sm text-amber-700 font-medium">{{ $inst->title }}</p>
                        </div>
                        @if($inst->is_founder)
                            <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-semibold">Founder</span>
                        @endif
                    </div>
                    <p class="text-sm text-stone-600 leading-relaxed">{{ $inst->bio }}</p>
                    @if($inst->achievements)
                        <ul class="text-xs text-stone-700 space-y-1 pt-2 border-t border-stone-100">
                            @foreach($inst->achievements as $ach)
                                <li>• {{ $ach }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-stone-950 text-white rounded-3xl p-8 grid md:grid-cols-2 gap-8 items-center border border-amber-500/25">
        <div class="space-y-2">
            <h2 class="font-serif text-2xl font-bold text-amber-400">ভর্তি প্রক্রিয়া ও যোগ্যতা</h2>
            <ul class="text-sm text-stone-200 space-y-1">
                <li>• ন্যূনতম এসএসসি পাস ও বয়স ১৬ বছর বা তার বেশি</li>
                <li>• ফ্রি কাউন্সেলিং সেশন ও মাসিক কিস্তিতে পেমেন্টের সুবিধা</li>
                <li>• সকাল ১০টা – রাত ৮টা (শুক্রবার বন্ধ)</li>
            </ul>
        </div>
        <div class="text-sm space-y-1.5 bg-white/10 p-5 rounded-2xl border border-white/15">
            <div class="font-semibold text-amber-300">প্রধান কার্যালয় (Mirpur-6 Campus)</div>
            <p>{{ \App\Models\Setting::getValue('contact_address') }}</p>
            <p>হটলাইন: {{ \App\Models\Setting::getValue('contact_phone') }}</p>
        </div>
    </div>
</div>
@endsection
