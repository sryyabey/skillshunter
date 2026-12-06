<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class RiskAiRunFactory extends Factory
{
    public function definition(): array
    {
        return ['run_key' => hash('sha256', fake()->uuid()), 'model' => 'qwen3:14b',
            'policy_version' => 'riskai-catalog-v2', 'status' => 'running', 'total' => 2,
            'completed' => 1, 'remaining' => 1, 'states' => ['pending' => 1, 'flagged_for_review' => 1],
            'started_at' => now(), 'worker_updated_at' => now(), 'observed_at' => now(), 'synced_at' => now()];
    }
}
