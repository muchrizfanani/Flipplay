<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'genre' => $this->genre,
            'rating' => $this->rating,
            'release_year' => $this->release_year,
            'total_episodes' => $this->total_episodes,
            'studio' => $this->studio,
            'total_chapters' => $this->total_chapters,
            'author' => $this->author,
            'users' => UserResource::collection($this->whenLoaded('users')),
        ];
    }
}
