<?php

namespace App\Console\Commands;

use App\Models\Ebook;
use App\Services\PdfCoverService;
use Illuminate\Console\Command;

class GenerateCoversCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'flipbook:generate-covers {--force : Regenerate covers even if already set}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically extract and generate book cover images from Page 1 of all uploaded PDFs';

    /**
     * Execute the console command.
     */
    public function handle(PdfCoverService $coverService): int
    {
        $force = (bool) $this->option('force');
        $query = Ebook::query();

        if (! $force) {
            $query->whereNull('cover_image')->orWhere('cover_image', '');
        }

        $ebooks = $query->get();

        if ($ebooks->isEmpty()) {
            $this->info('All publications already have cover images.');

            return self::SUCCESS;
        }

        $this->info("Processing {$ebooks->count()} publications for cover generation...");

        foreach ($ebooks as $ebook) {
            $fullPdfPath = storage_path('app/public/'.ltrim($ebook->pdf_path, '/'));

            if (! file_exists($fullPdfPath)) {
                $this->warn("PDF not found for eBook #{$ebook->id} ({$ebook->title}) at {$fullPdfPath}");

                continue;
            }

            $this->line("Extracting cover for: {$ebook->title}...");
            $coverPath = $coverService->generateCoverFromPdf($fullPdfPath, $ebook->slug);

            if ($coverPath) {
                $ebook->update(['cover_image' => $coverPath]);
                $this->info("✓ Generated cover for '{$ebook->title}' -> {$coverPath}");
            } else {
                $this->error("✗ Failed to generate cover for '{$ebook->title}'");
            }
        }

        $this->info('Cover generation complete.');

        return self::SUCCESS;
    }
}
