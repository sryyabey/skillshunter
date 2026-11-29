<?php

namespace Database\Factories;

use App\Models\CommunitySource;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CommunitySource> */
class CommunitySourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true), 'platform' => 'forum',
            'url' => 'https://forum.example.com/community', 'language' => 'en',
            'is_active' => true, 'access_approved' => true, 'access_notes' => 'Public feed access approved.',
            'rules_url' => 'https://forum.example.com/rules', 'rules_summary' => 'Relevant replies with affiliation disclosure are allowed.',
            'promotion_policy' => 'allowed', 'rules_checked_at' => now(),
        ];
    }
}
