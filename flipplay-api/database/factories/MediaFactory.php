<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(3),
            'type' => fake()->randomElement(['anime', 'manga']),
            'genre' => fake()->word(),
            'rating' => fake()->randomFloat(1, 0, 10),
            'release_year' => fake()->numberBetween(1980, 2026),
            'total_episodes' => null,
            'studio' => null,
            'total_chapters' => null,
            'author' => null,
        ];
    }
}
