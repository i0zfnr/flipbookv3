@extends('layouts.app', ['title' => 'Manage Publication - ' . $ebook->title])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
    <!-- Top Action Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-gray-200 pb-6">
        <div class="space-y-1">
            <div class="flex items-center gap-2 text-xs text-gray-500">
                <span class="font-medium text-blue-700">{{ $ebook->category }}</span>
                <span>•</span>
                <span>{{ $ebook->total_pages }} Pages</span>
                <span>•</span>
                <span>{{ number_format($ebook->views_count) }} Views</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900">{{ $ebook->title }}</h1>
            <p class="text-xs text-gray-500">Uploaded by {{ $ebook->author ?? 'Publisher' }} on {{ $ebook->created_at->format('M d, Y') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('books.show', $ebook->slug) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-medium text-xs shadow-xs transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span>Open Reader</span>
            </a>

            <!-- Manual Re-run AI Trigger -->
            <form action="{{ route('dashboard.books.ai', $ebook->id) }}" method="POST">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium text-xs border border-gray-300 transition-colors">
                    Re-generate AI Resources
                </button>
            </form>

            <!-- Delete Button -->
            <form action="{{ route('dashboard.books.destroy', $ebook->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this publication?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="p-2 rounded-lg border border-gray-300 text-gray-500 hover:text-rose-600 hover:bg-gray-50 transition-colors" title="Delete">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            </form>
        </div>
    </div>

    <!-- Overview Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Column: Settings -->
        <div class="lg:col-span-1 space-y-6">
            <div class="p-6 rounded-xl bg-white border border-gray-200 shadow-xs space-y-4">
                <h3 class="font-bold text-sm text-gray-900">Publication Details</h3>

                <form action="{{ route('dashboard.books.update', $ebook->id) }}" method="POST" class="space-y-3.5">
                    @csrf
                    @method('PUT')

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-gray-700">Title</label>
                        <input type="text" name="title" value="{{ old('title', $ebook->title) }}" required class="w-full px-3 py-1.5 rounded-lg border border-gray-300 text-xs text-gray-900 focus:outline-none focus:border-blue-600">
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-gray-700">Category</label>
                        <input type="text" name="category" value="{{ old('category', $ebook->category) }}" required class="w-full px-3 py-1.5 rounded-lg border border-gray-300 text-xs text-gray-900 focus:outline-none focus:border-blue-600">
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-gray-700">Author</label>
                        <input type="text" name="author" value="{{ old('author', $ebook->author) }}" class="w-full px-3 py-1.5 rounded-lg border border-gray-300 text-xs text-gray-900 focus:outline-none focus:border-blue-600">
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-gray-700">Status</label>
                        <select name="status" class="w-full px-3 py-1.5 rounded-lg border border-gray-300 text-xs text-gray-900 focus:outline-none focus:border-blue-600">
                            <option value="published" {{ $ebook->status === 'published' ? 'selected' : '' }}>Published (Public)</option>
                            <option value="draft" {{ $ebook->status === 'draft' ? 'selected' : '' }}>Draft (Private)</option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-gray-700">Description</label>
                        <textarea name="description" rows="3" class="w-full px-3 py-1.5 rounded-lg border border-gray-300 text-xs text-gray-900 focus:outline-none focus:border-blue-600">{{ old('description', $ebook->description) }}</textarea>
                    </div>

                    <button type="submit" class="w-full py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-medium text-xs shadow-xs transition-colors">
                        Save Changes
                    </button>
                </form>
            </div>

            <div class="p-6 rounded-xl bg-white border border-gray-200 shadow-xs space-y-2 text-xs text-gray-600">
                <span class="font-bold text-gray-900 block">Document Source</span>
                <div class="flex justify-between">
                    <span>File:</span>
                    <span class="font-mono text-gray-700 truncate max-w-[160px]">{{ basename($ebook->pdf_path) }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Pages:</span>
                    <span class="font-semibold text-gray-900">{{ $ebook->total_pages }}</span>
                </div>
                <div class="pt-2">
                    <a href="{{ $ebook->pdf_url }}" target="_blank" class="block w-full py-1.5 text-center rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium transition-colors">
                        Download PDF File
                    </a>
                </div>
            </div>
        </div>

        <!-- Right Column: AI Enrichment -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Mind Test Questions -->
            <div class="p-6 rounded-xl bg-white border border-gray-200 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                    <h3 class="font-bold text-sm text-gray-900">Mind Test Questions</h3>
                    <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-600">
                        {{ $ebook->quizzes->first()?->questions->count() ?? 0 }} Questions
                    </span>
                </div>

                @php $quiz = $ebook->quizzes->first(); @endphp
                @if($quiz && $quiz->questions->count())
                    <div class="space-y-3 text-xs">
                        @foreach($quiz->questions as $i => $q)
                            <div class="p-3.5 rounded-lg border border-gray-200 bg-gray-50/60 space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-bold text-blue-700">Q{{ $i + 1 }}.</span>
                                    <p class="flex-1 font-semibold text-gray-900">{{ $q->question }}</p>
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold shrink-0">
                                        {{ $q->correct_answer }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-500 pl-5">
                                    <span class="font-medium text-gray-700">Explanation:</span> {{ $q->explanation }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- YouTube Video Hub Preview -->
            <div class="p-6 rounded-xl bg-white border border-gray-200 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-gray-200 pb-3">
                    <h3 class="font-bold text-sm text-gray-900">Curated Related Videos</h3>
                    <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-600">
                        {{ $ebook->youtubeVideos->count() }} Videos
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    @foreach($ebook->youtubeVideos as $video)
                        <div class="p-3 rounded-lg border border-gray-200 bg-gray-50/60 space-y-1">
                            <span class="text-[10px] font-bold uppercase text-blue-700 block">{{ $video->chapter_topic }}</span>
                            <h4 class="font-bold text-gray-900 line-clamp-1">{{ $video->title }}</h4>
                            <p class="text-[11px] text-gray-500 line-clamp-2">{{ $video->description }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
