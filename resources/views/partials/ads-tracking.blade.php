@php
    $metaPixelId = \App\Models\Setting::getValue('meta_pixel_id');
    $ga4Id = \App\Models\Setting::getValue('ga4_id');
    $gtmId = \App\Models\Setting::getValue('gtm_id');
    $stapeServerUrl = \App\Models\Setting::getValue('stape_server_url');
    $tiktokPixelId = \App\Models\Setting::getValue('tiktok_pixel_id');
    $flashedDataLayerEvents = session('datalayer_events', []);
@endphp

<script>
window.dataLayer = window.dataLayer || [];
window.dataLayer.push({
    event: 'page_view',
    event_id: 'rdh_' + Math.random().toString(36).slice(2) + '_' + Date.now(),
    event_time: Math.round(Date.now() / 1000)
});
</script>
@stack('datalayer')
@if(!empty($flashedDataLayerEvents))
<script>
@foreach($flashedDataLayerEvents as $dlEvent)
window.dataLayer.push({ ecommerce: null });
window.dataLayer.push(@json($dlEvent));
@endforeach
</script>
@endif

@if($gtmId)
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'{{ $stapeServerUrl ? rtrim($stapeServerUrl, "/") : "https://www.googletagmanager.com" }}/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','{{ $gtmId }}');</script>
@endif

@if($ga4Id)
<!-- Google Analytics 4 / Google Ads -->
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  @if($stapeServerUrl)
  gtag('config', '{{ $ga4Id }}', { server_container_url: '{{ rtrim($stapeServerUrl, "/") }}', first_party_collection: true });
  @else
  gtag('config', '{{ $ga4Id }}');
  @endif
</script>
@endif

@if($metaPixelId)
<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{{ $metaPixelId }}');
fbq('track', 'PageView');
</script>
@endif

@if($tiktokPixelId)
<!-- TikTok Pixel Code -->
<script>
!function (w, d, t) {
  w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
  ttq.load('{{ $tiktokPixelId }}');
  ttq.page();
}(window, document, 'ttq');
</script>
@endif

<script>
window.rdhTrackEvent = function(eventName, params) {
    params = params || {};
    window.dataLayer = window.dataLayer || [];
    if (params.ecommerce) {
        window.dataLayer.push({ ecommerce: null });
    }
    window.dataLayer.push(Object.assign({
        event: eventName,
        event_id: params.event_id || ('rdh_' + Math.random().toString(36).slice(2) + '_' + Date.now()),
        event_time: params.event_time || Math.round(Date.now() / 1000)
    }, params));
    if (typeof fbq === 'function') {
        fbq('track', eventName, params);
    }
    if (typeof gtag === 'function') {
        gtag('event', eventName, params);
    }
    if (typeof ttq !== 'undefined' && typeof ttq.track === 'function') {
        ttq.track(eventName, params);
    }
};
</script>
