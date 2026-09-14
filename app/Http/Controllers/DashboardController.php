<?php

namespace App\Http\Controllers;

use App\Models\Ebook;
use App\Models\EducationalGame;
use App\Models\Quiz;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the creator dashboard.
     */
    public function index(): View
    {
        $user = Auth::user();

        // Get books uploaded by current user or all if admin/solo mode
        $ebooks = Ebook::where('user_id', $user->id)
            ->withCount(['quizzes', 'games', 'youtubeVideos'])
            ->latest()
            ->paginate(10);

        $totalBooks = Ebook::where('user_id', $user->id)->count();
        $totalViews = Ebook::where('user_id', $user->id)->sum('views_count');
        $totalQuizzes = Quiz::whereHas('ebook', fn ($q) => $q->where('user_id', $user->id))->count();
        $totalGames = EducationalGame::whereHas('ebook', fn ($q) => $q->where('user_id', $user->id))->count();

        return view('dashboard.index', compact(
            'ebooks',
            'totalBooks',
            'totalViews',
            'totalQuizzes',
            'totalGames'
        ));
    }
}
