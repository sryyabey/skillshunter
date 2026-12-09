<?php

namespace Database\Factories;

use App\Models\PromptSource;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PromptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'prompt_source_id' => fn () => PromptSource::create(['name' => 'Test source', 'url' => 'https://example.com/prompts', 'license' => 'CC0-1.0', 'is_enabled' => true, 'reuse_approved' => true])->id,
            'external_id' => (string) Str::uuid(), 'source_url' => 'https://example.com/prompts/example',
            'title' => fake()->sentence(3), 'slug' => (string) Str::uuid(), 'category' => 'games', 'language' => 'en',
            'summary' => 'Build a browser game.', 'template' => 'Build a game about '.Str::uuid(),
            'variables' => [], 'compatible_tools' => ['ChatGPT'],
        ];
    }
}
