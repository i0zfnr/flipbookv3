<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessEbookJob;
use App\Models\Ebook;
use App\Services\AiLearningService;
use App\Services\EnhancedPdfService;
use App\Services\PdfCoverService;
use App\Services\PdfExtractorService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BookManagementController extends Controller
{
    /**
     * Show the eBook upload form.
     */
    public function create(): View
    {
        return view('dashboard.upload');
    }

    /**
     * Handle the upload of a new eBook PDF.
     */
    public function store(Request $request, PdfExtractorService $pdfExtractor, AiLearningService $aiService, PdfCoverService $coverService): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:51200'], // 50MB max
            'cover_file' => ['nullable', 'image', 'max:5120'], // 5MB max
            'auto_cover_base64' => ['nullable', 'string'],
        ]);

        $user = Auth::user();

        // Store PDF in storage/app/public/ebooks
        $pdfPath = $request->file('pdf_file')->store('ebooks', 'public');

        // Optional custom cover image or client rendered cover
        $coverPath = null;
        if ($request->hasFile('cover_file')) {
            $coverPath = $request->file('cover_file')->store('covers', 'public');
        } elseif (! empty($request->input('auto_cover_base64'))) {
            $coverPath = $coverService->saveBase64Cover($request->input('auto_cover_base64'), Str::slug($validated['title']));
        }

        $ebook = Ebook::create([
            'user_id' => $user?->id,
            'title' => $validated['title'],
            'author' => $validated['author'] ?? $user?->name,
            'category' => $validated['category'],
            'description' => $validated['description'] ?? '',
            'pdf_path' => $pdfPath,
            'cover_image' => $coverPath,
            'status' => 'processing',
        ]);

        // Run processing synchronously or queue
        try {
            dispatch_sync(new ProcessEbookJob($ebook));

            return redirect()->route('dashboard.books.show', $ebook->id)
                ->with('success', 'eBook uploaded and enriched. Review what AI added below, then download the enhanced PDF.');
        } catch (Exception $e) {
            return redirect()->route('dashboard.books.show', $ebook->id)
                ->with('warning', 'eBook uploaded! Background AI processing is finalizing: '.$e->getMessage());
        }
    }

    /**
     * Show eBook details, AI review, and configuration.
     */
    public function show(int $id): View
    {
        $ebook = Ebook::where('id', $id)
            ->with(['quizzes.questions', 'games', 'youtubeVideos', 'pages'])
            ->firstOrFail();

        return view('dashboard.show', compact('ebook'));
    }

    /**
     * Trigger manual AI re-generation.
     */
    public function triggerAi(int $id, AiLearningService $aiService, EnhancedPdfService $enhancedPdf): RedirectResponse
    {
        $ebook = Ebook::findOrFail($id);

        try {
            $aiService->processEbook($ebook);
            $enhancedPdf->invalidate($ebook);

            return back()->with('success', 'AI learning content (Mind Test, Games, YouTube Research) re-generated. The enhanced study guide will rebuild on download.');
        } catch (Exception $e) {
            return back()->with('error', 'AI Generation error: '.$e->getMessage());
        }
    }

    /**
     * Update eBook details or publish status.
     */
    public function update(int $id, Request $request): RedirectResponse
    {
        $ebook = Ebook::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:draft,published'],
        ]);

        $ebook->update($validated);

        return back()->with('success', 'eBook updated successfully!');
    }

    /**
     * Delete an eBook.
     */
    public function destroy(int $id): RedirectResponse
    {
        $ebook = Ebook::findOrFail($id);

        // Delete physical files
        if (! empty($ebook->pdf_path) && Storage::disk('public')->exists($ebook->pdf_path)) {
            Storage::disk('public')->delete($ebook->pdf_path);
        }

        if (! empty($ebook->cover_image) && Storage::disk('public')->exists($ebook->cover_image)) {
            Storage::disk('public')->delete($ebook->cover_image);
        }

        $ebook->delete();

        return redirect()->route('dashboard.index')
            ->with('success', 'eBook removed successfully.');
    }
}
