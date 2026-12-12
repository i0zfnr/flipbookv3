<?php

namespace App\Http\Controllers;

use App\Models\Ebook;
use App\Models\Quiz;
use App\Services\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookReaderController extends Controller
{
    /**
     * Display the full interactive 3D Flipbook Reader and AI learning hub.
     */
    public function show(string $slug, QrCodeService $qrCodes): View
    {
        $ebook = Ebook::where('slug', $slug)
            ->with([
                'pages' => fn ($q) => $q->orderBy('page_number'),
                'quizzes.questions',
                'games',
                'youtubeVideos',
            ])
            ->firstOrFail();

        // Increment views
        $ebook->increment('views_count');

        $qrUrl = $qrCodes->url($ebook);

        return view('reader', compact('ebook', 'qrUrl'));
    }

    /**
     * Submit and score a user's Mind Test (Quiz) answers.
     */
    public function submitQuiz(string $slug, Request $request): JsonResponse
    {
        $ebook = Ebook::where('slug', $slug)->firstOrFail();
        $quiz = $ebook->quizzes()->with('questions')->firstOrFail();

        $userAnswers = $request->input('answers', []);
        $results = [];
        $correctCount = 0;
        $total = $quiz->questions->count();

        foreach ($quiz->questions as $question) {
            $submitted = $userAnswers[$question->id] ?? null;
            $isCorrect = ($submitted === $question->correct_answer);

            if ($isCorrect) {
                $correctCount++;
            }

            $results[] = [
                'question_id' => $question->id,
                'question' => $question->question,
                'submitted' => $submitted,
                'correct_answer' => $question->correct_answer,
                'is_correct' => $isCorrect,
                'explanation' => $question->explanation,
                'page_reference' => $question->page_reference,
            ];
        }

        $percentage = $total > 0 ? round(($correctCount / $total) * 100) : 0;

        return response()->json([
            'score' => $correctCount,
            'total' => $total,
            'percentage' => $percentage,
            'passed' => $percentage >= 60,
            'results' => $results,
        ]);
    }
}
