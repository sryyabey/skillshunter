<?php

namespace Database\Factories;

use App\Models\RiskAiRun;
use Illuminate\Database\Eloquent\Factories\Factory;

class RiskAiResultFactory extends Factory
{
    public function definition(): array
    {
        return ['risk_ai_run_id' => RiskAiRun::factory(), 'skill_slug' => fake()->unique()->slug(),
            'status' => 'pending', 'attempts' => 0, 'findings_count' => 0];
    }
}
