<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class PdfCoverService
{
    /**
     * Automatically extract and generate a book cover image from Page 1 of a PDF.
     *
     * @param  string  $absolutePdfPath  Full path to the PDF on disk
     * @param  string  $slug  Ebook slug identifier
     * @return string|null Relative storage path (e.g. 'covers/{slug}.jpg') or null on failure
     */
    public function generateCoverFromPdf(string $absolutePdfPath, string $slug): ?string
    {
        if (! file_exists($absolutePdfPath)) {
            Log::warning("PdfCoverService: PDF file not found at {$absolutePdfPath}");

            return null;
        }

        // Ensure covers directory exists
        Storage::disk('public')->makeDirectory('covers');

        $relativeCoverPath = "covers/{$slug}.jpg";
        $absoluteCoverPath = storage_path("app/public/{$relativeCoverPath}");
        $scriptPath = base_path('scripts/generate-pdf-cover.mjs');

        if (! file_exists($scriptPath)) {
            Log::warning("PdfCoverService: Cover script not found at {$scriptPath}");

            return null;
        }

        try {
            $process = new Process([
                'node',
                $scriptPath,
                $absolutePdfPath,
                $absoluteCoverPath,
                '1.5',
            ]);

            $process->setTimeout(60);
            $process->run();

            if (! $process->isSuccessful()) {
                Log::warning('PdfCoverService script warning: '.$process->getErrorOutput());
            }

            if (file_exists($absoluteCoverPath) && filesize($absoluteCoverPath) > 500) {
                return $relativeCoverPath;
            }

            return null;
        } catch (Exception $e) {
            Log::error('PdfCoverService exception: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Save a base64 encoded image data URL (e.g. from client-side canvas render).
     */
    public function saveBase64Cover(string $base64Data, string $slug): ?string
    {
        try {
            if (preg_match('/^data:image\/(\w+);base64,/', $base64Data, $type)) {
                $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
                $type = strtolower($type[1]); // jpg, png, etc

                $data = base64_decode($base64Data);

                if ($data === false) {
                    return null;
                }

                $extension = ($type === 'png') ? 'png' : 'jpg';
                $relativeCoverPath = "covers/{$slug}.{$extension}";

                Storage::disk('public')->put($relativeCoverPath, $data);

                return $relativeCoverPath;
            }

            return null;
        } catch (Exception $e) {
            Log::warning('PdfCoverService base64 save error: '.$e->getMessage());

            return null;
        }
    }
}
