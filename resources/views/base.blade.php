<!DOCTYPE html>
@php
    $cspNonceAttribute = isset($cspNonce) ? sprintf(' nonce="%s"', e($cspNonce)) : '';

    $accentColor = koel_branding('accent_color');
    $accentColorIsHex = is_string($accentColor) && preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $accentColor) === 1;
    $accentStyleAttribute = $accentColorIsHex ? sprintf(' style="--color-highlight: %s; --color-highlight-fg: %s"', e($accentColor), koel_readable_text_color($accentColor)) : '';
@endphp
<html lang="{{ app()->getLocale() }}"{!! $accentStyleAttribute !!}>
<head>
    <title>{{ seo_title($__env->yieldContent('title')) }}</title>

    {!! seo_head() !!}
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="mobile-web-app-capable" content="yes">

    <meta name="theme-color" content="{{ koel_branding('accent_color') ?: '#111111' }}">
    <meta name="msapplication-navbutton-color" content="{{ koel_branding('accent_color') ?: '#111111' }}">

    <link rel="stylesheet" href="{{ static_url('css/layer-order.css') }}">

    <link rel="manifest" crossorigin="use-credentials" href="@yield('manifest', route('manifest'))" />
    <meta name="msapplication-config" content="{{ static_url('browserconfig.xml') }}" />
    <link rel="icon" type="image/x-icon" href="{{ koel_branding('favicon') ?? koel_branding('logo') ?? static_url('img/favicon.ico') }}" />
    <link rel="icon" href="{{ koel_branding('favicon') ?? koel_branding('logo') ?? static_url('img/icon.png') }}">
    <link rel="apple-touch-icon" href="{{ koel_branding('logo') ?? koel_branding('favicon') ?? static_url('img/icon.png') }}">

    <script{!! $cspNonceAttribute !!}>
        // Work around for "global is not defined" error with local-storage.js
        window.global = window
    </script>

    @stack('head')
</head>
<body class="text-k-fg-70">
<div id="app"></div>

<script{!! $cspNonceAttribute !!}>
    @php
        $koelGlobals = [
            'base_url' => base_url(),
            'build' => koel_build_id(),
            'clean_urls' => (bool) config('koel.clean_urls.enabled'),
            'is_demo' => config('koel.misc.demo'),
            'allow_anonymous' => (bool) config('koel.misc.allow_anonymous'),
            'locale' => app()->getLocale(),
            'pusher' => [
                'app_key' => config('broadcasting.connections.pusher.key'),
                'app_cluster' => config('broadcasting.connections.pusher.options.cluster'),
            ],
            'reverb' => config('broadcasting.default') === 'reverb' ? [
                'app_key' => config('broadcasting.connections.reverb.key'),
                'host' => config('broadcasting.connections.reverb.options.host'),
                'port' => (int) config('broadcasting.connections.reverb.options.port'),
                'tls' => config('broadcasting.connections.reverb.options.useTLS'),
            ] : null,
            'branding' => koel_branding()->toArray(),
            'gravatar' => [
                'url' => config('services.gravatar.url'),
                'default' => config('services.gravatar.default'),
            ],
        ];
    @endphp
    window.KOEL = @json($koelGlobals);
</script>

@stack('scripts')
</body>
</html>
