<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'FlipAI - Digital Publishing & Interactive eBook Platform' }}</title>
    <meta name="description" content="{{ $metaDescription ?? 'Publish, read, and explore online publications with authentic page-turning flipbooks and learning activities.' }}">

    <script>
        (function () {
            var key = 'flipai-theme';
            try {
                var stored = localStorage.getItem(key);
                if (stored === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=newsreader:400,500,600,700|instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-full flex flex-col bg-surface text-ink">
    <!-- Library Header -->
    <header class="sticky top-0 z-40 w-full border-b border-line bg-surface/95 backdrop-blur-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-8 min-w-0">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0 group">
                    <span class="w-8 h-8 rounded-sm bg-accent text-accent-ink flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                        </svg>
                    </span>
                    <span class="font-display font-bold text-lg tracking-tight text-ink">FlipAI</span>
                </a>

                @if (request()->routeIs('home'))
                    <nav class="hidden md:flex items-center gap-6" aria-label="Primary">
                        <a href="#catalog" class="nav-link">Library</a>
                        <a href="#features" class="nav-link">How it works</a>
                        <a href="{{ route('home') }}#catalog" class="nav-link">Explore</a>
                    </nav>
                @endif
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button" id="theme-toggle" class="p-2 rounded-md text-muted hover:text-ink hover:bg-sunken transition-colors" aria-label="Switch to dark theme" aria-pressed="false" title="Toggle theme">
                    <svg class="w-4 h-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                    <svg class="w-4 h-4 hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
                    </svg>
                </button>

                @auth
                    <a href="{{ route('dashboard.index') }}" class="btn btn-ghost btn-md hidden sm:inline-flex">Dashboard</a>
                    <a href="{{ route('dashboard.books.create') }}" class="btn btn-primary btn-md">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Upload PDF</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-md hidden sm:inline-flex">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-md">Creator access</a>
                @endauth
            </div>
        </div>

        @if (request()->routeIs('home'))
            <nav class="md:hidden border-t border-line overflow-x-auto" aria-label="Primary mobile">
                <div class="max-w-7xl mx-auto px-4 flex items-center gap-6 h-11 text-sm whitespace-nowrap">
                    <a href="#catalog" class="nav-link">Library</a>
                    <a href="#features" class="nav-link">How it works</a>
                    <a href="{{ route('home') }}#catalog" class="nav-link">Explore</a>
                </div>
            </nav>
        @endif
    </header>

    <!-- Flash Alerts -->
    @if (session('success'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            <div class="p-3.5 rounded-md border border-ok/30 bg-ok/10 text-sm text-ink flex items-center justify-between gap-4">
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if (session('warning'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            <div class="p-3.5 rounded-md border border-warn/30 bg-warn/10 text-sm text-ink flex items-center justify-between gap-4">
                <span>{{ session('warning') }}</span>
            </div>
        </div>
    @endif

    <!-- Main Content -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="mt-auto border-t border-line bg-surface py-8 text-sm text-muted">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="font-display font-bold text-ink">FlipAI</span>
                <span class="text-line-strong" aria-hidden="true">/</span>
                <span class="text-xs">Digital publishing &amp; interactive learning</span>
            </div>

            <div class="flex items-center gap-6 text-xs">
                <a href="{{ route('home') }}" class="hover:text-ink transition-colors">Publications library</a>
                @auth
                    <a href="{{ route('dashboard.index') }}" class="hover:text-ink transition-colors">Creator studio</a>
                @else
                    <a href="{{ route('login') }}" class="hover:text-ink transition-colors">Creator studio</a>
                @endauth
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var root = document.documentElement;
            var button = document.getElementById('theme-toggle');
            if (!button) return;

            function sync() {
                var dark = root.classList.contains('dark');
                button.setAttribute('aria-pressed', dark ? 'true' : 'false');
                button.setAttribute('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
            }

            sync();

            button.addEventListener('click', function () {
                root.classList.toggle('dark');
                try {
                    localStorage.setItem('flipai-theme', root.classList.contains('dark') ? 'dark' : 'light');
                } catch (e) {}
                sync();
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
