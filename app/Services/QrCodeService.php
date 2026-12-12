<?php

namespace App\Services;

use App\Models\Ebook;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Generates a per-book QR code that opens the AI Study Companion for that book.
 *
 * The QR encodes the book's reader URL with `?study=1` so the scanner lands on
 * the reader with the study drawer already open. The PNG is generated once and
 * cached in storage/app/public/qr/{slug}.png.
 */
class QrCodeService
{
    public function ensure(Ebook $ebook): ?string
    {
        $relative = $this->relativePath($ebook);
        $disk = Storage::disk('public');

        if (! $disk->exists($relative)) {
            $contents = $this->build($ebook);

            if ($contents === null) {
                return null;
            }

            $disk->put($relative, $contents);
        }

        return $relative;
    }

    public function url(Ebook $ebook): string
    {
        return Storage::disk('public')->url($this->ensure($ebook));
    }

    public function relativePath(Ebook $ebook): string
    {
        return "qr/{$ebook->slug}.png";
    }

    protected function build(Ebook $ebook): ?string
    {
        try {
            $writer = new Writer(new GDLibRenderer(size: 420, margin: 4));

            return $writer->writeString($this->studyUrl($ebook));
        } catch (\Throwable $e) {
            Log::error("QR code generation failed for ebook {$ebook->id}: {$e->getMessage()}");

            return null;
        }
    }

    protected function studyUrl(Ebook $ebook): string
    {
        return URL::route('books.show', ['slug' => $ebook->slug], absolute: true).'?study=1';
    }
}
