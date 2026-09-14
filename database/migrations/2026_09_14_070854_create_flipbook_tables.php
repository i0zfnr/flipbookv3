<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ebooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('author')->nullable();
            $table->string('category')->default('General');
            $table->string('pdf_path');
            $table->string('cover_image')->nullable();
            $table->unsignedInteger('total_pages')->default(0);
            $table->string('status')->default('published'); // draft, processing, published
            $table->unsignedBigInteger('views_count')->default(0);
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('ebook_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ebook_id')->constrained('ebooks')->cascadeOnDelete();
            $table->unsignedInteger('page_number');
            $table->string('image_path')->nullable();
            $table->longText('text_content')->nullable();
            $table->timestamps();

            $table->unique(['ebook_id', 'page_number']);
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ebook_id')->constrained('ebooks')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('difficulty')->default('medium'); // easy, medium, hard
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->text('question');
            $table->json('options'); // ['A' => ..., 'B' => ..., 'C' => ..., 'D' => ...]
            $table->string('correct_answer');
            $table->text('explanation')->nullable();
            $table->unsignedInteger('page_reference')->nullable();
            $table->timestamps();
        });

        Schema::create('educational_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ebook_id')->constrained('ebooks')->cascadeOnDelete();
            $table->string('game_type'); // flashcards, concept_match, trivia_sprint
            $table->string('title');
            $table->json('data');
            $table->timestamps();
        });

        Schema::create('youtube_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ebook_id')->constrained('ebooks')->cascadeOnDelete();
            $table->string('chapter_topic');
            $table->string('video_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('channel_name')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('youtube_recommendations');
        Schema::dropIfExists('educational_games');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('quizzes');
        Schema::dropIfExists('ebook_pages');
        Schema::dropIfExists('ebooks');
    }
};
