<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50 text-neutral-900 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'FlipAI - Digital Publishing & Interactive eBook Platform' }}</title>
    <meta name="description" content="{{ $metaDescription ?? 'Publish, read, and explore online publications with authentic page-turning flipbooks and learning activities.' }}">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-full flex flex-col bg-[#F8F9FA] text-[#171717]">
    <!-- Professional Light Header Navigation -->
    <header class="sticky top-0 z-40 w-full border-b border-gray-200/90 bg-white/95 backdrop-blur-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                    <div class="w-8 h-8 rounded-lg bg-blue-700 flex items-center justify-center text-white shadow-sm">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                        </svg>
                    </div>
                    <span class="font-bold text-lg tracking-tight text-gray-950">Flip<span class="text-blue-700">AI</span></span>
                </a>

                <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-gray-600">
                    <a href="{{ route('home') }}" class="hover:text-gray-950 transition-colors {{ request()->routeIs('home') ? 'text-blue-700 font-semibold' : '' }}">Explore</a>
                    <a href="{{ route('home') }}#catalog" class="hover:text-gray-950 transition-colors">Library</a>
                    <a href="{{ route('home') }}#features" class="hover:text-gray-950 transition-colors">Features</a>
                </nav>
            </div>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-sm font-medium text-gray-700 hover:text-gray-950 hover:bg-gray-100 transition-colors">
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('dashboard.books.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium shadow-sm transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Upload PDF</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-lg text-gray-600 hover:text-gray-950 text-sm font-medium transition-colors">
                        Sign In
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center gap-1 px-4 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium shadow-sm transition-colors">
                        <span>Creator Access</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Clean Flash Alerts -->
    @if (session('success'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between text-sm">
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if (session('warning'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="p-3.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 flex items-center justify-between text-sm">
                <span>{{ session('warning') }}</span>
            </div>
        </div>
    @endif

    <!-- Main Content -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Clean Editorial Footer -->
    <footer class="mt-auto border-t border-gray-200 bg-white py-8 text-gray-500 text-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2">
                <span class="font-semibold text-gray-800">FlipAI</span>
                <span>•</span>
                <span class="text-xs text-gray-500">Digital Publishing & Interactive Learning Platform</span>
            </div>

            <div class="flex items-center gap-6 text-xs text-gray-500">
                <a href="{{ route('home') }}" class="hover:text-gray-800 transition-colors">Publications Library</a>
                <a href="{{ route('login') }}" class="hover:text-gray-800 transition-colors">Creator Studio</a>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
