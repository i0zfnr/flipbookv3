@extends('layouts.app')

@section('content')
<div class="pb-24">
    <!-- Hero -->
    <section class="border-b border-line">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-20">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-center">
                <div class="lg:col-span-7 space-y-8">
                    <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl font-bold tracking-tight leading-[1.05] text-ink">
                        Turn PDFs into publications people read like books.
                    </h1>

                    <p class="text-base sm:text-lg text-muted leading-relaxed max-w-2xl">
                        Upload a PDF and publish it as a realistic two-page spread flipbook, then add quizzes and learning activities drawn from the text.
                    </p>

                    <div class="flex flex-wrap items-center gap-3">
                        <a href="#catalog" class="btn btn-primary btn-lg">Browse the library</a>
                        <a href="{{ route('dashboard.books.create') }}" class="btn btn-secondary btn-lg">Publish a PDF</a>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-6 pt-8 border-t border-line text-sm">
                        <div class="space-y-1">
                            <dt class="font-semibold text-ink">Open access</dt>
                            <dd class="text-muted text-xs leading-relaxed">Read without signing in</dd>
                        </div>
                        <div class="space-y-1">
                            <dt class="font-semibold text-ink">Preserved layout</dt>
                            <dd class="text-muted text-xs leading-relaxed">True two-page spread rendering</dd>
                        </div>
                        <div class="space-y-1">
                            <dt class="font-semibold text-ink">Learning tools</dt>
                            <dd class="text-muted text-xs leading-relaxed">Quizzes and activities from the text</dd>
                        </div>
                    </dl>
                </div>

                <div class="lg:col-span-5 flex justify-center lg:justify-end">
                    @if ($featuredEbook)
                        <div class="w-full max-w-sm">
                            <a href="{{ route('books.show', $featuredEbook->slug) }}" class="group block relative mx-auto w-56 sm:w-64 aspect-[3/4] bg-raised rounded-r-md rounded-l-sm border border-line-strong shadow-[0_20px_50px_-20px_rgba(28,25,23,0.45)] overflow-hidden transition-transform duration-300 group-hover:-translate-y-1">
                                <div class="absolute top-0 bottom-0 left-0 w-3 bg-gradient-to-r from-black/15 via-black/5 to-transparent z-10" aria-hidden="true"></div>

                                @if ($featuredEbook->cover_image)
                                    <img src="{{ $featuredEbook->cover_url }}" alt="{{ $featuredEbook->title }}" class="w-full h-full object-cover" width="256" height="341">
                                @else
                                    <div class="w-full h-full p-6 flex flex-col justify-between text-left">
                                        <div class="space-y-2">
                                            <span class="text-[10px] font-semibold uppercase tracking-wider text-muted">{{ $featuredEbook->category }}</span>
                                            <h2 class="font-display font-bold text-ink text-base leading-snug">{{ $featuredEbook->title }}</h2>
                                            <p class="text-[11px] text-muted line-clamp-3">{{ $featuredEbook->author }}</p>
                                        </div>
                                        <div class="pt-4 border-t border-line flex items-center justify-between text-[11px] text-faint">
                                            <span>{{ $featuredEbook->total_pages }} pages</span>
                                            <span class="text-ink font-semibold group-hover:underline">Read</span>
                                        </div>
                                    </div>
                                @endif
                            </a>

                            <div class="mt-5 text-center space-y-1">
                                <h3 class="font-semibold text-ink text-sm">{{ $featuredEbook->title }}</h3>
                                <p class="text-xs text-muted">{{ $featuredEbook->category }} · {{ $featuredEbook->total_pages }} pages</p>
                            </div>

                            <div class="mt-4 text-center">
                                <a href="{{ route('books.show', $featuredEbook->slug) }}" class="btn btn-primary btn-md">Open the reader</a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- Library Catalog -->
    <section id="catalog" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-line">
            <div class="space-y-1">
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-ink">Publications library</h2>
                <p class="text-sm text-muted">{{ $ebooks->total() }} published {{ Str::plural('title', $ebooks->total()) }} to read.</p>
            </div>

            <form action="{{ route('home') }}" method="GET" class="flex items-center gap-2">
                <div class="relative w-full sm:w-64">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search title or author" class="input pl-9 text-xs">
                    <svg class="w-4 h-4 text-faint absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>

                @if (count($categories) > 0)
                    <select name="category" onchange="this.form.submit()" class="input w-auto text-xs" aria-label="Filter by category">
                        <option value="all">All categories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                @endif
            </form>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-x-5 gap-y-9">
            @forelse ($ebooks as $book)
                <article class="group flex flex-col">
                    <a href="{{ route('books.show', $book->slug) }}" class="block relative aspect-[3/4] bg-sunken border border-line rounded-sm overflow-hidden shadow-sm transition-transform duration-200 group-hover:-translate-y-1">
                        @if ($book->cover_image)
                            <img src="{{ $book->cover_url }}" alt="{{ $book->title }}" loading="lazy" width="240" height="320" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full p-4 flex flex-col justify-between text-ink">
                                <span class="text-[10px] uppercase font-semibold text-faint tracking-wider">{{ $book->category }}</span>
                                <h3 class="font-display font-bold text-sm leading-snug line-clamp-4">{{ $book->title }}</h3>
                                <span class="text-[11px] text-faint">{{ $book->total_pages }} pages</span>
                            </div>
                        @endif
                    </a>

                    <div class="pt-3 space-y-1">
                        <h3 class="font-semibold text-sm leading-snug line-clamp-2">
                            <a href="{{ route('books.show', $book->slug) }}" class="hover:underline underline-offset-4 decoration-line-strong">{{ $book->title }}</a>
                        </h3>
                        <p class="text-xs text-muted line-clamp-1">{{ $book->author ?? 'Publisher' }}</p>

                        <div class="flex items-center justify-between pt-1 text-[11px] text-faint">
                            <span>{{ number_format($book->views_count) }} views</span>
                            @if ($book->quizzes_count > 0 || $book->games_count > 0)
                                <span class="inline-flex items-center gap-1.5 text-ok">
                                    <span class="w-1.5 h-1.5 rounded-full bg-ok" aria-hidden="true"></span>
                                    Learning tools
                                </span>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full py-16 text-center border border-dashed border-line-strong rounded-lg">
                    <p class="text-ink font-medium">No publications match this search.</p>
                    <p class="text-xs text-muted mt-1">Try a different title, author, or category.</p>
                    <a href="{{ route('home') }}" class="link text-xs mt-3 inline-block">Clear filters</a>
                </div>
            @endforelse
        </div>

        <div class="pt-4">
            {{ $ebooks->links() }}
        </div>
    </section>

    <!-- How it works -->
    <section id="features" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 border-t border-line pt-12">
            <div class="lg:col-span-4 space-y-3">
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-ink">How FlipAI works</h2>
                <p class="text-sm text-muted leading-relaxed max-w-sm">
                    From uploaded PDF to a publication readers can page through, with study material that follows the text.
                </p>
            </div>

            <ol class="lg:col-span-8 divide-y divide-line border-y border-line">
                <li class="grid grid-cols-12 gap-4 py-6 items-baseline">
                    <span class="col-span-2 sm:col-span-1 font-display text-sm font-bold text-faint">01</span>
                    <div class="col-span-10 sm:col-span-4">
                        <h3 class="font-semibold text-ink text-sm">Upload the PDF</h3>
                    </div>
                    <p class="col-span-10 col-start-3 sm:col-span-7 text-sm text-muted leading-relaxed">
                        Pages, equations, diagrams, and typography stay exactly as designed, rendered at high resolution.
                    </p>
                </li>
                <li class="grid grid-cols-12 gap-4 py-6 items-baseline">
                    <span class="col-span-2 sm:col-span-1 font-display text-sm font-bold text-faint">02</span>
                    <div class="col-span-10 sm:col-span-4">
                        <h3 class="font-semibold text-ink text-sm">Read the spread</h3>
                    </div>
                    <p class="col-span-10 col-start-3 sm:col-span-7 text-sm text-muted leading-relaxed">
                        Readers turn physical pages with spine shadows on desktop, tablet, and phone, with thumbnails and zoom.
                    </p>
                </li>
                <li class="grid grid-cols-12 gap-4 py-6 items-baseline">
                    <span class="col-span-2 sm:col-span-1 font-display text-sm font-bold text-faint">03</span>
                    <div class="col-span-10 sm:col-span-4">
                        <h3 class="font-semibold text-ink text-sm">Study alongside it</h3>
                    </div>
                    <p class="col-span-10 col-start-3 sm:col-span-7 text-sm text-muted leading-relaxed">
                        AI reads the text to generate recall quizzes, flashcards, and related videos, placed where they belong.
                    </p>
                </li>
            </ol>
        </div>
    </section>
</div>
@endsection
