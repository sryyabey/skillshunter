<?php

namespace Database\Factories;

use App\Models\CommunityOpportunity;
use App\Models\CommunitySource;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CommunityOpportunity> */
class CommunityOpportunityFactory extends Factory
{
    public function definition(): array
    {
        $url = 'https://forum.example.com/t/'.fake()->uuid();

        return [
            'community_source_id' => CommunitySource::factory(), 'url' => $url, 'url_hash' => hash('sha256', $url),
            'title' => 'Where can I find agent skills?', 'body' => 'Looking for a workflow skill directory.',
            'posted_at' => now()->subHour(), 'fetched_at' => now(),
        ];
    }
}
