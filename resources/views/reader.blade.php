<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[#383838] text-neutral-200 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $ebook->title }} - Digital Publication Reader</title>
    <meta name="description" content="{{ Str::limit($ebook->description, 160) }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full w-full overflow-hidden select-none bg-[#383838] fliphtml5-stage text-neutral-200 flex flex-col justify-between relative">

    <!-- ==================== TOP MINIMAL PUBLICATION BAR ==================== -->
    <header class="w-full h-11 bg-[#242424]/95 border-b border-neutral-800/80 px-2.5 sm:px-4 flex items-center justify-between z-40 backdrop-blur-sm shrink-0">
        <!-- Left: Return to Library & Book Title -->
        <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1 mr-2">
            <a href="{{ route('home') }}" class="p-1 rounded text-neutral-400 hover:text-white hover:bg-neutral-800 transition-colors shrink-0" title="Exit to Publications Library">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            <div class="flex items-center gap-1.5 min-w-0">
                <span class="text-xs font-semibold text-neutral-200 truncate">{{ $ebook->title }}</span>
                @if($ebook->author)
                    <span class="text-[11px] text-neutral-500 truncate hidden md:inline">· By {{ $ebook->author }}</span>
                @endif
            </div>
        </div>

        <!-- Right: AI Study Hub Trigger -->
        <div class="flex items-center gap-1.5 shrink-0">
            @if($ebook->quizzes->count() > 0 || $ebook->games->count() > 0 || $ebook->youtubeVideos->count() > 0)
                <button id="btn-open-ai-drawer" class="flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full bg-blue-600/95 hover:bg-blue-600 text-white text-xs font-medium shadow-md transition-all border border-blue-400/30 cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-blue-200 animate-pulse" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span class="hidden sm:inline">AI Study Companion</span>
                    <span class="sm:hidden text-[11px] font-semibold">AI Study</span>
                    @if($ebook->quizzes->first()?->questions->count())
                        <span class="text-[10px] px-1.5 py-0.2 rounded-full bg-blue-800 text-blue-100 font-bold">{{ $ebook->quizzes->first()->questions->count() }} Qs</span>
                    @endif
                </button>
            @endif
        </div>
    </header>

    <!-- ==================== MAIN READING CANVAS ==================== -->
    <main id="reader-stage-container" class="flex-1 w-full relative flex items-center justify-center overflow-hidden">
        
        <!-- Loading State -->
        <div id="reader-loading-state" class="absolute inset-0 z-30 bg-[#383838]/90 backdrop-blur-xs flex flex-col items-center justify-center gap-3 transition-opacity duration-300">
            <div class="w-9 h-9 border-3 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
            <span id="reader-loading-text" class="text-xs font-medium text-neutral-300 tracking-wide">Rendering publication…</span>
        </div>

        <!-- Error State -->
        <div id="reader-error-state" class="hidden absolute inset-0 z-30 bg-[#2b2b2b]/95 flex flex-col items-center justify-center p-6 text-center">
            <div class="w-12 h-12 rounded-full bg-rose-900/40 text-rose-400 flex items-center justify-center mb-3 border border-rose-700/50">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <h3 class="font-bold text-white text-base">Publication Unavailable</h3>
            <p class="error-message text-xs text-neutral-400 max-w-sm mt-1 mb-4">The PDF could not be loaded.</p>
            <a href="{{ route('home') }}" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium">Return to Library</a>
        </div>

        <!-- Floating Left Navigation Arrow (hidden on small mobile to avoid overlaying text) -->
        <button id="floating-btn-prev" class="hidden sm:flex fixed left-2 sm:left-4 top-1/2 -translate-y-1/2 z-20 p-2 text-white/30 hover:text-white/90 hover:scale-110 active:scale-95 transition-all duration-150 focus:outline-none cursor-pointer" title="Previous Page">
            <svg class="w-8 h-12 sm:w-10 sm:h-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
        </button>

        <!-- Floating Right Navigation Arrow (hidden on small mobile to avoid overlaying text) -->
        <button id="floating-btn-next" class="hidden sm:flex fixed right-2 sm:right-4 top-1/2 -translate-y-1/2 z-20 p-2 text-white/30 hover:text-white/90 hover:scale-110 active:scale-95 transition-all duration-150 focus:outline-none cursor-pointer" title="Next Page">
            <svg class="w-8 h-12 sm:w-10 sm:h-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
        </button>

        <!-- StPageFlip Book Container -->
        <div id="flipbook-container" class="relative select-none">
            <!-- Pages rendered dynamically via PDF.js -->
        </div>

        <!-- Toast Notice (e.g. "This is the first page.") -->
        <div id="flip-toast" class="flip-toast">This is the first page.</div>

    </main>

    <!-- ==================== FLIPHTML5 BOTTOM CONTROL DOCK ==================== -->
    <footer class="w-full h-12 bg-[#202020]/95 border-t border-neutral-800/80 px-2 sm:px-4 flex items-center justify-between text-neutral-300 z-40 backdrop-blur-md shrink-0 select-none gap-1 sm:gap-2">
        <!-- Left Utility Controls -->
        <div class="flex items-center gap-0.5 sm:gap-2 shrink-0">
            <!-- Zoom In (Desktop / Tablet) -->
            <button id="btn-zoom-in" class="hidden sm:inline-flex p-1.5 rounded hover:bg-neutral-800 text-neutral-400 hover:text-white transition-colors cursor-pointer" title="Zoom In">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
            </button>

            <!-- Zoom Out (Desktop / Tablet) -->
            <button id="btn-zoom-out" class="hidden sm:inline-flex p-1.5 rounded hover:bg-neutral-800 text-neutral-400 hover:text-white transition-colors cursor-pointer" title="Zoom Out">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
                </svg>
            </button>

            <!-- Thumbnails Grid Toggle -->
            <button id="btn-thumbnails-toggle" class="p-1.5 rounded hover:bg-neutral-800 text-neutral-400 hover:text-white transition-colors cursor-pointer" title="Thumbnail Pages">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
            </button>

            <!-- Sound Toggle -->
            <button id="btn-sound-toggle" class="p-1.5 rounded hover:bg-neutral-800 text-neutral-400 hover:text-white transition-colors cursor-pointer" title="Turn Sound On/Off">
                <svg id="sound-icon-on" class="w-4 h-4 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                </svg>
                <svg id="sound-icon-off" class="w-4 h-4 text-neutral-500 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
                </svg>
            </button>

            <!-- Authentic Spread Page Indicator -->
            <div class="pl-1 sm:pl-2 border-l border-neutral-700/60 flex items-center shrink-0">
                <span id="flip-page-label" class="text-[11px] sm:text-xs font-semibold text-neutral-200 tracking-tight sm:tracking-wide font-mono whitespace-nowrap">1/{{ $ebook->total_pages }}</span>
            </div>
        </div>

        <!-- Center Page Scrubber Range Slider -->
        <div class="flex-1 min-w-0 max-w-xs sm:max-w-md md:max-w-lg mx-1 sm:mx-4 flex items-center">
            <input type="range" id="flip-scrubber" min="1" max="{{ $ebook->total_pages }}" value="1" class="flip-scrubber w-full cursor-pointer" aria-label="Page Scrubber">
        </div>

        <!-- Right Utility Controls -->
        <div class="flex items-center gap-1 sm:gap-2 shrink-0">
            <!-- Fullscreen Reading Toggle -->
            <button id="btn-fullscreen-toggle" class="p-1.5 rounded hover:bg-neutral-800 text-neutral-400 hover:text-white transition-colors cursor-pointer" title="Toggle Fullscreen">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0 0l-5-5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                </svg>
            </button>
        </div>
    </footer>

    <!-- ==================== THUMBNAILS MODAL TRAY ==================== -->
    <div id="thumbnails-modal" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex flex-col justify-end">
        <div class="w-full max-w-5xl mx-auto bg-neutral-900 border-t border-neutral-800 rounded-t-2xl shadow-2xl p-4 flex flex-col max-h-[70vh]">
            <div class="flex items-center justify-between pb-3 border-b border-neutral-800 mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-neutral-300">Pages Overview ({{ $ebook->total_pages }} Pages)</span>
                <button id="close-thumbnails-btn" class="p-1 text-neutral-400 hover:text-white text-sm cursor-pointer">✕</button>
            </div>
            <div id="thumbnails-list" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 gap-3 overflow-y-auto p-1">
                <!-- Dynamically populated by PdfFlipbookReader -->
            </div>
        </div>
    </div>

    <!-- ==================== SLIDE-OUT AI STUDY COMPANION DRAWER ==================== -->
    <div id="ai-study-drawer" class="fixed top-0 right-0 h-full w-full sm:w-[480px] md:w-[540px] bg-neutral-900 border-l border-neutral-800 shadow-2xl z-50 transform translate-x-full transition-transform duration-300 ease-in-out flex flex-col">
        <!-- Drawer Header -->
        <div class="p-4 border-b border-neutral-800 flex items-center justify-between shrink-0 bg-neutral-950/80">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-blue-600 flex items-center justify-center text-white shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-white leading-none">AI Study Companion</h2>
                    <p class="text-[11px] text-neutral-400 mt-0.5">Interactive learning tools for this publication</p>
                </div>
            </div>
            <button id="close-ai-drawer-btn" class="p-1.5 rounded-lg text-neutral-400 hover:text-white hover:bg-neutral-800 transition-colors cursor-pointer text-sm">✕</button>
        </div>

        <!-- Drawer Mode Switcher Tabs -->
        <div class="flex items-center px-4 py-2 border-b border-neutral-800 bg-neutral-900 gap-2 shrink-0">
            @if($ebook->quizzes->count() > 0)
                <button class="ai-tab-btn active px-3 py-1.5 rounded-lg text-xs font-semibold bg-neutral-800 text-white border border-neutral-700 transition-all cursor-pointer" data-tab="ai-tab-quiz">
                    <span>Mind Test ({{ $ebook->quizzes->first()->questions->count() }})</span>
                </button>
            @endif

            @if($ebook->games->count() > 0)
                <button class="ai-tab-btn px-3 py-1.5 rounded-lg text-xs font-medium text-neutral-400 hover:text-white transition-all cursor-pointer" data-tab="ai-tab-activities">
                    <span>Activities</span>
                </button>
            @endif

            @if($ebook->youtubeVideos->count() > 0)
                <button class="ai-tab-btn px-3 py-1.5 rounded-lg text-xs font-medium text-neutral-400 hover:text-white transition-all cursor-pointer" data-tab="ai-tab-videos">
                    <span>Related Videos</span>
                </button>
            @endif
        </div>

        <!-- Drawer Body -->
        <div class="flex-1 overflow-y-auto p-5 text-neutral-200 space-y-6">

            <!-- TAB 1: MIND TEST (QUIZ) -->
            <div id="ai-tab-quiz" class="ai-pane space-y-6">
                @php $quiz = $ebook->quizzes->first(); @endphp
                @if($quiz && $quiz->questions->count())
                    <div id="tab-quiz" class="space-y-6">
                        <div class="flex items-center justify-between pb-3 border-b border-neutral-800">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-blue-400">Comprehension Test</span>
                                <h3 class="text-sm font-bold text-white mt-0.5">{{ $quiz->title }}</h3>
                            </div>
                            <div id="quiz-progress-text" class="text-xs font-medium text-neutral-400 bg-neutral-800 px-2.5 py-1 rounded-md border border-neutral-700/60">
                                0 / {{ $quiz->questions->count() }} answered
                            </div>
                        </div>

                        <!-- Quiz Results Banner -->
                        <div id="quiz-results-panel" class="hidden p-4 rounded-xl bg-neutral-800/90 border border-neutral-700 space-y-2">
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="text-[10px] font-semibold text-neutral-400 uppercase tracking-wide">Test Summary</span>
                                    <h4 class="text-base font-bold text-white">
                                        Score: <span id="result-score-text" class="text-blue-400">0 / 0</span> (<span id="result-percent-text">0%</span>)
                                    </h4>
                                </div>
                                <button id="reset-quiz-btn" class="px-2.5 py-1 rounded bg-neutral-700 hover:bg-neutral-600 text-white text-xs font-medium transition-colors cursor-pointer">
                                    Retake
                                </button>
                            </div>
                            <p id="result-feedback-text" class="text-xs text-neutral-300 leading-relaxed"></p>
                        </div>

                        <!-- Questions List -->
                        <div class="space-y-5">
                            @foreach($quiz->questions as $index => $q)
                                <div class="quiz-card p-4 rounded-xl border border-neutral-800 bg-neutral-800/60 space-y-3" data-qid="{{ $q->id }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-start gap-2">
                                            <span class="text-xs font-bold text-blue-400 mt-0.5">{{ $index + 1 }}.</span>
                                            <h4 class="text-xs sm:text-sm font-medium text-white leading-snug">{{ $q->question }}</h4>
                                        </div>
                                        @if($q->page_reference)
                                            <span class="text-[10px] text-neutral-400 shrink-0 bg-neutral-800 px-1.5 py-0.5 rounded border border-neutral-700/50">P. {{ $q->page_reference }}</span>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-1 gap-2 pt-1">
                                        @foreach($q->options as $optKey => $optValue)
                                            <button class="quiz-option-btn w-full text-left p-2.5 rounded-lg border border-neutral-700/80 bg-neutral-900/60 hover:border-neutral-500 hover:bg-neutral-800 transition-colors text-xs text-neutral-200 flex items-start gap-2.5 cursor-pointer" data-question-id="{{ $q->id }}" data-option-key="{{ $optKey }}">
                                                <span class="font-bold text-neutral-400">{{ $optKey }}.</span>
                                                <span class="flex-1">{{ $optValue }}</span>
                                            </button>
                                        @endforeach
                                    </div>

                                    <div class="quiz-explanation hidden p-3 rounded-lg bg-neutral-900/80 border border-neutral-700 text-xs text-neutral-300 space-y-1">
                                        <span class="font-semibold text-white block">Explanation:</span>
                                        <p class="leading-relaxed">{{ $q->explanation }}</p>
                                    </div>
                                </div>
                            @endforeach

                            <div class="pt-2 flex justify-end">
                                <button id="submit-quiz-btn" class="w-full py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-md transition-colors cursor-pointer">
                                    Submit Assessment
                                </button>
                            </div>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-neutral-400">No Mind Test quiz available for this publication.</p>
                @endif
            </div>

            <!-- TAB 2: ACTIVITIES (FLASHCARDS & MATCH GAME) -->
            <div id="ai-tab-activities" class="ai-pane hidden space-y-8">
                <!-- Concept Flashcards -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-neutral-800">
                        <div>
                            <h4 class="text-xs font-bold text-white uppercase tracking-wider">Concept Flashcards</h4>
                            <p class="text-[11px] text-neutral-400">Click the card to flip between term & definition</p>
                        </div>
                        <button id="flashcard-shuffle-btn" class="px-2.5 py-1 rounded bg-neutral-800 hover:bg-neutral-700 text-neutral-300 text-xs transition-colors cursor-pointer">
                            Shuffle
                        </button>
                    </div>

                    <div id="flashcard-stage" class="w-full [perspective:1000px] my-4">
                        <div class="flashcard-inner relative w-full h-52 rounded-xl cursor-pointer transition-transform duration-500 [transform-style:preserve-3d] shadow-lg border border-neutral-700 bg-neutral-800">
                            <!-- Front -->
                            <div class="absolute inset-0 w-full h-full rounded-xl p-5 bg-neutral-800 [backface-visibility:hidden] flex flex-col justify-between text-center">
                                <div class="flex justify-between text-[11px] text-neutral-400">
                                    <span class="flashcard-category uppercase">Concept</span>
                                    <span class="flashcard-progress">1 / 8</span>
                                </div>
                                <h4 class="flashcard-term text-lg font-bold text-white my-auto px-2">Term</h4>
                                <div class="text-[10px] text-neutral-400">Click to flip</div>
                            </div>
                            <!-- Back -->
                            <div class="absolute inset-0 w-full h-full rounded-xl p-5 bg-neutral-900 border border-blue-500/40 [backface-visibility:hidden] [transform:rotateY(180deg)] flex flex-col justify-between text-center">
                                <div class="text-[11px] font-semibold text-blue-400">Definition</div>
                                <p class="flashcard-def text-xs text-neutral-200 leading-relaxed my-auto px-2">Meaning</p>
                                <div class="text-[10px] text-blue-400">Click to flip back</div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between mt-3 text-xs">
                            <button id="flashcard-prev-btn" class="px-3 py-1.5 rounded bg-neutral-800 hover:bg-neutral-700 text-white cursor-pointer">‹ Prev</button>
                            <span class="text-[11px] text-neutral-500">Card Navigation</span>
                            <button id="flashcard-next-btn" class="px-3 py-1.5 rounded bg-neutral-800 hover:bg-neutral-700 text-white cursor-pointer">Next ›</button>
                        </div>
                    </div>
                </div>

                <!-- Concept Match Challenge -->
                <div id="match-game-container" class="space-y-3 pt-6 border-t border-neutral-800">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-xs font-bold text-white uppercase tracking-wider">Concept Matching</h4>
                            <p class="text-[11px] text-neutral-400">Pair terms with their matching definitions</p>
                        </div>
                        <div class="flex items-center gap-3 text-xs">
                            <span class="text-neutral-400">Matched: <strong id="match-prog-text" class="text-white">0/8</strong></span>
                            <button id="reset-match-game-btn" class="text-blue-400 hover:underline cursor-pointer">Restart</button>
                        </div>
                    </div>

                    <div id="match-win-banner" class="hidden p-3 rounded-lg bg-emerald-900/50 border border-emerald-700 text-emerald-300 text-center text-xs font-semibold">
                        All concepts successfully matched!
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        <div id="match-terms-list" class="space-y-2"></div>
                        <div id="match-defs-list" class="space-y-2"></div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: RELATED VIDEOS -->
            <div id="ai-tab-videos" class="ai-pane hidden space-y-4">
                <div class="pb-2 border-b border-neutral-800">
                    <h4 class="text-xs font-bold text-white uppercase tracking-wider">Curated Video Lectures</h4>
                    <p class="text-[11px] text-neutral-400">Video tutorials matching chapters in this publication</p>
                </div>

                <div class="space-y-4">
                    @forelse($ebook->youtubeVideos as $video)
                        <div class="rounded-xl border border-neutral-800 bg-neutral-850 overflow-hidden space-y-2">
                            <div class="aspect-video w-full bg-black">
                                <iframe src="{{ $video->embed_url }}" title="{{ $video->title }}" class="w-full h-full" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                            </div>
                            <div class="p-3 space-y-1">
                                <span class="text-[10px] uppercase font-bold text-blue-400 block">{{ $video->chapter_topic }}</span>
                                <h5 class="font-semibold text-xs text-white line-clamp-2 leading-snug">{{ $video->title }}</h5>
                                <div class="pt-1 flex items-center justify-between text-[10px] text-neutral-400">
                                    <span>{{ $video->channel_name }}</span>
                                    <a href="https://www.youtube.com/watch?v={{ $video->video_id }}" target="_blank" class="text-blue-400 hover:underline">Watch on YouTube ↗</a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-neutral-400">No videos curated yet.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

    <!-- ==================== RUNTIME LOGIC ==================== -->
    @php
        $pageQuizQuestions = $ebook->quizzes->first()?->questions
            ->map(fn ($q) => [
                'question' => $q->question,
                'options' => $q->options,
                'correct_answer' => $q->correct_answer,
                'explanation' => $q->explanation,
                'page_reference' => $q->page_reference,
            ])
            ->values()
            ->all() ?? [];
    @endphp
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const pdfUrl = "{{ $ebook->pdf_url }}";
            let reader = null;

            // Group quiz questions into standalone pages keyed by referenced PDF page
            const quizPages = {};
            @json($pageQuizQuestions).forEach(q => {
                if (!q.page_reference) return;
                (quizPages[q.page_reference] ||= []).push(q);
            });

            // 1. Initialize FlipHTML5 Reader Engine
            if (window.PdfFlipbookReader && document.getElementById('flipbook-container')) {
                reader = new window.PdfFlipbookReader('flipbook-container', pdfUrl, {
                    coverUrl: "{{ $ebook->cover_url }}",
                    totalPages: {{ $ebook->total_pages ?? 0 }},
                    quizPages,
                });
                window.reader = reader;

                // Zoom Controls
                document.getElementById('btn-zoom-in')?.addEventListener('click', () => reader.zoomIn());
                document.getElementById('btn-zoom-out')?.addEventListener('click', () => reader.zoomOut());
            }

            // 2. Sound Toggle
            document.getElementById('btn-sound-toggle')?.addEventListener('click', () => {
                if (window.SoundEngine) {
                    window.SoundEngine.enabled = !window.SoundEngine.enabled;
                    document.getElementById('sound-icon-on')?.classList.toggle('hidden', !window.SoundEngine.enabled);
                    document.getElementById('sound-icon-off')?.classList.toggle('hidden', window.SoundEngine.enabled);
                }
            });

            // 3. Thumbnails Modal
            const thumbModal = document.getElementById('thumbnails-modal');
            document.getElementById('btn-thumbnails-toggle')?.addEventListener('click', () => {
                thumbModal?.classList.toggle('hidden');
            });
            document.getElementById('close-thumbnails-btn')?.addEventListener('click', () => {
                thumbModal?.classList.add('hidden');
            });
            thumbModal?.addEventListener('click', (e) => {
                if (e.target === thumbModal) thumbModal.classList.add('hidden');
            });

            // 4. Fullscreen Reading Toggle
            document.getElementById('btn-fullscreen-toggle')?.addEventListener('click', () => {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen().catch(err => {});
                } else {
                    document.exitFullscreen();
                }
            });

            // 5. Slide-Out AI Study Companion Drawer
            const aiDrawer = document.getElementById('ai-study-drawer');
            document.getElementById('btn-open-ai-drawer')?.addEventListener('click', () => {
                aiDrawer?.classList.remove('translate-x-full');
            });
            document.getElementById('close-ai-drawer-btn')?.addEventListener('click', () => {
                aiDrawer?.classList.add('translate-x-full');
            });

            // AI Drawer Tabs Switcher
            const tabBtns = document.querySelectorAll('.ai-tab-btn');
            const tabPanes = document.querySelectorAll('.ai-pane');
            tabBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    tabBtns.forEach(b => {
                        b.classList.remove('active', 'bg-neutral-800', 'text-white', 'border', 'border-neutral-700', 'font-semibold');
                        b.classList.add('text-neutral-400', 'font-medium');
                    });
                    btn.classList.add('active', 'bg-neutral-800', 'text-white', 'border', 'border-neutral-700', 'font-semibold');
                    btn.classList.remove('text-neutral-400', 'font-medium');

                    const target = btn.dataset.tab;
                    tabPanes.forEach(pane => {
                        if (pane.id === target) {
                            pane.classList.remove('hidden');
                        } else {
                            pane.classList.add('hidden');
                        }
                    });
                });
            });

            // 6. Initialize Mind Test Quiz Engine
            if (window.MindTestEngine) {
                new window.MindTestEngine('tab-quiz', {
                    slug: '{{ $ebook->slug }}',
                    submitUrl: '{{ route("books.quiz.submit", $ebook->slug) }}'
                });
            }

            // 7. Initialize Activities Engines
            @php
                $flashcards = $ebook->games->firstWhere('game_type', 'flashcards')?->data ?? [];
                $conceptMatch = $ebook->games->firstWhere('game_type', 'concept_match')?->data ?? [];
            @endphp

            if (window.FlashcardsEngine) {
                new window.FlashcardsEngine('flashcard-stage', @json($flashcards));
            }

            if (window.ConceptMatchEngine) {
                new window.ConceptMatchEngine('match-game-container', @json($conceptMatch));
            }
        });
    </script>
</body>
</html>
