<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'demo@flipplay.test'],
            [
                'name' => 'Demo User',
                'password' => Hash::make(Str::random(40)),
                'subscription_tier' => 'Premium',
            ],
        );

        $mediaItems = [
            [
                'title' => 'Skybound Chronicles',
                'type' => 'anime',
                'genre' => 'Adventure',
                'rating' => 8.7,
                'release_year' => 2024,
                'total_episodes' => 12,
                'studio' => 'Northstar Studio',
            ],
            [
                'title' => 'The Glass Garden',
                'type' => 'manga',
                'genre' => 'Fantasy',
                'rating' => 9.1,
                'release_year' => 2022,
                'total_chapters' => 36,
                'author' => 'A. Mori',
            ],
            [
                'title' => 'Midnight Circuit',
                'type' => 'anime',
                'genre' => 'Science Fiction',
                'rating' => 8.2,
                'release_year' => 2025,
                'total_episodes' => 10,
                'studio' => 'Orbit Works',
            ],
        ];

        foreach ($mediaItems as $media) {
            Media::query()->updateOrCreate(['title' => $media['title']], $media);
        }
    }
}
