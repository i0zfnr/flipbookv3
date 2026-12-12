@extends('layouts.app', ['title' => 'Manage Publication - ' . $ebook->title])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-6 border-b border-line">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                <span class="font-semibold text-accent">{{ $ebook->category }}</span>
                <span class="text-line-strong" aria-hidden="true">·</span>
                <span>{{ $ebook->total_pages }} pages</span>
                <span class="text-line-strong" aria-hidden="true">·</span>
                <span>{{ number_format($ebook->views_count) }} views</span>
            </div>
            <h1 class="font-display text-2xl sm:text-3xl font-bold text-ink leading-snug">{{ $ebook->title }}</h1>
            <p class="text-sm text-muted">Uploaded by {{ $ebook->author ?? 'Publisher' }} on {{ $ebook->created_at->format('M d, Y') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('books.show', $ebook->slug) }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Open reader</a>

            <form action="{{ route('dashboard.books.ai', $ebook->id) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">Re-generate AI resources</button>
            </form>

            <form action="{{ route('dashboard.books.destroy', $ebook->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this publication?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-ghost btn-sm text-danger" title="Delete publication">Delete</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left: publication settings -->
        <div class="lg:col-span-1 space-y-6">
            <div class="card p-6 space-y-4">
                <h2 class="font-semibold text-sm text-ink">Publication details</h2>

                <form action="{{ route('dashboard.books.update', $ebook->id) }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="field" for="title">Title</label>
                        <input type="text" name="title" id="title" value="{{ old('title', $ebook->title) }}" required class="input">
                    </div>

                    <div>
                        <label class="field" for="category">Category</label>
                        <input type="text" name="category" id="category" value="{{ old('category', $ebook->category) }}" required class="input">
                    </div>

                    <div>
                        <label class="field" for="author">Author</label>
                        <input type="text" name="author" id="author" value="{{ old('author', $ebook->author) }}" class="input">
                    </div>

                    <div>
                        <label class="field" for="status">Status</label>
                        <select name="status" id="status" class="input">
                            <option value="published" {{ $ebook->status === 'published' ? 'selected' : '' }}>Published (public)</option>
                            <option value="draft" {{ $ebook->status === 'draft' ? 'selected' : '' }}>Draft (private)</option>
                        </select>
                    </div>

                    <div>
                        <label class="field" for="description">Description</label>
                        <textarea name="description" id="description" rows="3" class="input">{{ old('description', $ebook->description) }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-md w-full">Save changes</button>
                </form>
            </div>

            <div class="card p-6 space-y-3 text-sm text-muted">
                <span class="font-semibold text-ink block">Document source</span>
                <div class="flex justify-between gap-4">
                    <span>File</span>
                    <span class="text-ink truncate max-w-[160px]" title="{{ basename($ebook->pdf_path) }}">{{ basename($ebook->pdf_path) }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Pages</span>
                    <span class="font-semibold text-ink">{{ $ebook->total_pages }}</span>
                </div>
                <div class="pt-1">
                    <a href="{{ $ebook->pdf_url }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm w-full">Download PDF</a>
                </div>
            </div>
        </div>

        <!-- Right: generated learning resources -->
        <div class="lg:col-span-2 space-y-6">
            <section class="card p-6 space-y-4 border-accent/40">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <span class="eyebrow">AI enrichment</span>
                        <h2 class="font-display text-lg font-bold text-ink">Enhanced study guide</h2>
                        <p class="text-xs text-muted leading-relaxed">The uploaded pages stay exactly as they are. AI appends the quiz with answers, video links, and flashcard definitions.</p>
                    </div>
                    <span class="badge badge-ok shrink-0">Ready to download</span>
                </div>

                <ul class="flex flex-wrap gap-2">
                    <li class="badge badge-muted">{{ $ebook->quizzes->first()?->questions->count() ?? 0 }} questions</li>
                    <li class="badge badge-muted">{{ $ebook->youtubeVideos->count() }} video links</li>
                    <li class="badge badge-muted">{{ $ebook->games->firstWhere('game_type', 'flashcards')?->data ? count($ebook->games->firstWhere('game_type', 'flashcards')->data) : 0 }} flashcards</li>
                </ul>

                <div class="flex flex-col sm:flex-row gap-2">
                    <a href="{{ route('books.enhanced', $ebook->slug) }}" class="btn btn-primary btn-md">Download enhanced PDF</a>
                    <a href="{{ $ebook->pdf_url }}" target="_blank" rel="noopener" class="btn btn-secondary btn-md">Download original only</a>
                </div>
            </section>

            <section class="card p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <h2 class="font-semibold text-sm text-ink">Mind test questions</h2>
                    <span class="badge badge-muted">{{ $ebook->quizzes->first()?->questions->count() ?? 0 }} questions</span>
                </div>

                @php $quiz = $ebook->quizzes->first(); @endphp
                @if ($quiz && $quiz->questions->count())
                    <ol class="space-y-3 text-xs">
                        @foreach ($quiz->questions as $i => $q)
                            <li class="p-3.5 rounded-md border border-line bg-sunken space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-display font-bold text-accent">Q{{ $i + 1 }}.</span>
                                    <p class="flex-1 font-semibold text-ink">{{ $q->question }}</p>
                                    <span class="badge badge-ok shrink-0">{{ $q->correct_answer }}</span>
                                </div>
                                <p class="text-muted pl-6">
                                    <span class="font-medium text-ink">Explanation:</span> {{ $q->explanation }}
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="text-xs text-muted">No questions generated yet. Re-run AI resources to add them.</p>
                @endif
            </section>

            <section class="card p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <h2 class="font-semibold text-sm text-ink">Curated videos</h2>
                    <span class="badge badge-muted">{{ $ebook->youtubeVideos->count() }} videos</span>
                </div>

                @if ($ebook->youtubeVideos->count())
                    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        @foreach ($ebook->youtubeVideos as $video)
                            <li class="p-3 rounded-md border border-line bg-sunken space-y-1">
                                <span class="text-[10px] font-semibold uppercase text-muted block">{{ $video->chapter_topic }}</span>
                                <h3 class="font-semibold text-ink line-clamp-1">{{ $video->title }}</h3>
                                <p class="text-muted line-clamp-2">{{ $video->description }}</p>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-xs text-muted">No videos curated yet. Re-run AI resources to add them.</p>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
