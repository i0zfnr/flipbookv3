@extends('layouts.app', ['title' => 'Creator Studio - FlipAI'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b border-line">
        <div class="space-y-1.5">
            <h1 class="font-display text-3xl font-bold text-ink">Creator studio</h1>
            <p class="text-sm text-muted">Manage publications, review AI output, and track readership.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard.books.create') }}" class="btn btn-primary btn-md">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Upload publication
            </a>
            <form action="{{ route('dashboard.logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-ghost btn-md" title="Sign out">Sign out</button>
            </form>
        </div>
    </div>

    <!-- Real counts, one strip instead of four floating cards -->
    <dl class="grid grid-cols-2 lg:grid-cols-4 divide-x divide-line card">
        <div class="p-5 space-y-1">
            <dt class="text-xs font-semibold text-muted">Publications</dt>
            <dd class="font-display text-2xl font-bold text-ink">{{ number_format($totalBooks) }}</dd>
            <dd class="text-[11px] text-faint">Published to the library</dd>
        </div>
        <div class="p-5 space-y-1">
            <dt class="text-xs font-semibold text-muted">Total readers</dt>
            <dd class="font-display text-2xl font-bold text-ink">{{ number_format($totalViews) }}</dd>
            <dd class="text-[11px] text-faint">Views recorded</dd>
        </div>
        <div class="p-5 space-y-1">
            <dt class="text-xs font-semibold text-muted">Mind quizzes</dt>
            <dd class="font-display text-2xl font-bold text-ink">{{ number_format($totalQuizzes) }}</dd>
            <dd class="text-[11px] text-faint">Interactive assessments</dd>
        </div>
        <div class="p-5 space-y-1">
            <dt class="text-xs font-semibold text-muted">Activities</dt>
            <dd class="font-display text-2xl font-bold text-ink">{{ number_format($totalGames) }}</dd>
            <dd class="text-[11px] text-faint">Flashcards &amp; match sets</dd>
        </div>
    </dl>

    <!-- Publications -->
    <section class="card overflow-hidden">
        <div class="p-4 border-b border-line flex items-center justify-between">
            <h2 class="font-semibold text-ink text-sm">Your publications</h2>
            <span class="text-xs text-faint">{{ $ebooks->total() }} total</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-muted">
                <thead class="bg-sunken text-[11px] font-semibold uppercase tracking-wider text-faint border-b border-line">
                    <tr>
                        <th class="px-6 py-3.5">Publication</th>
                        <th class="px-6 py-3.5">Category</th>
                        <th class="px-6 py-3.5">Pages</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">AI resources</th>
                        <th class="px-6 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($ebooks as $book)
                        <tr class="hover:bg-sunken/60 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-14 rounded-sm bg-sunken border border-line overflow-hidden shrink-0 flex items-center justify-center">
                                        @if ($book->cover_image)
                                            <img src="{{ $book->cover_url }}" alt="Cover" loading="lazy" width="40" height="56" class="w-full h-full object-cover">
                                        @else
                                            <span class="text-[9px] font-bold text-faint">PDF</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('dashboard.books.show', $book->id) }}" class="font-semibold text-ink hover:underline underline-offset-4 line-clamp-1">
                                            {{ $book->title }}
                                        </a>
                                        <span class="text-xs text-faint">{{ $book->author ?? 'Publisher' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="badge badge-muted">{{ $book->category }}</span>
                            </td>
                            <td class="px-6 py-4 font-medium text-ink">{{ $book->total_pages }}</td>
                            <td class="px-6 py-4">
                                @if ($book->status === 'published')
                                    <span class="badge badge-ok">
                                        <span class="w-1.5 h-1.5 rounded-full bg-ok" aria-hidden="true"></span>
                                        Published
                                    </span>
                                @elseif ($book->status === 'processing')
                                    <span class="badge badge-warn">Processing</span>
                                @else
                                    <span class="badge badge-muted">Draft</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs space-y-0.5">
                                <div>Quiz ({{ $book->quizzes_count }})</div>
                                <div>Games ({{ $book->games_count }})</div>
                                <div>Videos ({{ $book->youtube_videos_count }})</div>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <a href="{{ route('books.show', $book->slug) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Read</a>
                                <a href="{{ route('dashboard.books.show', $book->id) }}" class="btn btn-secondary btn-sm">Manage</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <p class="text-ink font-medium">No publications uploaded yet.</p>
                                <p class="text-xs text-muted mt-1">Upload a PDF to create your first one.</p>
                                <a href="{{ route('dashboard.books.create') }}" class="btn btn-primary btn-sm mt-4">Upload a PDF</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-line">
            {{ $ebooks->links() }}
        </div>
    </section>
</div>
@endsection
