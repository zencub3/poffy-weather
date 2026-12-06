<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#faf7f0"><meta name="color-scheme" content="light">
    <title>@yield('title', 'Weather preparedness') | Poffy</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
        <div class="shell header-inner">
            <a href="{{ route('home') }}" class="brand">
                <span class="brand-mark" aria-hidden="true"><x-weather-icon name="paw" /></span>
                Poffy
            </a>
            <span class="version">Cagayan · Daily weather club</span>
        </div>
    </header>

    <main id="main-content" class="shell page">
        @yield('content')
    </main>

    <footer class="shell site-footer">
        <strong>Educational prototype</strong>
        <p>Historical weather estimates from Open-Meteo cannot confirm flooding, cyclone classification, or local impacts. During an emergency, follow official weather and local disaster advisories.</p>
    </footer>
</body>
</html>
