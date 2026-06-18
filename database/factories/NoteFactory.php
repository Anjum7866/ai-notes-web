<?php

namespace Database\Factories;

use App\Models\Note;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(4);
        $content = fake()->paragraphs(2, true);

        return [
            'title' => rtrim($title, '.'),
            'content' => $content,
            'summary' => fake()->sentence(12),
            'embedding' => [
                fake()->randomFloat(6, 0, 1),
                fake()->randomFloat(6, 0, 1),
                fake()->randomFloat(6, 0, 1),
                fake()->randomFloat(6, 0, 1),
            ],
        ];
    }
}