<?php

namespace App\Http\Controllers;

use App\Models\Ebook;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Show the public welcome landing page with live 3D Flipbook hero and catalog.
     */
    public function index(Request $request): View
    {
        $query = Ebook::where('status', 'published')->withCount(['quizzes', 'games', 'youtubeVideos']);

        if ($request->filled('q')) {
            $search = trim($request->input('q'));
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category') && $request->input('category') !== 'all') {
            $query->where('category', $request->input('category'));
        }

        $categories = Ebook::where('status', 'published')
            ->distinct()
            ->pluck('category')
            ->filter()
            ->values();

        $ebooks = $query->latest()->paginate(12)->withQueryString();

        // Featured eBook for the Hero 3D interactive preview
        $featuredEbook = Ebook::where('status', 'published')
            ->with(['quizzes.questions', 'games', 'youtubeVideos'])
            ->latest()
            ->first();

        return view('welcome', compact('ebooks', 'featuredEbook', 'categories'));
    }
}
