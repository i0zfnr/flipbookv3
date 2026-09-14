@extends('layouts.app')

@section('content')
<div class="space-y-16 pb-24">
    <!-- Editorial Hero Section -->
    <section class="border-b border-gray-200/80 bg-white pt-12 pb-16 lg:pt-16 lg:pb-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <!-- Left: Headline & Actions -->
                <div class="lg:col-span-6 space-y-6">
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold tracking-tight text-gray-900 leading-[1.15]">
                        Turn PDFs into interactive publications.
                    </h1>

                    <p class="text-base sm:text-lg text-gray-600 leading-relaxed max-w-xl">
                        Upload a PDF and publish it as a realistic online flipbook. Enhance the publication with quizzes, learning activities, and related educational content when needed.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="#catalog" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-medium text-sm shadow-sm transition-colors">
                            <span>Explore Publications</span>
                        </a>

                        <a href="{{ route('dashboard.books.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-800 font-medium text-sm border border-gray-200 transition-colors">
                            <span>Creator Access</span>
                        </a>
                    </div>

                    <div class="pt-6 border-t border-gray-100 grid grid-cols-3 gap-6 text-xs text-gray-500">
                        <div>
                            <span class="font-semibold text-gray-900 block text-sm">Open Access</span>
                            <span>Read directly without signing in</span>
                        </div>
                        <div>
                            <span class="font-semibold text-gray-900 block text-sm">Preserved Layout</span>
                            <span>True two-page spread PDF rendering</span>
                        </div>
                        <div>
                            <span class="font-semibold text-gray-900 block text-sm">Learning Tools</span>
                            <span>Interactive quizzes and activities</span>
                        </div>
                    </div>
                </div>

                <!-- Right: Realistic Publication Showcase -->
                <div class="lg:col-span-6 flex justify-center">
                    @if ($featuredEbook)
                        <div class="w-full max-w-md bg-[#ECEEF1] p-6 sm:p-8 rounded-2xl border border-gray-200 shadow-sm text-center">
                            <!-- Real Book Preview Card -->
                            <a href="{{ route('books.show', $featuredEbook->slug) }}" class="group block relative mx-auto w-52 sm:w-64 aspect-[3/4] bg-white rounded-r-lg rounded-l-sm shadow-xl border border-gray-200 overflow-hidden transition-transform duration-300 group-hover:scale-[1.02]">
                                <!-- Spine edge effect -->
                                <div class="absolute top-0 bottom-0 left-0 w-3 bg-gradient-to-r from-gray-300 via-gray-200 to-transparent z-10"></div>
                                
                                @if($featuredEbook->cover_image)
                                    <img src="{{ $featuredEbook->cover_url }}" alt="{{ $featuredEbook->title }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full p-6 flex flex-col justify-between text-left bg-gradient-to-b from-blue-50/50 to-white">
                                        <div class="space-y-2">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700">Course Publication</span>
                                            <h3 class="font-bold text-gray-900 text-sm sm:text-base leading-snug">{{ $featuredEbook->title }}</h3>
                                            <p class="text-[11px] text-gray-500 line-clamp-3">{{ $featuredEbook->author }}</p>
                                        </div>
                                        <div class="pt-4 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-400">
                                            <span>{{ $featuredEbook->total_pages }} Pages</span>
                                            <span class="text-blue-700 font-semibold group-hover:underline">Read ➔</span>
                                        </div>
                                    </div>
                                @endif
                            </a>

                            <div class="mt-5 space-y-1">
                                <h4 class="font-semibold text-gray-900 text-sm">{{ $featuredEbook->title }}</h4>
                                <p class="text-xs text-gray-500">{{ $featuredEbook->category }} • {{ $featuredEbook->total_pages }} Pages</p>
                            </div>

                            <div class="mt-4">
                                <a href="{{ route('books.show', $featuredEbook->slug) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium transition-colors shadow-sm">
                                    <span>Open in 3D Reader</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- Digital Library Catalog Section -->
    <section id="catalog" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-gray-200/80 pb-4">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-gray-900">Publications Library</h2>
                <p class="text-xs sm:text-sm text-gray-500">Browse published digital books and curriculum modules.</p>
            </div>

            <!-- Search and Filter Form -->
            <form action="{{ route('home') }}" method="GET" class="flex items-center gap-2">
                <div class="relative w-full sm:w-64">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search title or author..." class="w-full px-3.5 py-1.5 pl-9 rounded-lg bg-white border border-gray-300 text-gray-900 placeholder-gray-400 text-xs focus:outline-none focus:border-blue-600 focus:ring-1 focus:ring-blue-600">
                    <svg class="w-4 h-4 text-gray-400 absolute left-2.5 top-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>

                @if(count($categories) > 0)
                    <select name="category" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg bg-white border border-gray-300 text-gray-700 text-xs focus:outline-none focus:border-blue-600">
                        <option value="all">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                @endif
            </form>
        </div>

        <!-- Clean Digital Library Cards Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @forelse($ebooks as $book)
                <div class="group bg-white rounded-xl border border-gray-200/80 overflow-hidden flex flex-col justify-between hover:shadow-md hover:border-gray-300 transition-all duration-200">
                    <!-- Top Cover Hero -->
                    <div>
                        <a href="{{ route('books.show', $book->slug) }}" class="block aspect-[3/4] bg-gray-100 relative overflow-hidden border-b border-gray-100">
                            @if($book->cover_image)
                                <img src="{{ $book->cover_url }}" alt="{{ $book->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            @else
                                <div class="w-full h-full p-5 flex flex-col justify-between bg-gradient-to-b from-gray-50 to-white text-gray-800">
                                    <span class="text-[10px] uppercase font-bold text-gray-400 tracking-wider">{{ $book->category }}</span>
                                    <h3 class="font-bold text-sm leading-snug line-clamp-4">{{ $book->title }}</h3>
                                    <span class="text-[11px] text-gray-400">{{ $book->total_pages }} pages</span>
                                </div>
                            @endif

                            <!-- Subtle Page Count Badge -->
                            <div class="absolute bottom-2 right-2 px-2 py-0.5 rounded bg-black/60 backdrop-blur-xs text-white text-[10px] font-medium">
                                {{ $book->total_pages }} Pages
                            </div>
                        </a>

                        <!-- Details -->
                        <div class="p-4 space-y-1.5">
                            <span class="text-[11px] font-medium text-blue-700 block">{{ $book->category }}</span>
                            <h3 class="font-bold text-gray-900 text-sm leading-snug line-clamp-2">
                                <a href="{{ route('books.show', $book->slug) }}" class="hover:text-blue-700 transition-colors">
                                    {{ $book->title }}
                                </a>
                            </h3>
                            <p class="text-xs text-gray-500 line-clamp-1">By {{ $book->author ?? 'Publisher' }}</p>

                            <!-- Subtle secondary indicator for AI learning resources -->
                            @if($book->quizzes_count > 0 || $book->games_count > 0)
                                <div class="pt-2 text-[11px] text-gray-500 flex items-center gap-2">
                                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                                    <span>Learning quiz & activities available</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Bottom Action -->
                    <div class="px-4 py-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                        <span>{{ number_format($book->views_count) }} views</span>
                        <a href="{{ route('books.show', $book->slug) }}" class="font-semibold text-blue-700 hover:text-blue-800 transition-colors">
                            Read Publication →
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-16 bg-white rounded-xl border border-gray-200">
                    <p class="text-gray-500 text-sm">No publications found matching your search.</p>
                    <a href="{{ route('home') }}" class="text-blue-700 text-xs font-semibold mt-2 inline-block hover:underline">Clear filters</a>
                </div>
            @endforelse
        </div>

        <div class="pt-4">
            {{ $ebooks->links() }}
        </div>
    </section>

    <!-- Professional Features Section -->
    <section id="features" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
        <div class="bg-white rounded-2xl border border-gray-200 p-8 sm:p-12 space-y-8">
            <div class="max-w-2xl">
                <h2 class="text-2xl font-bold text-gray-900">How FlipAI Works</h2>
                <p class="text-sm text-gray-600 mt-1">A streamlined workflow from uploaded PDF document to interactive digital publication.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="space-y-2">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 font-bold text-xs flex items-center justify-center">1</div>
                    <h3 class="font-bold text-gray-900 text-sm">Preserved PDF Layout</h3>
                    <p class="text-xs text-gray-600 leading-relaxed">Original page designs, equations, diagrams, and typography remain intact via high-resolution vector and canvas rendering.</p>
                </div>

                <div class="space-y-2">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 font-bold text-xs flex items-center justify-center">2</div>
                    <h3 class="font-bold text-gray-900 text-sm">Realistic Two-Page Spread</h3>
                    <p class="text-xs text-gray-600 leading-relaxed">Readers experience books with physical page turning, spine shadows, and corner curling across desktop, tablet, and mobile.</p>
                </div>

                <div class="space-y-2">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-700 font-bold text-xs flex items-center justify-center">3</div>
                    <h3 class="font-bold text-gray-900 text-sm">Complementary Learning Tools</h3>
                    <p class="text-xs text-gray-600 leading-relaxed">AI analyzes text to generate active recall quizzes, concept flashcards, and curated YouTube video resources that support the reader.</p>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
