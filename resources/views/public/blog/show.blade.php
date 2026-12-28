@extends('layouts.app')

@section('title', $post->meta_title ?: $post->title)
@section('meta_description', $post->meta_description ?: $post->excerpt)

@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <span class="text-[11px] font-medium tracking-[0.18em] text-[#A8844A] uppercase">{{ $post->category_name }}</span>
    <h1 class="font-serif text-[clamp(32px,4.5vw,48px)] font-medium text-[#2B2118] mt-2 leading-tight">{{ $post->title }}</h1>
    <div class="text-sm text-[#7B6B58] mt-2.5 mb-8">{{ __('By') }} {{ $post->author_name }} &middot; {{ $post->published_at?->format('d M Y') }}</div>

    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-10 leading-relaxed text-[#2B2118] whitespace-pre-line">
        {{ $post->content }}
    </div>

    <div class="mt-6 flex items-center justify-between text-xs text-[#7B6B58]">
        <span>{{ __('Share this article:') }}</span>
        <div class="flex gap-4 uppercase tracking-[0.12em]">
            <a target="_blank" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(request()->fullUrl()) }}" class="text-[#A8844A] hover:underline">Facebook</a>
            <a target="_blank" href="https://twitter.com/intent/tweet?url={{ urlencode(request()->fullUrl()) }}&text={{ urlencode($post->title) }}" class="text-[#A8844A] hover:underline">X / Twitter</a>
        </div>
    </div>
</article>
@endsection
