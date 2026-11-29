<?php

namespace Tests\Feature;

use App\Models\CommunitySource;
use Database\Seeders\CommunitySourcesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunitySourcesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_source_import_preserves_existing_operator_settings_and_requires_access_review(): void
    {
        $existing = CommunitySource::factory()->create([
            'url' => 'https://forum.cursor.com/', 'name' => 'Operator name',
            'rules_summary' => 'Operator verified rules', 'promotion_policy' => 'prohibited',
        ]);
        $this->seed(CommunitySourcesSeeder::class);
        $this->seed(CommunitySourcesSeeder::class);
        $this->assertDatabaseCount('community_sources', 4);
        $this->assertSame('Operator name', $existing->fresh()->name);
        $this->assertSame('prohibited', $existing->fresh()->promotion_policy);
        $this->assertSame('Operator verified rules', $existing->fresh()->rules_summary);
        foreach (CommunitySource::whereKeyNot($existing->id)->get() as $source) {
            $this->assertFalse($source->is_active);
            $this->assertFalse($source->access_approved);
            $this->assertSame('unknown', $source->promotion_policy);
            $this->assertSame($source->url.'latest.rss', $source->feed_url);
        }
    }
}
