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
    $borderLine = $bg === 'espresso' ? 'border-[#A8844A]/30' : 'border-[#E3D2B4]';
    $resolvedSectionId = !empty($sectionId)
        ? $sectionId
        : (!empty($sec['anchor_id']) ? ltrim(trim((string) $sec['anchor_id']), '#') : ($sec['id'] ?? null));
@endphp

@if($type === 'custom_text')
    <section @if(!empty($resolvedSectionId)) id="{{ $resolvedSectionId }}" @endif class="{{ $wrapClass }} py-16 sm:py-20 scroll-mt-24">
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

@elseif($type === 'custom_heading')
    <section class="{{ $wrapClass }} py-12 sm:py-16">
        <div class="max-w-4xl mx-auto px-6 rdh-section-title text-center">
            @if(!empty($sec['eyebrow']))
                <span class="text-[11px] font-medium tracking-[0.22em] uppercase {{ $goldText }} block mb-2">{{ $sec['eyebrow'] }}</span>
            @endif
            <h2 class="font-serif text-[clamp(32px,4.4vw,52px)] font-medium">{{ $sec['heading'] ?? 'Section Title' }}</h2>
            @if(!empty($sec['subtitle']))
                <p class="{{ $muteClass }} mt-2.5 max-w-xl mx-auto">{{ $sec['subtitle'] }}</p>
            @endif
        </div>
    </section>

@elseif($type === 'custom_quote')
    <section @if(!empty($resolvedSectionId)) id="{{ $resolvedSectionId }}" @endif class="{{ $wrapClass }} py-16 sm:py-20 scroll-mt-24">
        <div class="max-w-3xl mx-auto px-6 text-center space-y-4">
            <blockquote class="font-script text-[clamp(30px,4.2vw,44px)] leading-snug {{ $goldText }}">
                {{ $sec['quote'] ?? '“Where talent becomes a timeless craft.”' }}
            </blockquote>
            @if(!empty($sec['author']))
                <div class="text-xs font-medium tracking-[0.18em] uppercase">{{ $sec['author'] }}</div>
            @endif
            @if(!empty($sec['role']))
                <div class="text-xs {{ $muteClass }}">{{ $sec['role'] }}</div>
            @endif
        </div>
    </section>

@elseif($type === 'custom_faq')
    @php $faqItems = collect($sec['items'] ?? [])->filter()->values(); @endphp
    <section @if(!empty($resolvedSectionId)) id="{{ $resolvedSectionId }}" @endif class="{{ $wrapClass }} py-16 sm:py-20 scroll-mt-24">
        <div class="max-w-4xl mx-auto px-6 space-y-6">
            @if(!empty($sec['heading']))
                <div class="rdh-section-title text-center">
                    <h2 class="font-serif text-[clamp(30px,4vw,44px)] font-medium">{{ $sec['heading'] }}</h2>
                </div>
            @endif
            <div class="divide-y {{ $borderLine }} border-t border-b {{ $borderLine }}">
                @foreach($faqItems as $line)
                    @php
                        $parts = explode('|', $line, 2);
                        $q = trim($parts[0] ?? '');
                        $a = trim($parts[1] ?? '');
                    @endphp
                    @if($q !== '')
                        <details class="rdh-faq-item py-4">
                            <summary class="cursor-pointer flex items-center justify-between gap-4 text-[17px] font-medium">
                                <span>{{ $q }}</span>
                            </summary>
                            @if($a !== '')
                                <p class="mt-2.5 {{ $muteClass }} text-[15px] leading-relaxed">{{ $a }}</p>
                            @endif
                        </details>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

@elseif($type === 'custom_image')
    @php
        $frame = $sec['frame_style'] ?? 'rounded';
        $frameClass = match ($frame) {
            'arch' => 'rounded-t-full rounded-b-[12px] max-w-md mx-auto aspect-[3/4]',
            'square' => 'rounded-none aspect-video',
            default => 'rounded-2xl aspect-[16/9]',
        };
    @endphp
    <section class="{{ $wrapClass }} py-14 sm:py-16">
        <div class="max-w-5xl mx-auto px-6 text-center space-y-4">
            @if(!empty($sec['image']))
                <div class="overflow-hidden border {{ $borderLine }} shadow-md {{ $frameClass }}">
                    <img src="{{ $sec['image'] }}" alt="{{ $sec['caption'] ?? 'RDH Image' }}" class="w-full h-full object-cover">
                </div>
            @endif
            @if(!empty($sec['caption']))
                <p class="text-xs tracking-[0.12em] uppercase {{ $muteClass }}">{{ $sec['caption'] }}</p>
            @endif
        </div>
    </section>

@elseif($type === 'custom_image_text')
    @php $imgLeft = ($sec['image_position'] ?? 'left') === 'left'; @endphp
    <section @if(!empty($resolvedSectionId)) id="{{ $resolvedSectionId }}" @endif class="{{ $wrapClass }} py-16 sm:py-20 scroll-mt-24">
        <div class="max-w-6xl mx-auto px-6 grid md:grid-cols-12 gap-10 items-center">
            <div class="md:col-span-6 {{ $imgLeft ? '' : 'md:order-2' }}">
                @if(!empty($sec['image']))
                    <div class="overflow-hidden rounded-2xl border {{ $borderLine }} shadow-sm aspect-[4/3]">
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
        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/|youtube\.com/embed/)([A-Za-z0-9_-]{6,})~', $videoUrl, $m)) {
            $embedUrl = 'https://www.youtube.com/embed/' . $m[1];
        } elseif (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $videoUrl, $m)) {
            $embedUrl = 'https://player.vimeo.com/video/' . $m[1];
        }
        $aspect = ($sec['aspect'] ?? '16:9') === '4:3' ? 'aspect-[4/3]' : 'aspect-video';
    @endphp
    <section @if(!empty($resolvedSectionId)) id="{{ $resolvedSectionId }}" @endif data-rdh-video-section="1" class="{{ $wrapClass }} py-16 sm:py-20 scroll-mt-24">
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
                <div class="{{ $aspect }} w-full overflow-hidden rounded-2xl border {{ $borderLine }} bg-black shadow-lg">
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
        $cols = match ($sec['columns'] ?? '3') {
            '2' => 'md:grid-cols-2',
            '4' => 'md:grid-cols-4',
            default => 'md:grid-cols-3',
        };
    @endphp
    <section @if(!empty($resolvedSectionId)) id="{{ $resolvedSectionId }}" @endif class="{{ $wrapClass }} py-16 sm:py-20 scroll-mt-24">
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

@elseif($type === 'custom_features')
    <section @if(!empty($resolvedSectionId)) id="{{ $resolvedSectionId }}" @endif class="{{ $wrapClass }} py-16 sm:py-20 scroll-mt-24">
        <div class="max-w-6xl mx-auto px-6 space-y-10">
            @if(!empty($sec['heading']))
                <div class="rdh-section-title text-center">
                    <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium">{{ $sec['heading'] }}</h2>
                </div>
            @endif
            <div class="grid md:grid-cols-3 gap-6">
                @foreach([1, 2, 3] as $n)
                    @if(!empty($sec["f{$n}_title"]))
                        <div class="border {{ $cardClass }} p-7 space-y-2.5">
                            <span class="font-serif text-2xl {{ $goldText }}">{{ sprintf('%02d', $n) }}</span>
                            <h3 class="font-serif text-2xl font-medium">{{ $sec["f{$n}_title"] }}</h3>
                            @if(!empty($sec["f{$n}_body"]))
                                <p class="text-sm {{ $muteClass }} leading-relaxed">{{ $sec["f{$n}_body"] }}</p>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

@elseif($type === 'custom_stats')
    <section class="{{ $wrapClass }} py-14">
        <div class="max-w-6xl mx-auto px-6 grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
            @foreach([1, 2, 3, 4] as $n)
                @if(!empty($sec["s{$n}_value"]))
                    <div class="border {{ $cardClass }} p-6">
                        <div class="font-serif text-3xl sm:text-4xl font-medium {{ $goldText }}">{{ $sec["s{$n}_value"] }}</div>
                        <div class="text-[11px] tracking-[0.16em] uppercase mt-1 {{ $muteClass }}">{{ $sec["s{$n}_label"] ?? '' }}</div>
                    </div>
                @endif
            @endforeach
        </div>
    </section>

@elseif($type === 'custom_testimonial')
    <section class="{{ $wrapClass }} py-16">
        <div class="max-w-3xl mx-auto px-6">
            <div class="border {{ $cardClass }} p-8 sm:p-10 text-center space-y-4">
                <div class="{{ $goldText }} text-sm">★★★★★</div>
                <blockquote class="font-serif italic text-2xl leading-relaxed">“{{ $sec['quote'] ?? '' }}”</blockquote>
                <div class="text-xs font-medium tracking-[0.16em] uppercase">{{ $sec['student_name'] ?? '' }}</div>
                @if(!empty($sec['course_title']))
                    <div class="text-xs {{ $muteClass }}">{{ $sec['course_title'] }}</div>
                @endif
            </div>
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

@elseif($type === 'custom_button')
    @php
        $align = match ($sec['align'] ?? 'center') {
            'left' => 'text-left',
            'right' => 'text-right',
            default => 'text-center',
        };
        $btnClass = ($sec['variant'] ?? 'gold') === 'outline' ? 'rdh-btn-outline' : 'rdh-btn-gold';
    @endphp
    <section class="{{ $wrapClass }} py-8">
        <div class="max-w-6xl mx-auto px-6 {{ $align }}">
            <a href="{{ $sec['cta_url'] ?? '/courses' }}" class="{{ $btnClass }}">{{ $sec['cta_text'] ?? 'Explore Courses' }}</a>
        </div>
    </section>

@elseif($type === 'custom_spacer')
    @php
        $h = match ($sec['size'] ?? 'md') {
            'sm' => 'h-8',
            'lg' => 'h-24',
            default => 'h-16',
        };
    @endphp
    <div class="{{ $wrapClass }} {{ $h }}"></div>

@elseif($type === 'custom_divider')
    <div class="{{ $wrapClass }} py-8">
        <div class="max-w-5xl mx-auto px-6">
            <div class="h-px bg-[#E3D2B4] w-full"></div>
        </div>
    </div>

@elseif($type === 'custom_floating_guide')
    @include('partials.floating-guide-popup', [
        'popupId' => 'rdh-fg-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($sec['id'] ?? uniqid())),
        'heading' => $sec['heading'] ?? 'কোর্স কিনবেন কীভাবে?',
        'body' => $sec['body'] ?? 'কীভাবে কোর্স কিনবেন এবং Student Portal-এর মাধ্যমে ক্লাস করবেন, তা জানতে আমাদের ভিডিও গাইডটি দেখুন।',
        'ctaText' => $sec['cta_text'] ?? 'ভিডিও গাইড দেখুন ↓',
        'ctaUrl' => $sec['cta_url'] ?? '#course-guide-video',
        'delayMs' => $sec['delay_ms'] ?? 2000,
        'position' => $sec['position'] ?? 'bottom-right',
        'bgStyle' => $bg,
    ])
@endif
