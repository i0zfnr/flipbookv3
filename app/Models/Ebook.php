<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Ebook extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'description',
        'author',
        'category',
        'pdf_path',
        'cover_image',
        'total_pages',
        'status',
        'views_count',
        'settings',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'total_pages' => 'integer',
            'views_count' => 'integer',
        ];
    }

    /**
     * Boot function to generate slug automatically.
     */
    protected static function booted(): void
    {
        static::creating(function (Ebook $ebook): void {
            if (empty($ebook->slug)) {
                $baseSlug = Str::slug($ebook->title);
                $slug = $baseSlug;
                $counter = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }
                $ebook->slug = $slug;
            }
        });
    }

    /**
     * Get the user who uploaded the ebook.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the individual pages for the ebook.
     */
    public function pages(): HasMany
    {
        return $this->hasMany(EbookPage::class)->orderBy('page_number');
    }

    /**
     * Get the quizzes associated with the ebook.
     */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    /**
     * Get the educational games generated for the ebook.
     */
    public function games(): HasMany
    {
        return $this->hasMany(EducationalGame::class);
    }

    /**
     * Get the curated YouTube video recommendations for the ebook.
     */
    public function youtubeVideos(): HasMany
    {
        return $this->hasMany(YoutubeRecommendation::class);
    }

    /**
     * Get public URL for the PDF file.
     */
    public function getPdfUrlAttribute(): string
    {
        if (str_starts_with($this->pdf_path, 'http://') || str_starts_with($this->pdf_path, 'https://')) {
            return $this->pdf_path;
        }

        // Return root-relative URL to guarantee same-origin loading and avoid CORS issues
        return '/storage/'.ltrim($this->pdf_path, '/');
    }

    /**
     * Get public URL for the cover image.
     */
    public function getCoverUrlAttribute(): string
    {
        if (! empty($this->cover_image)) {
            if (str_starts_with($this->cover_image, 'http://') || str_starts_with($this->cover_image, 'https://')) {
                return $this->cover_image;
            }

            return '/storage/'.ltrim($this->cover_image, '/');
        }

        return '/images/default-cover.svg';
    }
}
