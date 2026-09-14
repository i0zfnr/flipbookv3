<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;

class PdfExtractorService
{
    protected Parser $parser;

    public function __construct()
    {
        $this->parser = new Parser;
    }

    /**
     * Extract text and metadata from a PDF file.
     *
     * @return array{total_pages: int, pages: array<int, string>}
     */
    public function extract(string $absolutePdfPath): array
    {
        try {
            $pdf = $this->parser->parseFile($absolutePdfPath);
            $pages = $pdf->getPages();
            $totalPages = count($pages);

            $extractedPages = [];
            foreach ($pages as $index => $page) {
                $pageNumber = $index + 1;
                $text = trim($page->getText());
                $extractedPages[$pageNumber] = $text;
            }

            return [
                'total_pages' => $totalPages > 0 ? $totalPages : 1,
                'pages' => $extractedPages,
            ];
        } catch (Exception $e) {
            Log::warning("PDF parsing warning: {$e->getMessage()}");

            return [
                'total_pages' => 1,
                'pages' => [1 => 'Content could not be parsed as text.'],
            ];
        }
    }
}
