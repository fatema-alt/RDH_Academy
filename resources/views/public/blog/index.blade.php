@extends('layouts.app')

@section('title', 'Beauty Journal & Blog — RDH Academy')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="font-serif text-3xl font-bold">RDH Beauty Journal</h1>
            <p class="text-stone-600 mt-1">Skincare science, bridal artistry guides, and academy updates.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ route('blog.index') }}" class="px-3 py-1.5 rounded-full border {{ !request('category') ? 'bg-stone-950 text-amber-400 border border-amber-500/30 border-stone-950' : 'bg-white border-stone-200' }}">All</a>
            @foreach($categories as $cat)
                <a href="{{ route('blog.index', ['category' => $cat]) }}" class="px-3 py-1.5 rounded-full border {{ request('category') === $cat ? 'bg-stone-950 text-amber-400 border border-amber-500/30 border-stone-950' : 'bg-white border-stone-200' }}">{{ $cat }}</a>
            @endforeach
        </div>
    </div>

    <div class="grid md:grid-cols-3 gap-6">
        @foreach($posts as $post)
            <article class="bg-white rounded-2xl border border-stone-200 p-6 flex flex-col">
                <span class="text-xs font-semibold text-amber-700 uppercase">{{ $post->category_name }}</span>
                <h2 class="font-serif text-xl font-bold mt-2">{{ $post->title }}</h2>
                <p class="text-sm text-stone-600 mt-2 flex-1">{{ $post->excerpt }}</p>
                <div class="mt-4 pt-3 border-t border-stone-100 flex items-center justify-between text-xs text-stone-500">
                    <span>{{ $post->author_name }}</span>
                    <a href="{{ route('blog.show', $post->slug) }}" class="text-amber-700 font-semibold hover:underline">Read Article &rarr;</a>
                </div>
            </article>
        @endforeach
    </div>

    <div class="mt-8">{{ $posts->links() }}</div>
</div>
@endsection
