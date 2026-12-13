@php
    $type = $sec['type'] ?? '';
    $bg = $sec['bg_style'] ?? 'ivory';
    $wrapClass = match ($bg) {
        'champagne' => 'bg-[#F0E5D1] text-[#2B2118]',
        'espresso' => 'bg-[#2B2118] text-[#F3E8D4]',
        'marble' => 'rdh-marble-bg text-[#2B2118]',
        default => 'bg-[#FBF7F0] text-[#2B2118]',
    };
    $muteClass = $bg === 'espresso' ? 'text-[#CDBB9C]' : 'text-[#7B6B58]';
    $goldText = $bg === 'espresso' ? 'text-[#DCC38B]' : 'text-[#A8844A]';
    $cardClass = $bg === 'espresso' ? 'bg-[#3A2D21] border-[#A8844A]/35' : 'bg-[#FFFDF9] border-[#E3D2B4]';
@endphp

@if($type === 'custom_text')
    <section class="{{ $wrapClass }} py-16 sm:py-20">
        <div class="max-w-4xl mx-auto px-6 text-center space-y-4">
            @if(!empty($sec['eyebrow']))
                <span class="text-[11px] font-medium tracking-[0.22em] uppercase {{ $goldText }} block">{{ $sec['eyebrow'] }}</span>
            @endif
            @if(!empty($sec['heading']))
                <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium leading-tight">{{ $sec['heading'] }}</h2>
            @endif
            @if(!empty($sec['body']))
                <div class="{{ $muteClass }} text-base leading-relaxed whitespace-pre-line">{{ $sec['body'] }}</div>
            @endif
            @if(!empty($sec['cta_text']) && !empty($sec['cta_url']))
                <div class="pt-3">
                    <a href="{{ $sec['cta_url'] }}" class="rdh-btn-gold">{{ $sec['cta_text'] }}</a>
                </div>
            @endif
        </div>
    </section>

@elseif($type === 'custom_image_text')
    @php($imgLeft = ($sec['image_position'] ?? 'left') === 'left')
    <section class="{{ $wrapClass }} py-16 sm:py-20">
        <div class="max-w-6xl mx-auto px-6 grid md:grid-cols-12 gap-10 items-center">
            <div class="md:col-span-6 {{ $imgLeft ? '' : 'md:order-2' }}">
                @if(!empty($sec['image']))
                    <div class="overflow-hidden rounded-2xl border border-[#E3D2B4] shadow-sm aspect-[4/3]">
                        <img src="{{ $sec['image'] }}" alt="{{ $sec['heading'] ?? 'Section Image' }}" class="w-full h-full object-cover">
                    </div>
                @endif
            </div>
            <div class="md:col-span-6 space-y-4 {{ $imgLeft ? '' : 'md:order-1' }}">
                @if(!empty($sec['eyebrow']))
                    <span class="text-[11px] font-medium tracking-[0.22em] uppercase {{ $goldText }} block">{{ $sec['eyebrow'] }}</span>
                @endif
                @if(!empty($sec['heading']))
                    <h2 class="font-serif text-[clamp(28px,3.8vw,44px)] font-medium leading-tight">{{ $sec['heading'] }}</h2>
                @endif
                @if(!empty($sec['body']))
                    <div class="{{ $muteClass }} text-sm sm:text-base leading-relaxed whitespace-pre-line">{{ $sec['body'] }}</div>
                @endif
                @if(!empty($sec['cta_text']) && !empty($sec['cta_url']))
                    <div class="pt-2">
                        <a href="{{ $sec['cta_url'] }}" class="rdh-btn-gold">{{ $sec['cta_text'] }}</a>
                    </div>
                @endif
            </div>
        </div>
    </section>

@elseif($type === 'custom_video')
    @php
        $videoUrl = trim((string) ($sec['video_url'] ?? ''));
        $embedUrl = null;
        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/)([A-Za-z0-9_-]{6,})~', $videoUrl, $m)) {
            $embedUrl = 'https://www.youtube.com/embed/' . $m[1];
        } elseif (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $videoUrl, $m)) {
            $embedUrl = 'https://player.vimeo.com/video/' . $m[1];
        }
    @endphp
    <section class="{{ $wrapClass }} py-16 sm:py-20">
        <div class="max-w-5xl mx-auto px-6 space-y-8 text-center">
            @if(!empty($sec['heading']) || !empty($sec['subtitle']))
                <div class="space-y-2">
                    @if(!empty($sec['eyebrow']))
                        <span class="text-[11px] font-medium tracking-[0.22em] uppercase {{ $goldText }} block">{{ $sec['eyebrow'] }}</span>
                    @endif
                    @if(!empty($sec['heading']))
                        <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium">{{ $sec['heading'] }}</h2>
                    @endif
                    @if(!empty($sec['subtitle']))
                        <p class="{{ $muteClass }} max-w-2xl mx-auto text-sm sm:text-base">{{ $sec['subtitle'] }}</p>
                    @endif
                </div>
            @endif

            @if($videoUrl !== '')
                <div class="aspect-video w-full overflow-hidden rounded-2xl border border-[#E3D2B4] bg-black shadow-lg">
                    @if($embedUrl)
                        <iframe src="{{ $embedUrl }}" class="w-full h-full" frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    @else
                        <video src="{{ $videoUrl }}" controls playsinline class="w-full h-full object-contain"></video>
                    @endif
                </div>
            @endif
        </div>
    </section>

@elseif($type === 'custom_gallery')
    @php
        $images = collect($sec['images'] ?? [])->filter()->values();
        $cols = ($sec['columns'] ?? '3') === '2' ? 'md:grid-cols-2' : 'md:grid-cols-3';
    @endphp
    <section class="{{ $wrapClass }} py-16 sm:py-20">
        <div class="max-w-6xl mx-auto px-6 space-y-10">
            @if(!empty($sec['heading']) || !empty($sec['subtitle']))
                <div class="rdh-section-title text-center">
                    @if(!empty($sec['heading']))
                        <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium">{{ $sec['heading'] }}</h2>
                    @endif
                    @if(!empty($sec['subtitle']))
                        <p class="{{ $muteClass }} mt-2 max-w-xl mx-auto text-sm">{{ $sec['subtitle'] }}</p>
                    @endif
                </div>
            @endif
            @if($images->isNotEmpty())
                <div class="grid sm:grid-cols-2 {{ $cols }} gap-6">
                    @foreach($images as $imgUrl)
                        <div class="overflow-hidden rounded-2xl border {{ $cardClass }} aspect-[4/3]">
                            <img src="{{ $imgUrl }}" alt="Gallery image" class="w-full h-full object-cover hover:scale-105 transition duration-500">
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

@elseif($type === 'custom_cta')
    <section class="{{ $wrapClass }} py-14">
        <div class="max-w-6xl mx-auto px-6">
            <div class="border {{ $cardClass }} p-8 sm:p-12 flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="space-y-2 text-center md:text-left">
                    @if(!empty($sec['heading']))
                        <h2 class="font-serif text-[clamp(26px,3.5vw,38px)] font-medium">{{ $sec['heading'] }}</h2>
                    @endif
                    @if(!empty($sec['subtitle']))
                        <p class="{{ $muteClass }} text-sm max-w-xl">{{ $sec['subtitle'] }}</p>
                    @endif
                </div>
                @if(!empty($sec['cta_text']) && !empty($sec['cta_url']))
                    <a href="{{ $sec['cta_url'] }}" class="rdh-btn-gold shrink-0">{{ $sec['cta_text'] }}</a>
                @endif
            </div>
        </div>
    </section>

@elseif($type === 'custom_divider')
    <div class="{{ $wrapClass }} py-8">
        <div class="max-w-5xl mx-auto px-6">
            <div class="h-px bg-[#E3D2B4] w-full"></div>
        </div>
    </div>
@endif
