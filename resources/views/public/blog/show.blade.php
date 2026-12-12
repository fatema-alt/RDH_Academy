@extends('layouts.app')

@section('title', $post->meta_title ?: $post->title)
@section('meta_description', $post->meta_description ?: $post->excerpt)

@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <span class="text-xs font-semibold text-amber-700 uppercase">{{ $post->category_name }}</span>
    <h1 class="font-serif text-4xl font-bold mt-2">{{ $post->title }}</h1>
    <div class="text-sm text-stone-500 mt-2 mb-8">By {{ $post->author_name }} • {{ $post->published_at?->format('d M Y') }}</div>

    <div class="bg-white rounded-2xl border border-stone-200 p-8 leading-relaxed text-stone-800 whitespace-pre-line">
        {{ $post->content }}
    </div>

    <div class="mt-6 flex items-center justify-between text-xs text-stone-500">
        <span>Share this article:</span>
        <div class="flex gap-3">
            <a target="_blank" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(request()->fullUrl()) }}" class="text-amber-700 hover:underline">Facebook</a>
            <a target="_blank" href="https://twitter.com/intent/tweet?url={{ urlencode(request()->fullUrl()) }}&text={{ urlencode($post->title) }}" class="text-amber-700 hover:underline">X / Twitter</a>
        </div>
    </div>
</article>
@endsection
