<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Drivio - Car rental made easy')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700|manrope:500,600,700,800&display=swap" rel="stylesheet">
    @stack('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="storefront">
    <header class="site-header">
        <div class="container header-content">
            <a class="brand" href="{{ route('cars.index') }}"><span class="brand-mark">D</span> drivio<span class="brand-dot">.</span></a>
            <nav class="header-links" aria-label="Main navigation">
                <a href="{{ route('cars.index') }}#plan-tour">Plan a tour</a>
                <a href="{{ route('cars.index') }}#fleet">Our cars</a>
                <a href="{{ route('cars.index') }}#how-it-works">How it works</a>
            </nav>
            <a class="header-cta" href="{{ route('cars.index') }}#fleet">Find a car <span aria-hidden="true">&rarr;</span></a>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-content">
            <a class="brand footer-brand" href="{{ route('cars.index') }}"><span class="brand-mark">D</span> drivio<span class="brand-dot">.</span></a>
            <p>Good cars. Great journeys. Your next drive starts here.</p>
            <span>&copy; {{ date('Y') }} Drivio Car Rental</span>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
