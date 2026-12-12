@extends('layouts.app')

@section('title', ($page->meta_title ?: $page->title) . ' — RDH Academy')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <h1 class="font-serif text-3xl font-bold mb-6">{{ $page->title }}</h1>
    <div class="bg-white rounded-2xl border border-stone-200 p-8 text-stone-700 leading-relaxed whitespace-pre-line">
        {{ $page->content }}
    </div>
</div>
@endsection
