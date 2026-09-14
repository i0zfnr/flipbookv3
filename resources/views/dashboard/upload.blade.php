@extends('layouts.app', ['title' => 'Upload Publication - FlipAI Studio'])

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
    <div class="flex items-center justify-between border-b border-gray-200 pb-4">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Upload PDF Publication</h1>
            <p class="text-xs text-gray-500 mt-0.5">The PDF will be published in its authentic layout with two-page spread flipbook viewing.</p>
        </div>
        <a href="{{ route('dashboard.index') }}" class="px-3 py-1.5 rounded-lg bg-white hover:bg-gray-50 text-gray-700 text-xs font-medium border border-gray-300 transition-colors">
            ← Back
        </a>
    </div>

    @if ($errors->any())
        <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
            @foreach ($errors->all() as $error)
                <div>• {{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('dashboard.books.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <!-- PDF Upload Zone -->
        <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-gray-700">Source PDF File <span class="text-rose-600">*</span></label>
            <div id="drop-zone" class="border-2 border-dashed border-gray-300 hover:border-blue-600 bg-white rounded-xl p-8 text-center transition-colors cursor-pointer group">
                <input type="file" name="pdf_file" id="pdf_file" accept=".pdf" required class="hidden">
                <div class="space-y-2">
                    <div class="w-12 h-12 rounded-lg bg-blue-50 text-blue-700 mx-auto flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-gray-900 block">Click to choose a PDF or drag and drop</span>
                        <span class="text-[11px] text-gray-500 block">Max file size: 50MB</span>
                    </div>
                    <div id="file-info" class="hidden inline-flex items-center gap-2 px-3 py-1 rounded-md bg-blue-50 text-blue-800 text-xs font-medium">
                        <span id="file-name">filename.pdf</span>
                        <span id="file-size" class="text-gray-500 text-[10px]"></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Metadata Fields -->
        <div class="bg-white border border-gray-200 p-6 rounded-xl space-y-4 shadow-xs">
            <div class="space-y-1">
                <label for="title" class="block text-xs font-semibold text-gray-700">Title <span class="text-rose-600">*</span></label>
                <input type="text" name="title" id="title" value="{{ old('title') }}" placeholder="e.g. DBM30263 Introduction to Statistics" required class="w-full px-3 py-2 rounded-lg bg-white border border-gray-300 text-gray-900 text-xs focus:outline-none focus:border-blue-600">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label for="category" class="block text-xs font-semibold text-gray-700">Category / Discipline <span class="text-rose-600">*</span></label>
                    <input type="text" name="category" id="category" value="{{ old('category', 'Mathematics & Statistics') }}" required class="w-full px-3 py-2 rounded-lg bg-white border border-gray-300 text-gray-900 text-xs focus:outline-none focus:border-blue-600">
                </div>

                <div class="space-y-1">
                    <label for="author" class="block text-xs font-semibold text-gray-700">Author / Department</label>
                    <input type="text" name="author" id="author" value="{{ old('author') }}" placeholder="e.g. Politeknik Academic Board" class="w-full px-3 py-2 rounded-lg bg-white border border-gray-300 text-gray-900 text-xs focus:outline-none focus:border-blue-600">
                </div>
            </div>

            <div class="space-y-1">
                <label for="description" class="block text-xs font-semibold text-gray-700">Description</label>
                <textarea name="description" id="description" rows="3" placeholder="Brief outline of syllabus or content..." class="w-full px-3 py-2 rounded-lg bg-white border border-gray-300 text-gray-900 text-xs focus:outline-none focus:border-blue-600">{{ old('description') }}</textarea>
            </div>

            <!-- Auto Cover Extraction Preview -->
            <div id="auto-cover-box" class="hidden p-4 rounded-xl bg-blue-50/60 border border-blue-200/80 flex items-center gap-4 transition-all">
                <div class="w-16 h-22 rounded-lg border border-blue-200 overflow-hidden bg-white shadow-xs shrink-0 flex items-center justify-center">
                    <canvas id="cover-preview-canvas" class="w-full h-full object-cover"></canvas>
                </div>
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-1.5 text-xs font-semibold text-blue-900">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Cover automatically extracted from Page 1</span>
                    </div>
                    <p class="text-[11px] text-gray-500 leading-normal">The system automatically read your eBook's first page and generated this publication cover thumbnail. You may also upload a custom cover file below if desired.</p>
                </div>
                <input type="hidden" name="auto_cover_base64" id="auto_cover_base64">
            </div>

            <div class="space-y-1">
                <label for="cover_file" class="block text-xs font-semibold text-gray-700">Custom Cover Override (Optional)</label>
                <input type="file" name="cover_file" id="cover_file" accept="image/*" class="w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200">
            </div>
        </div>

        <!-- Submit -->
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('dashboard.index') }}" class="px-4 py-2 rounded-lg text-xs font-medium text-gray-600 hover:text-gray-900">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold shadow-sm transition-colors">
                Publish Publication
            </button>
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
                dropZone.classList.add('border-blue-600', 'bg-blue-50/20');
            });

            dropZone.addEventListener('dragleave', () => {
                dropZone.classList.remove('border-blue-600', 'bg-blue-50/20');
            });

            dropZone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropZone.classList.remove('border-blue-600', 'bg-blue-50/20');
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

                // Automatic Cover Extraction Preview via PDF.js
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
