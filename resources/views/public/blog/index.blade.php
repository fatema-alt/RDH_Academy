@extends('layouts.app')

@section('title', __('Beauty Journal & Blog — RDH Academy'))

@section('content')
@php($sectionsToRender = $pageSections ?? app(\App\Services\LandingPageBuilderService::class)->blogDefaultSections())

@foreach($sectionsToRender as $sec)
    @if(!($sec['enabled'] ?? true))
        @continue
    @endif

    @if($sec['type'] === 'page_hero')
        <section class="rdh-hero-bg border-b border-[#E3D2B4] py-14 text-center">
            <div class="max-w-4xl mx-auto px-6">
                @if(!empty($sec['eyebrow']))
                    <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ __($sec['eyebrow']) }}</span>
                @endif
                <h1 class="font-editorial font-serif text-[clamp(34px,5vw,54px)] font-semibold text-[#2B2118]">{{ __($sec['heading'] ?? 'RDH Beauty Journal') }}</h1>
                @if(!empty($sec['subtitle']))
                    <p class="text-[#7B6B58] mt-2">{{ __($sec['subtitle']) }}</p>
                @endif
            </div>
        </section>

    @elseif($sec['type'] === 'blog_grid')
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex flex-wrap justify-center gap-2.5 text-xs tracking-[0.12em] uppercase mb-10">
                <a href="{{ route('blog.index') }}"
                   class="px-5 py-2 rounded-full border transition {{ !request('category') ? 'bg-[#2B2118] text-[#DCC38B] border-[#2B2118]' : 'bg-[#FFFDF9] text-[#2B2118] border-[#E3D2B4] hover:border-[#2B2118]' }}">{{ __('All') }}</a>
                @foreach($categories as $cat)
                    <a href="{{ route('blog.index', ['category' => $cat]) }}"
                       class="px-5 py-2 rounded-full border transition {{ request('category') === $cat ? 'bg-[#2B2118] text-[#DCC38B] border-[#2B2118]' : 'bg-[#FFFDF9] text-[#2B2118] border-[#E3D2B4] hover:border-[#2B2118]' }}">{{ $cat }}</a>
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
                            <a href="{{ route('blog.show', $post->slug) }}" class="text-[#A8844A] font-medium tracking-[0.1em] uppercase hover:underline">{{ __('Read Article') }} &rarr;</a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-10">{{ $posts->links() }}</div>
        </div>

    @else
        @include('partials.builder-custom-section', ['sec' => $sec])
    @endif
@endforeach
@endsection
