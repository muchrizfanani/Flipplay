<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'type',
        'genre',
        'rating',
        'release_year',
        'total_episodes',
        'studio',
        'total_chapters',
        'author',
        'poster_path',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'float',
            'release_year' => 'integer',
            'total_episodes' => 'integer',
            'total_chapters' => 'integer',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }
}
