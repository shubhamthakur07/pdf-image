<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        @php
            $seoTitle = $page['props']['seo']['title'] ?? 'SignVault PDF — Private All-in-One PDF & E-Signature Suite';
            $seoDescription = $page['props']['seo']['description'] ?? 'Free, privacy-first PDF editor, e-signature, merger, splitter, compressor, and OCR toolset running 100% in your browser.';
            $canonicalUrl = $page['props']['canonicalUrl'] ?? url()->current();
            $ogType = $page['props']['seo']['og_type'] ?? 'website';
            $jsonLdItems = $page['props']['jsonLd'] ?? [];
        @endphp
        <title inertia>{{ $seoTitle }}</title>
        <meta head-key="description" name="description" inertia="description" content="{{ $seoDescription }}" />
        <link head-key="canonical" rel="canonical" inertia="canonical" href="{{ $canonicalUrl }}" />
        <meta head-key="og:type" property="og:type" inertia="og:type" content="{{ $ogType }}" />
        <meta head-key="og:title" property="og:title" inertia="og:title" content="{{ $seoTitle }}" />
        <meta head-key="og:description" property="og:description" inertia="og:description" content="{{ $seoDescription }}" />
        <meta head-key="og:url" property="og:url" inertia="og:url" content="{{ $canonicalUrl }}" />

        @foreach($jsonLdItems as $idx => $schema)
            <script inertia="json-ld-{{ $idx }}" type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endforeach

        <!-- Editorial Fonts & Cursive Signature Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=Caveat:wght@600&family=Dancing+Script:wght@600;700&family=Great+Vibes&family=JetBrains+Mono:wght@400;600&family=Pacifico&family=Sacramento&family=Source+Sans+3:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Source+Serif+4:ital,opsz,wght@0,8..60,500;0,8..60,600;0,8..60,700;1,8..60,400&display=swap"
            rel="stylesheet"
        />

        @if(config('ads.enabled') && config('ads.adsense_client'))
            <script
                async
                src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ config('ads.adsense_client') }}"
                crossorigin="anonymous"
            ></script>
        @endif

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="min-h-screen bg-[#F8F9FA] font-sans text-base text-[#1A1D21] antialiased selection:bg-[#0F6E56]/15 selection:text-[#0F6E56]">
        @inertia
    </body>
</html>
