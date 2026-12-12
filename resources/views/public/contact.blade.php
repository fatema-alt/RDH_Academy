@extends('layouts.app')

@section('title', 'Contact & Admissions — RDH Academy')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid md:grid-cols-12 gap-8">
    <div class="md:col-span-5 space-y-4">
        <h1 class="font-serif text-3xl font-bold">Contact RDH Academy</h1>
        <p class="text-sm text-stone-600">Questions about admissions, upcoming studio batches, or bridal packages? Send us an enquiry.</p>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 text-sm space-y-2">
            <p><strong>Phone:</strong> {{ \App\Models\Setting::getValue('contact_phone') }}</p>
            <p><strong>Email:</strong> {{ \App\Models\Setting::getValue('contact_email') }}</p>
            <p><strong>Address:</strong> {{ \App\Models\Setting::getValue('contact_address') }}</p>
        </div>
    </div>
    <div class="md:col-span-7 bg-white rounded-2xl border border-stone-200 p-6">
        <form method="POST" action="{{ route('contact.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold mb-1">Full Name</label>
                <input type="text" name="name" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">Email</label>
                    <input type="email" name="email" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Phone</label>
                    <input type="text" name="phone" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Subject</label>
                <input type="text" name="subject" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Message</label>
                <textarea name="message" rows="4" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button class="px-6 py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 text-sm font-semibold hover:bg-stone-900">Send Enquiry</button>
        </form>
    </div>
</div>
@endsection
