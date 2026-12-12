<?php

namespace Tests\Feature;

use App\Models\Ebook;
use App\Models\User;
use App\Services\PdfCoverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

class FlipbookFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Test public welcome page loads without login and displays books.
     */
    public function test_public_welcome_page_displays_books_without_authentication(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('FlipAI');
        $response->assertSee('DBM30263 Introduction To Statistics');
    }

    /**
     * Test public 3D reader page displays book and interactive features.
     */
    public function test_public_reader_page_loads_with_ai_features(): void
    {
        $ebook = Ebook::where('slug', 'dbm30263-introduction-to-statistics')->firstOrFail();

        $response = $this->get("/books/{$ebook->slug}");

        $response->assertStatus(200);
        $response->assertSee('DBM30263 Introduction To Statistics');
        $response->assertSee('Mind Test');
        $response->assertSee('Activities');
        $response->assertSee('Related Videos');
        $response->assertSee('Download enhanced PDF');
        $response->assertSee('Scan to study');
        $response->assertSee("storage/qr/{$ebook->slug}.png");
    }

    public function test_enhanced_pdf_download_returns_pdf_with_ai_appendix(): void
    {
        $ebook = Ebook::where('slug', 'dbm30263-introduction-to-statistics')->firstOrFail();

        $response = $this->get("/books/{$ebook->slug}/enhanced-pdf");

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));

        $content = $response->streamedContent();
        $this->assertNotEmpty($content);
        $this->assertGreaterThan(
            $ebook->total_pages,
            count((new Parser)->parseContent($content)->getPages())
        );

        Storage::disk('public')->assertExists("enhanced/{$ebook->slug}.pdf");
        Storage::disk('public')->assertExists("qr/{$ebook->slug}.png");
    }

    /**
     * Test quiz submission endpoint scores answers accurately.
     */
    public function test_quiz_submission_returns_scored_json_results(): void
    {
        $ebook = Ebook::where('slug', 'dbm30263-introduction-to-statistics')->firstOrFail();
        $quiz = $ebook->quizzes()->with('questions')->firstOrFail();
        $firstQuestion = $quiz->questions->firstOrFail();

        $response = $this->postJson("/books/{$ebook->slug}/quiz/submit", [
            'answers' => [
                $firstQuestion->id => $firstQuestion->correct_answer,
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'score',
            'total',
            'percentage',
            'passed',
            'results',
        ]);
        $this->assertGreaterThanOrEqual(1, $response->json('score'));
        $this->assertNotNull($firstQuestion->page_reference);
    }

    /**
     * Test creator dashboard requires authentication.
     */
    public function test_dashboard_requires_authentication(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    /**
     * Test authenticated creator can access dashboard.
     */
    public function test_authenticated_creator_can_access_dashboard(): void
    {
        $user = User::firstOrFail();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Creator Studio');
    }

    /**
     * Test PdfCoverService successfully generates image cover from PDF.
     */
    public function test_cover_generator_service_creates_valid_cover_image(): void
    {
        $coverService = app(PdfCoverService::class);
        $ebook = Ebook::firstOrFail();
        $fullPdfPath = storage_path('app/public/'.ltrim($ebook->pdf_path, '/'));

        if (file_exists($fullPdfPath)) {
            $coverPath = $coverService->generateCoverFromPdf($fullPdfPath, 'test-unit-cover');
            $this->assertNotNull($coverPath);
            $this->assertStringStartsWith('covers/test-unit-cover', $coverPath);
            $this->assertFileExists(storage_path('app/public/'.$coverPath));

            // Clean up test file
            @unlink(storage_path('app/public/'.$coverPath));
        } else {
            $this->markTestSkipped('PDF fixture file not present.');
        }
    }
}
