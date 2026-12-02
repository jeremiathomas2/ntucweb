<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Content extends Model
{
    protected $fillable = ['type', 'title', 'status', 'date', 'category', 'author', 'body', 'featured'];

    protected $casts = [
        'date' => 'date',
        'featured' => 'boolean',
    ];

    /**
     * Content module definitions keyed by the stored "type".
     */
    public const TYPES = [
        'event' => ['segment' => 'events', 'label' => 'Events', 'singular' => 'event', 'field' => 'Location'],
        'news' => ['segment' => 'news', 'label' => 'News', 'singular' => 'news story', 'field' => 'Category'],
        'article' => ['segment' => 'articles', 'label' => 'Articles', 'singular' => 'article', 'field' => 'Topic'],
        'blog' => ['segment' => 'blog', 'label' => 'Blog', 'singular' => 'blog post', 'field' => 'Category'],
    ];

    public static function meta(?string $type): ?array
    {
        return $type !== null ? (self::TYPES[$type] ?? null) : null;
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
