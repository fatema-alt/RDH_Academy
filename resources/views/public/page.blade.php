@extends('layouts.app')

@section('title', ($page->meta_title ?: $page->title) . ' — RDH Academy')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <h1 class="font-serif text-[clamp(30px,4vw,44px)] font-medium text-[#2B2118] mb-6">{{ $page->title }}</h1>
    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-10 text-[#2B2118] leading-relaxed whitespace-pre-line">
        {{ $page->content }}
    </div>
</div>
@endsection
