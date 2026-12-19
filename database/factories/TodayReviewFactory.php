<?php

namespace Database\Factories;

use App\Models\Skill;
use App\Models\TodayReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TodayReview>
 */
class TodayReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'review_date' => now('Europe/Istanbul')->toDateString(),
            'kind' => 'skill', 'slot' => 1,
            'skill_id' => Skill::factory()->published(),
            'source_fingerprint' => str_repeat('a', 64),
            'title' => fake()->sentence(), 'summary' => fake()->sentence(),
            'article' => fake()->paragraphs(4, true), 'test_input' => 'Example input',
            'test_output' => 'Example output', 'test_method' => 'Text-only trial', 'model' => 'Codex',
            'is_published' => false,
        ];
    }
}
