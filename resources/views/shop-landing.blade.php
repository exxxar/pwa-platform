@php
    $tenant = \Illuminate\Support\Facades\Session::get('tenant');
    $tenantData = is_array($tenant) ? $tenant : ($tenant ? $tenant->toArray() : []);
    $seo = data_get($tenantData, 'settings.seo', []);
    $tenantName = data_get($tenantData, 'name', config('app.name'));
@endphp
    <!DOCTYPE html>
<html lang="{{ data_get($seo, 'meta.language', 'ru') }}">
<head>
    <meta charset="{{ data_get($seo, 'meta.charset', 'UTF-8') }}">
    <meta name="viewport" content="{{ data_get($seo, 'meta.viewport', 'width=device-width, initial-scale=1.0') }}">
    <meta name="theme-color" content="{{ data_get($seo, 'images.theme_color', '#f6f7f6') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ data_get($seo, 'meta.title', $tenantName) }}</title>

    @if(data_get($seo, 'meta.description'))
        <meta name="description" content="{{ data_get($seo, 'meta.description') }}">
    @endif
    @if(data_get($seo, 'meta.keywords'))
        <meta name="keywords" content="{{ data_get($seo, 'meta.keywords') }}">
    @endif
    <meta name="robots" content="{{ data_get($seo, 'meta.robots', 'index, follow') }}">

    <link rel="canonical" href="{{ data_get($seo, 'meta.canonical', url()->current()) }}">
    @if(data_get($seo, 'meta.author'))
        <meta name="author" content="{{ data_get($seo, 'meta.author') }}">
    @endif

    <link rel="icon" href="{{ data_get($seo, 'images.favicon', '/favicon.ico') }}" type="image/x-icon">
    @if(data_get($seo, 'images.apple_touch_icon'))
        <link rel="apple-touch-icon" href="{{ data_get($seo, 'images.apple_touch_icon') }}">
    @endif

    @php
        $ogTitle = data_get($seo, 'og.title', data_get($seo, 'meta.title', $tenantName));
        $ogDescription = data_get($seo, 'og.description', data_get($seo, 'meta.description'));
        $ogImage = data_get($seo, 'og.image');
    @endphp
    <meta property="og:title" content="{{ $ogTitle }}">
    @if($ogDescription)
        <meta property="og:description" content="{{ $ogDescription }}">
    @endif
    <meta property="og:type" content="{{ data_get($seo, 'og.type', 'website') }}">
    <meta property="og:url" content="{{ data_get($seo, 'og.url', url()->current()) }}">
    <meta property="og:locale" content="{{ data_get($seo, 'og.locale', 'ru_RU') }}">
    @if(data_get($seo, 'og.site_name'))
        <meta property="og:site_name" content="{{ data_get($seo, 'og.site_name') }}">
    @endif
    @if($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        @if(data_get($seo, 'og.image_width'))
            <meta property="og:image:width" content="{{ data_get($seo, 'og.image_width') }}">
        @endif
        @if(data_get($seo, 'og.image_height'))
            <meta property="og:image:height" content="{{ data_get($seo, 'og.image_height') }}">
        @endif
    @endif

    @if(data_get($seo, 'twitter.card'))
        <meta name="twitter:card" content="{{ data_get($seo, 'twitter.card') }}">
    @endif
    @if(data_get($seo, 'twitter.title'))
        <meta name="twitter:title" content="{{ data_get($seo, 'twitter.title') }}">
    @endif
    @if(data_get($seo, 'twitter.description'))
        <meta name="twitter:description" content="{{ data_get($seo, 'twitter.description') }}">
    @endif
    @if(data_get($seo, 'twitter.image'))
        <meta name="twitter:image" content="{{ data_get($seo, 'twitter.image') }}">
    @endif
    @if(data_get($seo, 'twitter.site'))
        <meta name="twitter:site" content="{{ data_get($seo, 'twitter.site') }}">
    @endif

    @if(is_array(data_get($seo, 'advanced.hreflang')))
        @foreach(data_get($seo, 'advanced.hreflang') as $lang => $alternateUrl)
            <link rel="alternate" hreflang="{{ $lang }}" href="{{ $alternateUrl }}">
        @endforeach
    @endif
    @if(data_get($seo, 'advanced.noarchive'))
        <meta name="robots" content="noarchive">
    @endif
    @if(data_get($seo, 'advanced.notranslate'))
        <meta name="google" content="notranslate">
    @endif

    @if(data_get($seo, 'schema'))
        <script type="application/ld+json">{!! json_encode(data_get($seo, 'schema'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}</script>
    @endif

    <link rel="manifest" href="/manifest.json">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
        window.Tenant = @json($tenantData);
        @if(auth('tenant')->user())
            window.TenantUser = @json(auth('tenant')->user()->load(['roles.permissions']));
        @else
            window.TenantUser = null;
        @endif
    </script>

    @routes
    @vite([
    'resources/js/MobileClient/app.js',
    'resources/css/MobileClient/app.css',
    "resources/js/MobileClient/Pages/{$page['component']}.vue"
    ])
    @inertiaHead
</head>
<body class="forma-public-root">
@inertia
</body>
</html>
