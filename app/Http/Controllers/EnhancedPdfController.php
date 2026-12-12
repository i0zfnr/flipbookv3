<?php

namespace App\Http\Controllers;

use App\Models\Ebook;
use App\Services\EnhancedPdfService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnhancedPdfController extends Controller
{
    /**
     * Download the AI-enhanced PDF (original pages plus learning appendix).
     */
    public function download(string $slug, EnhancedPdfService $enhancedPdf): StreamedResponse
    {
        $ebook = Ebook::where('slug', $slug)->firstOrFail();
        $path = $enhancedPdf->ensure($ebook);

        abort_if($path === null, 404, 'The enhanced study guide is not available for this publication.');

        return Storage::disk('public')->download($path, "{$ebook->slug}-enhanced-study-guide.pdf");
    }
}
