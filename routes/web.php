<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookManagementController;
use App\Http\Controllers\BookReaderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnhancedPdfController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// Public routes (No login required)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/books/{slug}', [BookReaderController::class, 'show'])->name('books.show');
Route::get('/books/{slug}/enhanced-pdf', [EnhancedPdfController::class, 'download'])->name('books.enhanced');
Route::post('/books/{slug}/quiz/submit', [BookReaderController::class, 'submitQuiz'])->name('books.quiz.submit');

// Guest authentication routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

// Authenticated Creator Dashboard routes
Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('index');
    Route::get('/upload', [BookManagementController::class, 'create'])->name('books.create');
    Route::post('/upload', [BookManagementController::class, 'store'])->name('books.store');
    Route::get('/books/{id}', [BookManagementController::class, 'show'])->name('books.show');
    Route::put('/books/{id}', [BookManagementController::class, 'update'])->name('books.update');
    Route::delete('/books/{id}', [BookManagementController::class, 'destroy'])->name('books.destroy');
    Route::post('/books/{id}/generate-ai', [BookManagementController::class, 'triggerAi'])->name('books.ai');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
