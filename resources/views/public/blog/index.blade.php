@extends('layouts.app')

@section('title', 'Beauty Journal & Blog — RDH Academy')

@section('content')
<section class="rdh-hero-bg border-b border-[#E3D2B4] py-14 text-center">
    <div class="max-w-4xl mx-auto px-6">
        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">Editorial</span>
        <h1 class="font-serif text-[clamp(34px,5vw,54px)] font-medium text-[#2B2118]">RDH Beauty Journal</h1>
        <p class="text-[#7B6B58] mt-2">Skincare science, bridal artistry guides, and academy updates.</p>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="flex flex-wrap justify-center gap-2.5 text-xs tracking-[0.12em] uppercase mb-10">
        <a href="{{ route('blog.index') }}"
           class="px-5 py-2 border transition {{ !request('category') ? 'bg-[#A8844A] text-white border-[#A8844A]' : 'bg-[#FFFDF9] text-[#2B2118] border-[#E3D2B4] hover:border-[#A8844A]' }}">All</a>
        @foreach($categories as $cat)
            <a href="{{ route('blog.index', ['category' => $cat]) }}"
               class="px-5 py-2 border transition {{ request('category') === $cat ? 'bg-[#A8844A] text-white border-[#A8844A]' : 'bg-[#FFFDF9] text-[#2B2118] border-[#E3D2B4] hover:border-[#A8844A]' }}">{{ $cat }}</a>
        @endforeach
    </div>

    <div class="grid md:grid-cols-3 gap-6">
        @foreach($posts as $post)
            <article class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 flex flex-col hover:border-[#A8844A] transition">
                <span class="text-[11px] font-medium tracking-[0.16em] text-[#A8844A] uppercase">{{ $post->category_name }}</span>
                <h2 class="font-serif text-2xl font-medium text-[#2B2118] mt-2 leading-snug">{{ $post->title }}</h2>
                <p class="text-sm text-[#7B6B58] mt-3 flex-1 leading-relaxed">{{ $post->excerpt }}</p>
                <div class="mt-5 pt-4 border-t border-[#E3D2B4] flex items-center justify-between text-xs text-[#7B6B58]">
                    <span>{{ $post->author_name }}</span>
                    <a href="{{ route('blog.show', $post->slug) }}" class="text-[#A8844A] font-medium tracking-[0.1em] uppercase hover:underline">Read Article &rarr;</a>
                </div>
            </article>
        @endforeach
    </div>

    <div class="mt-10">{{ $posts->links() }}</div>
</div>
@endsection
