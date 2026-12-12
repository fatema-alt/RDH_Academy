@extends('layouts.app')

@section('title', 'Course Catalogue — RDH Academy')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-serif text-3xl font-bold">Course &amp; Service Catalogue</h1>
            <p class="text-stone-600 mt-1">Browse all courses or filter by Online, Offline, or Recorded category.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ route('courses.index') }}" class="px-4 py-2 rounded-full font-semibold border {{ !request('category') ? 'bg-stone-950 text-amber-400 border-stone-950' : 'bg-white text-stone-700 border-stone-200 hover:border-amber-400' }}">All Courses</a>
            @foreach($categories as $cat)
                <a href="{{ route('courses.index', array_merge(request()->except('page'), ['category' => $cat->slug])) }}"
                   class="px-4 py-2 rounded-full font-semibold border {{ request('category') === $cat->slug ? 'bg-stone-950 text-amber-400 border-stone-950' : 'bg-white text-stone-700 border-stone-200 hover:border-amber-400' }}">
                    {{ $cat->name }}
                </a>
            @endforeach
        </div>
    </div>

    <form method="GET" action="{{ route('courses.index') }}" class="bg-white p-4 rounded-2xl border border-stone-200 mb-8 grid sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search courses..." class="rounded-xl border border-stone-300 px-3 py-2 text-sm">
        <select name="category" onchange="this.form.submit()" class="rounded-xl border border-stone-300 px-3 py-2 text-sm">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->slug }}" @selected(request('category') === $cat->slug)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="type" class="rounded-xl border border-stone-300 px-3 py-2 text-sm">
            <option value="">All Course Types</option>
            @foreach($courseTypes as $type)
                <option value="{{ $type->slug }}" @selected(request('type') === $type->slug)>{{ $type->name }}</option>
            @endforeach
        </select>
        <select name="sort" class="rounded-xl border border-stone-300 px-3 py-2 text-sm">
            <option value="">Featured</option>
            <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: Low to High</option>
            <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: High to Low</option>
        </select>
        <button class="rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold text-sm px-4 py-2 hover:bg-stone-900">Apply Filters</button>
    </form>

    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($courses as $course)
            @include('partials.course-card', ['course' => $course])
        @empty
            <div class="col-span-full bg-white p-10 rounded-2xl border border-stone-200 text-center text-stone-500">
                No courses matched your filters.
            </div>
        @endforelse
    </div>

    <div class="mt-8">{{ $courses->links() }}</div>
</div>
@endsection
