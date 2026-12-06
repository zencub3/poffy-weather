<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#faf7f0">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Cagayan weather quiz') | Poffy</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
        <div class="shell header-inner">
            <a href="{{ route('home') }}" class="brand">
                <span class="brand-mark"><x-weather-icon name="paw" /></span>
                Poffy<span class="brand-dot" aria-hidden="true">.</span>
            </a>
            <nav class="site-nav" aria-label="Main navigation">
                <a href="{{ route('home') }}#play">Play</a>
                <a href="{{ route('home') }}#ranks">Cat ranks</a>
            </nav>
        </div>
    </header>

    <main id="main-content" class="shell page">
        @yield('content')
    </main>

    <footer class="shell site-footer">
        <div class="footer-brand"><span class="brand-mark"><x-weather-icon name="paw" /></span> Poffy.</div>
        <p>Weather estimates for learning. For emergency decisions, follow <a href="https://www.pagasa.dost.gov.ph/weather" target="_blank" rel="noopener noreferrer">PAGASA</a> and your local disaster advisories.</p>
    </footer>
</body>
</html>
