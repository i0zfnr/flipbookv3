@extends('layouts.app', ['title' => 'Creator Dashboard - FlipAI'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-gray-200 pb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Creator Studio</h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">Manage publications, review background AI generation, and track readership.</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('dashboard.books.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-medium text-xs shadow-sm transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Upload PDF Publication</span>
            </a>

            <form action="{{ route('dashboard.logout') }}" method="POST">
                @csrf
                <button type="submit" class="p-2 rounded-lg border border-gray-300 text-gray-600 hover:text-rose-600 hover:bg-gray-100 transition-colors" title="Sign Out">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
        </div>
    </div>

    <!-- Clean Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 rounded-xl bg-white border border-gray-200 shadow-xs space-y-1">
            <span class="text-xs font-semibold text-gray-500">Publications</span>
            <div class="text-2xl font-bold text-gray-900">{{ number_format($totalBooks) }}</div>
            <span class="text-[11px] text-gray-400">Published to library</span>
        </div>

        <div class="p-5 rounded-xl bg-white border border-gray-200 shadow-xs space-y-1">
            <span class="text-xs font-semibold text-gray-500">Total Readers</span>
            <div class="text-2xl font-bold text-blue-700">{{ number_format($totalViews) }}</div>
            <span class="text-[11px] text-gray-400">Total views recorded</span>
        </div>

        <div class="p-5 rounded-xl bg-white border border-gray-200 shadow-xs space-y-1">
            <span class="text-xs font-semibold text-gray-500">Mind Quizzes</span>
            <div class="text-2xl font-bold text-gray-900">{{ number_format($totalQuizzes) }}</div>
            <span class="text-[11px] text-gray-400">Interactive assessments</span>
        </div>

        <div class="p-5 rounded-xl bg-white border border-gray-200 shadow-xs space-y-1">
            <span class="text-xs font-semibold text-gray-500">Activities</span>
            <div class="text-2xl font-bold text-gray-900">{{ number_format($totalGames) }}</div>
            <span class="text-[11px] text-gray-400">Flashcards & match sets</span>
        </div>
    </div>

    <!-- Publications List Table -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="font-bold text-sm text-gray-900">Your Publications</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm text-gray-600">
                <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="px-6 py-3.5">Publication</th>
                        <th class="px-6 py-3.5">Category</th>
                        <th class="px-6 py-3.5">Pages</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">AI Resources</th>
                        <th class="px-6 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($ebooks as $book)
                        <tr class="hover:bg-gray-50/80 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-14 rounded bg-gray-100 border border-gray-200 overflow-hidden shrink-0 flex items-center justify-center">
                                        @if($book->cover_image)
                                            <img src="{{ $book->cover_url }}" alt="Cover" class="w-full h-full object-cover">
                                        @else
                                            <span class="text-[9px] font-bold text-gray-400 text-center px-1">PDF</span>
                                        @endif
                                    </div>
                                    <div>
                                        <a href="{{ route('dashboard.books.show', $book->id) }}" class="font-bold text-gray-900 hover:text-blue-700 transition-colors line-clamp-1">
                                            {{ $book->title }}
                                        </a>
                                        <span class="text-xs text-gray-400">By {{ $book->author ?? 'Publisher' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-0.5 rounded text-[11px] bg-gray-100 text-gray-700 border border-gray-200">
                                    {{ $book->category }}
                                </span>
                            </td>
                            <td class="px-6 py-4 font-medium text-gray-700">
                                {{ $book->total_pages }}
                            </td>
                            <td class="px-6 py-4">
                                @if($book->status === 'published')
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Published
                                    </span>
                                @elseif($book->status === 'processing')
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                        Processing…
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-600">Draft</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs text-gray-500 space-y-0.5">
                                <div>Quiz ({{ $book->quizzes_count }})</div>
                                <div>Games ({{ $book->games_count }})</div>
                                <div>Videos ({{ $book->youtube_videos_count }})</div>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <a href="{{ route('books.show', $book->slug) }}" target="_blank" class="px-2.5 py-1.5 rounded-md bg-white hover:bg-gray-100 text-gray-700 text-xs font-medium border border-gray-200 transition-colors">
                                    Read
                                </a>
                                <a href="{{ route('dashboard.books.show', $book->id) }}" class="px-2.5 py-1.5 rounded-md bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-medium border border-blue-200 transition-colors">
                                    Manage
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                <p>No publications uploaded yet.</p>
                                <a href="{{ route('dashboard.books.create') }}" class="mt-2 inline-block text-blue-700 font-medium hover:underline text-xs">
                                    Upload your first PDF →
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-200">
            {{ $ebooks->links() }}
        </div>
    </div>
</div>
@endsection
