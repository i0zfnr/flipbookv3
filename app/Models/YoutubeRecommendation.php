<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YoutubeRecommendation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ebook_id',
        'chapter_topic',
        'video_id',
        'title',
        'description',
        'channel_name',
        'thumbnail_url',
    ];

    /**
     * Get the ebook this video belongs to.
     */
    public function ebook(): BelongsTo
    {
        return $this->belongsTo(Ebook::class);
    }

    /**
     * Get the YouTube embed URL.
     */
    public function getEmbedUrlAttribute(): string
    {
        return "https://www.youtube-nocookie.com/embed/{$this->video_id}";
    }

    /**
     * Get thumbnail URL, defaulting to YouTube standard HQ if not provided.
     */
    public function getThumbnailAttribute(): string
    {
        if (! empty($this->thumbnail_url)) {
            return $this->thumbnail_url;
        }

        return "https://img.youtube.com/vi/{$this->video_id}/hqdefault.jpg";
    }
}
