<?php

namespace Database\Factories;

use App\Models\Genre;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Genre> */
class GenreFactory extends Factory
{
    protected $model = Genre::class;

    public function definition(): array
    {
        $name = 'Genre '.Str::title(fake()->unique()->lexify('??????'));

        return ['name' => $name, 'slug' => Str::slug($name), 'description' => null];
    }
}
