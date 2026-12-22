<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogPost extends Model
{
    protected $fillable = [
        'slug', 'title', 'category', 'image', 'excerpt', 'body', 'published', 'published_at',
    ];

    protected $casts = [
        'published'    => 'boolean',
        'published_at' => 'datetime',
    ];

    public function scopePublished($q)
    {
        return $q->where('published', 1);
    }

    public function isPublished(): bool
    {
        return (bool) $this->published;
    }

    public function slugify(string $text): string
    {
        return str($text)->slug()->toString();
    }
}
