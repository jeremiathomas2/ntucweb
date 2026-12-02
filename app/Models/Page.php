<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = ['title', 'slug', 'status', 'nav', 'position'];

    protected $casts = [
        'nav' => 'boolean',
    ];

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
