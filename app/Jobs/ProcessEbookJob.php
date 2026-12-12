<?php

namespace App\Jobs;

use App\Models\Ebook;
use App\Services\AiLearningService;
use App\Services\EnhancedPdfService;
use App\Services\PdfCoverService;
use App\Services\PdfExtractorService;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessEbookJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public Ebook $ebook) {}

    /**
     * Execute the job.
     */
    public function handle(PdfExtractorService $pdfExtractor, AiLearningService $aiService, PdfCoverService $coverService, EnhancedPdfService $enhancedPdf): void
    {
        try {
            $this->ebook->update(['status' => 'processing']);

            $fullPdfPath = storage_path('app/public/'.ltrim($this->ebook->pdf_path, '/'));

            if (file_exists($fullPdfPath)) {
                // 1. Automatically generate cover from page 1 if not already set
                if (empty($this->ebook->cover_image) || ! file_exists(storage_path('app/public/'.ltrim($this->ebook->cover_image, '/')))) {
                    $coverPath = $coverService->generateCoverFromPdf($fullPdfPath, $this->ebook->slug);
                    if ($coverPath) {
                        $this->ebook->update(['cover_image' => $coverPath]);
                    }
                }

                $extracted = $pdfExtractor->extract($fullPdfPath);

                $this->ebook->update([
                    'total_pages' => $extracted['total_pages'],
                ]);

                // Save individual pages
                foreach ($extracted['pages'] as $pageNumber => $textContent) {
                    $this->ebook->pages()->updateOrCreate(
                        ['page_number' => $pageNumber],
                        ['text_content' => $textContent]
                    );
                }
            }

            // Run AI Enrichment (Quizzes, Games, YouTube Research)
            $aiService->processEbook($this->ebook);

            // Any cached enhanced PDF is now stale
            $enhancedPdf->invalidate($this->ebook);

            $this->ebook->update(['status' => 'published']);
        } catch (Exception $e) {
            Log::error("Failed to process ebook {$this->ebook->id}: ".$e->getMessage());
            $this->ebook->update(['status' => 'published']); // ensure still readable even if AI warning occurs
        }
    }
}
