<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title inertia>{{ $page['props']['seo']['title'] ?? 'SignVault PDF — Private All-in-One PDF & E-Signature Suite' }}</title>
        <meta name="description" inertia content="{{ $page['props']['seo']['description'] ?? 'Free, privacy-first PDF editor, e-signature, merger, splitter, compressor, and OCR toolset running 100% in your browser.' }}" />
        <meta property="og:type" content="website" />
        <meta property="og:title" inertia content="{{ $page['props']['seo']['title'] ?? 'SignVault PDF — Private All-in-One PDF & E-Signature Suite' }}" />
        <meta property="og:description" inertia content="{{ $page['props']['seo']['description'] ?? 'Process, edit, convert, and e-sign PDFs securely in your browser with zero file uploads.' }}" />

        <!-- UI & Cursive Signature Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=Caveat:wght@600&family=Dancing+Script:wght@600;700&family=Great+Vibes&family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&family=Merriweather:wght@400;700&family=Pacifico&family=Playfair+Display:wght@600;700&family=Sacramento&display=swap"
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
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-900">
        @inertia
    </body>
</html>
