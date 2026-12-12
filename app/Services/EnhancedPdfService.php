<?php

namespace App\Services;

use App\Models\Ebook;
use Exception;
use FPDF;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use setasign\Fpdi\Fpdi;

class EnhancedPdfService
{
    public function __construct(private readonly QrCodeService $qrCodes) {}

    /**
     * Return the storage-relative path of the enhanced PDF, building it when missing.
     *
     * The enhanced PDF keeps every original page untouched and appends an AI
     * learning appendix (quiz, answers, activities, video links).
     */
    public function ensure(Ebook $ebook): ?string
    {
        $relativePath = $this->relativePath($ebook);
        $disk = Storage::disk('public');

        if (! $disk->exists($relativePath)) {
            $contents = $this->build($ebook);

            if ($contents === null) {
                return null;
            }

            $disk->put($relativePath, $contents);
        }

        return $relativePath;
    }

    /**
     * Delete a cached enhanced PDF so it is rebuilt with fresh AI output.
     */
    public function invalidate(Ebook $ebook): void
    {
        Storage::disk('public')->delete($this->relativePath($ebook));
    }

    public function relativePath(Ebook $ebook): string
    {
        return "enhanced/{$ebook->slug}.pdf";
    }

    /**
     * Build the enhanced PDF and return it as a binary string.
     */
    protected function build(Ebook $ebook): ?string
    {
        $source = storage_path('app/public/'.ltrim($ebook->pdf_path, '/'));
        $ebook->loadMissing(['quizzes.questions', 'games', 'youtubeVideos']);

        try {
            $pdf = new Fpdi('P', 'mm', 'A4');
            $pdf->SetTitle($ebook->title.' - Enhanced Study Guide');
            $pdf->SetAuthor($ebook->author ?: 'FlipAI');
            $pdf->SetCreator('FlipAI');

            if (! $this->importOriginalPages($pdf, $source)) {
                return null;
            }

            $this->writeAppendix($pdf, $ebook);

            return $pdf->Output('S');
        } catch (Exception $e) {
            Log::error("Enhanced PDF build failed for ebook {$ebook->id}: {$e->getMessage()}");

            return null;
        }
    }

    /**
     * Import every original PDF page into the FPDI document.
     */
    protected function importOriginalPages(Fpdi $pdf, string $source): bool
    {
        if (! is_file($source)) {
            return false;
        }

        try {
            $pageCount = $pdf->setSourceFile($source);

            for ($page = 1; $page <= $pageCount; $page++) {
                $template = $pdf->ImportPage($page);
                $size = $pdf->getTemplateSize($template);
                $orientation = $size['width'] > $size['height'] ? 'L' : 'P';

                $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                $pdf->useTemplate($template, 0, 0, $size['width'], $size['height']);
            }

            return true;
        } catch (Exception $e) {
            Log::warning("Enhanced PDF could not import original pages: {$e->getMessage()}");

            return false;
        }
    }

    /**
     * Append the AI-generated learning companion.
     */
    protected function writeAppendix(FPDF $pdf, Ebook $ebook): void
    {
        $pdf->SetFont('Helvetica', '', 11);
        $pdf->AddPage();
        $pdf->SetTextColor(140, 28, 19);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(0, 8, 'AI LEARNING COMPANION', 0, 1, 'L');
        $pdf->SetTextColor(26, 23, 20);
        $pdf->SetFont('Helvetica', 'B', 22);
        $pdf->MultiCell(0, 10, $this->text($ebook->title), 0, 'L');
        $pdf->Ln(2);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(87, 81, 74);
        $pdf->Cell(0, 6, $this->text(trim(($ebook->author ?: 'Publisher').' · '.$ebook->category)), 0, 1, 'L');
        $pdf->Ln(6);

        $pdf->SetDrawColor(226, 220, 208);
        $pdf->Line(18, $pdf->GetY(), 192, $pdf->GetY());
        $pdf->Ln(8);

        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(87, 81, 74);
        $note = 'The original pages above are unchanged. This appendix was added by AI to support study and retention.';
        $pdf->MultiCell(0, 5, $this->text($note), 0, 'L');

        $this->writeQrBlock($pdf, $ebook);

        $this->writeQuizSection($pdf, $ebook);
        $this->writeVideoSection($pdf, $ebook);
        $this->writeActivitySection($pdf, $ebook);
    }

    protected function writeQrBlock(FPDF $pdf, Ebook $ebook): void
    {
        $relative = $this->qrCodes->ensure($ebook);

        if ($relative === null) {
            return;
        }

        $path = storage_path('app/public/'.ltrim($relative, '/'));
        $url = URL::route('books.show', ['slug' => $ebook->slug], absolute: true).'?study=1';

        $pdf->Ln(6);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetTextColor(26, 23, 20);
        $pdf->Cell(0, 6, $this->text('Scan to study on your phone'), 0, 1, 'C');

        $size = 42;
        $x = (210 - $size) / 2;
        $pdf->Image($path, $x, $pdf->GetY(), $size, $size, 'PNG', $url);
        $pdf->SetY($pdf->GetY() + $size + 2);

        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetTextColor(87, 81, 74);
        $pdf->MultiCell(0, 4.5, $this->text('Opens the AI Study Companion: mind test, video lectures, and flashcards for this book.'), 0, 'C');
        $pdf->Ln(4);
    }

    protected function writeQuizSection(FPDF $pdf, Ebook $ebook): void
    {
        $quiz = $ebook->quizzes->first();

        if (! $quiz || $quiz->questions->isEmpty()) {
            return;
        }

        $this->sectionHeading($pdf, 'Mind Test');
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(87, 81, 74);
        $pdf->MultiCell(0, 5, $this->text($quiz->description ?: 'Check your recall of the key concepts.'), 0, 'L');
        $pdf->Ln(3);

        foreach ($quiz->questions as $index => $question) {
            $this->ensureSpace($pdf, 55);

            $pdf->SetFont('Helvetica', 'B', 11);
            $pdf->SetTextColor(26, 23, 20);
            $pdf->MultiCell(0, 6, $this->text(($index + 1).'. '.$question->question), 0, 'L');

            $pdf->SetFont('Helvetica', '', 10);
            $pdf->SetTextColor(51, 65, 85);

            foreach (($question->options ?? []) as $key => $option) {
                $pdf->MultiCell(0, 5, $this->text("{$key}. {$option}"), 0, 'L');
            }

            $pdf->SetFont('Helvetica', 'B', 9);
            $pdf->SetTextColor(47, 107, 60);
            $pdf->MultiCell(0, 5, $this->text('Answer: '.$question->correct_answer), 0, 'L');

            if ($question->explanation) {
                $pdf->SetFont('Helvetica', 'I', 9);
                $pdf->SetTextColor(87, 81, 74);
                $pdf->MultiCell(0, 5, $this->text($question->explanation), 0, 'L');
            }

            $pdf->Ln(3);
        }
    }

    protected function writeVideoSection(FPDF $pdf, Ebook $ebook): void
    {
        if ($ebook->youtubeVideos->isEmpty()) {
            return;
        }

        $this->sectionHeading($pdf, 'Related Video Lectures');

        foreach ($ebook->youtubeVideos as $video) {
            $this->ensureSpace($pdf, 30);

            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetTextColor(140, 28, 19);
            $pdf->MultiCell(0, 4.5, $this->text(strtoupper($video->chapter_topic)), 0, 'L');

            $pdf->SetFont('Helvetica', 'B', 10);
            $pdf->SetTextColor(26, 23, 20);
            $pdf->MultiCell(0, 5.5, $this->text($video->title), 0, 'L');

            $url = 'https://www.youtube.com/watch?v='.$video->video_id;
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->SetTextColor(30, 64, 175);
            $pdf->Cell(0, 5, $this->text('Watch: '.$url), 0, 1, 'L', false, $url);

            $pdf->SetTextColor(87, 81, 74);
            $pdf->SetFont('Helvetica', 'I', 8);
            $pdf->MultiCell(0, 4.5, $this->text($video->channel_name ?: 'Educational Partner'), 0, 'L');
            $pdf->Ln(2);
        }
    }

    protected function writeActivitySection(FPDF $pdf, Ebook $ebook): void
    {
        $flashcards = $ebook->games->firstWhere('game_type', 'flashcards')?->data ?? [];

        if (empty($flashcards)) {
            return;
        }

        $this->sectionHeading($pdf, 'Core Concept Flashcards');

        foreach ($flashcards as $card) {
            $this->ensureSpace($pdf, 24);

            $pdf->SetFont('Helvetica', 'B', 10);
            $pdf->SetTextColor(26, 23, 20);
            $pdf->MultiCell(0, 5.5, $this->text($card['term'] ?? 'Concept'), 0, 'L');

            $pdf->SetFont('Helvetica', '', 9);
            $pdf->SetTextColor(87, 81, 74);
            $pdf->MultiCell(0, 5, $this->text($card['definition'] ?? ''), 0, 'L');
            $pdf->Ln(2);
        }
    }

    protected function sectionHeading(FPDF $pdf, string $title): void
    {
        $this->ensureSpace($pdf, 30);

        $pdf->Ln(6);
        $pdf->SetDrawColor(140, 28, 19);
        $pdf->SetLineWidth(0.6);
        $pdf->Line(18, $pdf->GetY(), 192, $pdf->GetY());
        $pdf->Ln(3);
        $pdf->SetLineWidth(0.2);

        $pdf->SetFont('Helvetica', 'B', 15);
        $pdf->SetTextColor(26, 23, 20);
        $pdf->MultiCell(0, 8, $this->text($title), 0, 'L');
        $pdf->Ln(1);
    }

    protected function ensureSpace(FPDF $pdf, float $needed): void
    {
        if ($pdf->GetY() + $needed > 275) {
            $pdf->AddPage();
        }
    }

    /**
     * Convert UTF-8 text to the latin-1 encoding expected by FPDF core fonts.
     */
    protected function text(string $value): string
    {
        $converted = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $value);

        return $converted === false ? $value : $converted;
    }
}
