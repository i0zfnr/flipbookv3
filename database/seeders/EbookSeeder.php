<?php

namespace Database\Seeders;

use App\Models\Ebook;
use App\Models\User;
use App\Services\AiLearningService;
use App\Services\BookPdfGeneratorService;
use App\Services\PdfExtractorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class EbookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ensure directories exist
        File::ensureDirectoryExists(public_path('images'));
        File::ensureDirectoryExists(public_path('audio'));
        File::ensureDirectoryExists(storage_path('app/public/ebooks'));
        File::ensureDirectoryExists(storage_path('app/public/covers'));

        // 1. Create Default Publisher
        $publisher = User::firstOrCreate(
            ['email' => 'publisher@flipbook.com'],
            [
                'name' => 'Department of Mathematics, Science & Computer',
                'password' => Hash::make('password123'),
            ]
        );

        // Download or copy cover
        $coverPath = 'covers/dbm30263_cover.jpg';
        $fullCoverPath = storage_path('app/public/'.$coverPath);

        try {
            $remoteCover = @file_get_contents('https://online.fliphtml5.com/ebook22200/atpl/files/shot.jpg');
            if ($remoteCover && strlen($remoteCover) > 500) {
                file_put_contents($fullCoverPath, $remoteCover);
            }
        } catch (\Throwable $e) {
            // Ignore
        }

        // Generate authentic multi-page PDF for DBM30263
        $pdfRelativePath = 'ebooks/dbm30263_introduction_to_statistics.pdf';
        $fullPdfPath = storage_path('app/public/'.$pdfRelativePath);

        $pdfGenerator = new BookPdfGeneratorService;
        $pdfGenerator->generateStatisticsBook($fullPdfPath);

        // Extract text page-by-page from the newly generated PDF
        $extractor = new PdfExtractorService;
        $extracted = $extractor->extract($fullPdfPath);

        // 2. Create DBM30263 Introduction to Statistics eBook
        $ebook = Ebook::updateOrCreate(
            ['slug' => 'dbm30263-introduction-to-statistics'],
            [
                'user_id' => $publisher->id,
                'title' => 'DBM30263 Introduction To Statistics',
                'description' => 'Comprehensive modular learning guide for DBM30263 Introduction to Statistics at Malaysian Polytechnics. Covers fundamental concepts, grouped frequency distributions, measures of central tendency, dispersion, correlation, and simple linear regression analysis.',
                'author' => 'Politeknik Sultan Salahuddin Abdul Aziz Shah',
                'category' => 'Mathematics & Statistics',
                'pdf_path' => $pdfRelativePath,
                'cover_image' => file_exists($fullCoverPath) ? $coverPath : null,
                'total_pages' => $extracted['total_pages'],
                'status' => 'published',
                'views_count' => 1420,
                'settings' => [
                    'enable_sound' => true,
                    'direction' => 'ltr',
                ],
            ]
        );

        // Seed extracted page text for internal AI processing & search
        foreach ($extracted['pages'] as $pageNumber => $text) {
            $ebook->pages()->updateOrCreate(
                ['page_number' => $pageNumber],
                ['text_content' => $text]
            );
        }

        // 3. Trigger AI Enrichment to generate Quizzes, Games, and YouTube hub
        $aiService = app(AiLearningService::class);
        $aiService->processEbook($ebook);

        // 4. Create second showcase eBook: "Modern Web Engineering"
        $secondPdfPath = 'ebooks/modern_web_engineering.pdf';
        $this->generateSampleWebPdf(storage_path('app/public/'.$secondPdfPath));

        $secondExtracted = $extractor->extract(storage_path('app/public/'.$secondPdfPath));

        $secondEbook = Ebook::updateOrCreate(
            ['slug' => 'modern-web-engineering-fullstack-guide'],
            [
                'user_id' => $publisher->id,
                'title' => 'Modern Web Engineering: Fullstack Architecture with Laravel & Tailwind CSS',
                'description' => 'Architecting resilient, high-speed modern web applications. Deep dive into component-driven styling, state management, queue workers, and AI agents integration.',
                'author' => 'Cloud & Software Engineering Guild',
                'category' => 'Computer Science & Software',
                'pdf_path' => $secondPdfPath,
                'cover_image' => null,
                'total_pages' => $secondExtracted['total_pages'],
                'status' => 'published',
                'views_count' => 890,
                'settings' => [
                    'enable_sound' => true,
                    'direction' => 'ltr',
                ],
            ]
        );

        foreach ($secondExtracted['pages'] as $pageNumber => $text) {
            $secondEbook->pages()->updateOrCreate(
                ['page_number' => $pageNumber],
                ['text_content' => $text]
            );
        }

        $aiService->processEbook($secondEbook);
    }

    /**
     * Generate second sample PDF.
     */
    protected function generateSampleWebPdf(string $outputPath): void
    {
        $stream = "%PDF-1.4\n";
        $stream .= "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n";
        $stream .= "2 0 obj << /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >> endobj\n";
        $stream .= "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 5 0 R /Resources << /Font << /F1 7 0 R >> >> >> endobj\n";
        $stream .= "4 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 6 0 R /Resources << /Font << /F1 7 0 R >> >> >> endobj\n";
        $stream .= "5 0 obj << /Length 130 >> stream\nBT /F1 22 Tf 80 700 Td (Modern Web Engineering with Laravel) Tj ET\nBT /F1 12 Tf 80 650 Td (Fullstack Architecture & Design Systems) Tj ET\nendstream\nendobj\n";
        $stream .= "6 0 obj << /Length 130 >> stream\nBT /F1 18 Tf 80 700 Td (Chapter 1: Component Design & Tailwind) Tj ET\nBT /F1 12 Tf 80 650 Td (Building Responsive Reactive Interfaces) Tj ET\nendstream\nendobj\n";
        $stream .= "7 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n";
        $stream .= "xref\n0 8\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000119 00000 n \n0000000241 00000 n \n0000000363 00000 n \n0000000543 00000 n \n0000000723 00000 n \ntrailer << /Size 8 /Root 1 0 R >>\nstartxref\n799\n%%EOF";

        file_put_contents($outputPath, $stream);
    }
}
