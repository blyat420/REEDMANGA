<?php

namespace Database\Factories;

use App\Models\Manga;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Test data only. Titles are generated placeholders and never seeded into a real catalog.
 *
 * @extends Factory<Manga>
 */
class MangaFactory extends Factory
{
    protected $model = Manga::class;

    public function definition(): array
    {
        $title = 'Test Series '.Str::upper(fake()->unique()->bothify('??##'));

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'alternative_titles' => null,
            'synopsis' => null,
            'status' => 'published',
            'publication_status' => 'ongoing',
            'metadata_verification_status' => 'unverified',
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => 'draft', 'published_at' => null]);
    }

    public function scheduled(): static
    {
        return $this->state(fn () => ['status' => 'published', 'published_at' => now()->addWeek()]);
    }
}
