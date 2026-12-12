@extends('layouts.app', ['title' => 'Upload Publication - FlipAI Studio'])

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
    <div class="flex items-end justify-between gap-4 border-b border-line pb-5">
        <div class="space-y-1.5">
            <h1 class="font-display text-2xl font-bold text-ink">Upload a PDF publication</h1>
            <p class="text-sm text-muted">The PDF keeps its original layout. AI then adds a quiz, video links, and activities, which you can review before downloading the enhanced PDF.</p>
        </div>
        <a href="{{ route('dashboard.index') }}" class="btn btn-secondary btn-sm">Back</a>
    </div>

    @if ($errors->any())
        <div class="p-3.5 rounded-md border border-danger/30 bg-danger/10 text-xs text-ink space-y-1">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('dashboard.books.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <div class="space-y-2">
            <label class="field" for="pdf_file">Source PDF file <span class="text-danger">*</span></label>
            <div id="drop-zone" class="border border-dashed border-line-strong hover:border-accent bg-sunken rounded-lg p-8 text-center transition-colors cursor-pointer">
                <input type="file" name="pdf_file" id="pdf_file" accept=".pdf" required class="hidden">
                <div class="space-y-2">
                    <div class="w-10 h-10 rounded-md border border-line bg-raised text-muted mx-auto flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-sm font-semibold text-ink block">Choose a PDF or drag it here</span>
                        <span class="text-xs text-muted block mt-0.5">Maximum 50 MB</span>
                    </div>
                    <div id="file-info" class="hidden inline-flex items-center gap-2 px-3 py-1 rounded-md bg-accent-soft text-ink text-xs font-medium">
                        <span id="file-name">filename.pdf</span>
                        <span id="file-size" class="text-muted text-[10px]"></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card p-6 space-y-4">
            <div>
                <label for="title" class="field">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" id="title" value="{{ old('title') }}" placeholder="e.g. DBM30263 Introduction to Statistics" required class="input">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="category" class="field">Category <span class="text-danger">*</span></label>
                    <input type="text" name="category" id="category" value="{{ old('category', 'Mathematics & Statistics') }}" required class="input">
                </div>
                <div>
                    <label for="author" class="field">Author / department</label>
                    <input type="text" name="author" id="author" value="{{ old('author') }}" placeholder="e.g. Politeknik Academic Board" class="input">
                </div>
            </div>

            <div>
                <label for="description" class="field">Description</label>
                <textarea name="description" id="description" rows="3" placeholder="Brief outline of content" class="input">{{ old('description') }}</textarea>
            </div>

            <div id="auto-cover-box" class="hidden p-4 rounded-lg bg-sunken border border-line flex items-center gap-4">
                <div class="w-16 h-22 rounded border border-line overflow-hidden bg-raised shrink-0 flex items-center justify-center">
                    <canvas id="cover-preview-canvas" class="w-full h-full object-cover"></canvas>
                </div>
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-1.5 text-xs font-semibold text-ink">
                        <svg class="w-4 h-4 text-ok shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Cover extracted from page 1</span>
                    </div>
                    <p class="text-[11px] text-muted leading-normal">First page used as the cover thumbnail. You can replace it with a custom image below.</p>
                </div>
                <input type="hidden" name="auto_cover_base64" id="auto_cover_base64">
            </div>

            <div>
                <label for="cover_file" class="field">Custom cover (optional)</label>
                <input type="file" name="cover_file" id="cover_file" accept="image/*" class="w-full text-xs text-muted file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-line-strong file:text-xs file:font-medium file:bg-raised file:text-ink hover:file:bg-sunken">
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('dashboard.index') }}" class="btn btn-ghost btn-md">Cancel</a>
            <button type="submit" class="btn btn-primary btn-md">Publish &amp; enrich</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const dropZone = document.getElementById('drop-zone');
        const fileInput = document.getElementById('pdf_file');
        const fileInfo = document.getElementById('file-info');
        const fileName = document.getElementById('file-name');
        const fileSize = document.getElementById('file-size');

        if (dropZone && fileInput) {
            dropZone.addEventListener('click', () => fileInput.click());

            dropZone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropZone.classList.add('border-accent');
            });

            dropZone.addEventListener('dragleave', () => {
                dropZone.classList.remove('border-accent');
            });

            dropZone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropZone.classList.remove('border-accent');
                if (e.dataTransfer.files.length) {
                    fileInput.files = e.dataTransfer.files;
                    handleFileSelection(e.dataTransfer.files[0]);
                }
            });

            fileInput.addEventListener('change', () => {
                if (fileInput.files.length) {
                    handleFileSelection(fileInput.files[0]);
                }
            });

            async function handleFileSelection(file) {
                if (!file) return;
                fileInfo.classList.remove('hidden');
                fileName.textContent = file.name;
                const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
                fileSize.textContent = `(${sizeMB} MB)`;

                const titleInput = document.getElementById('title');
                if (titleInput && !titleInput.value) {
                    const cleanName = file.name.replace(/\.[^/.]+$/, "").replace(/[-_]/g, " ");
                    titleInput.value = cleanName.charAt(0).toUpperCase() + cleanName.slice(1);
                }

                try {
                    const autoCoverBox = document.getElementById('auto-cover-box');
                    const canvas = document.getElementById('cover-preview-canvas');
                    const hiddenInput = document.getElementById('auto_cover_base64');

                    if (window.pdfjsLib && canvas && autoCoverBox) {
                        const buffer = await file.arrayBuffer();
                        const pdfDoc = await window.pdfjsLib.getDocument({ data: new Uint8Array(buffer) }).promise;
                        const page = await pdfDoc.getPage(1);
                        const viewport = page.getViewport({ scale: 0.6 });

                        canvas.width = viewport.width;
                        canvas.height = viewport.height;
                        const ctx = canvas.getContext('2d');
                        ctx.fillStyle = '#FFFFFF';
                        ctx.fillRect(0, 0, canvas.width, canvas.height);

                        await page.render({
                            canvasContext: ctx,
                            viewport: viewport,
                        }).promise;

                        hiddenInput.value = canvas.toDataURL('image/jpeg', 0.9);
                        autoCoverBox.classList.remove('hidden');
                    }
                } catch (err) {
                    console.log('Client auto-cover notice:', err);
                }
            }
        }
    });
</script>
@endpush
