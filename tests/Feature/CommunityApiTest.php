<?php

namespace Tests\Feature;

use App\Models\CommunityOpportunity;
use App\Models\CommunitySource;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityApiTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->token = str_repeat('c', 64);
        config(['skill-integration.community_token' => $this->token, 'indexnow.enabled' => false]);
    }

    private function submission(CommunitySource $source): array
    {
        return ['community_source_id' => $source->id, 'url' => 'https://forum.example.com/t/123',
            'title' => 'Where can I find agent skills?', 'body' => 'I need spreadsheet skills.', 'posted_at' => now()->subHour()->toIso8601String()];
    }

    private function workerResult(string $lease): array
    {
        return ['lease_token' => $lease, 'status' => 'completed', 'model' => 'qwen3:14b',
            'draft_text' => 'I am building SkillsHunter. What workflow do you need?',
            'analysis' => ['relevance_score' => 90, 'intent' => 'Find skills', 'reason' => 'User asks for a directory.',
                'recommendation' => 'reply', 'rule_concerns' => []]];
    }

    public function test_every_endpoint_requires_the_separate_community_token(): void
    {
        CommunityOpportunity::factory()->create();
        foreach (['capabilities', 'sources', 'skills?q=spreadsheet', 'opportunities', 'opportunities/1'] as $path) {
            $this->getJson('/api/v1/community/'.$path)->assertUnauthorized();
        }
        $this->postJson('/api/v1/community/opportunities', [])->assertUnauthorized();
        $this->postJson('/api/v1/community/opportunities/claim')->assertUnauthorized();
        $this->patchJson('/api/v1/community/opportunities/1', [])->assertUnauthorized();
        config(['skill-integration.token' => str_repeat('a', 64)]);
        $this->withToken(str_repeat('a', 64))->getJson('/api/v1/community/capabilities')->assertUnauthorized();
        $this->withToken($this->token)->getJson('/api/v1/community/capabilities')
            ->assertOk()->assertJsonPath('model', 'qwen3:14b')->assertJsonPath('automatic_posting', false);
        config(['skill-integration.community_token' => 'short']);
        $this->withToken('short')->getJson('/api/v1/community/capabilities')->assertUnauthorized();
    }

    public function test_only_approved_active_sources_are_exposed(): void
    {
        $source = CommunitySource::factory()->create();
        CommunitySource::factory()->create(['is_active' => false]);
        CommunitySource::factory()->create(['access_approved' => false]);
        CommunitySource::factory()->create(['promotion_policy' => 'prohibited']);
        $this->withToken($this->token)->getJson('/api/v1/community/sources')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $source->id);
    }

    public function test_ingestion_deduplicates_tracking_urls_and_preserves_review_decisions(): void
    {
        $source = CommunitySource::factory()->create();
        $data = $this->submission($source);
        $first = $this->withToken($this->token)->postJson('/api/v1/community/opportunities', $data)->assertCreated();
        $record = CommunityOpportunity::findOrFail($first->json('data.id'));
        $record->forceFill(['status' => 'rejected'])->save();
        $data['url'] .= '?utm_source=reddit&fbclid=test#reply';
        $data['body'] = 'Changed body should not reset the rejected post';
        $this->postJson('/api/v1/community/opportunities', $data)->assertOk()->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.body', 'I need spreadsheet skills.');
        $this->assertDatabaseCount('community_opportunities', 1);
    }

    public function test_ingestion_rejects_wrong_hosts_stale_posts_and_disabled_sources(): void
    {
        $source = CommunitySource::factory()->create();
        $data = $this->submission($source);
        $this->withToken($this->token)->postJson('/api/v1/community/opportunities', array_replace($data, ['url' => 'https://other.example.com/post']))->assertUnprocessable();
        $this->postJson('/api/v1/community/opportunities', array_replace($data, ['url' => 'https://user:pass@forum.example.com/post']))->assertUnprocessable();
        $this->postJson('/api/v1/community/opportunities', array_replace($data, ['posted_at' => now()->subDays(31)->toIso8601String()]))->assertUnprocessable();
        $this->postJson('/api/v1/community/opportunities', array_replace($data, ['posted_at' => now()->addDay()->toIso8601String()]))->assertUnprocessable();
        $source->update(['access_approved' => false]);
        $this->postJson('/api/v1/community/opportunities', $data)->assertUnprocessable();
        $this->assertDatabaseCount('community_opportunities', 0);
    }

    public function test_worker_claims_and_completes_without_approving_or_exposing_lease_secrets(): void
    {
        $record = CommunityOpportunity::factory()->create();
        $claim = $this->withToken($this->token)->postJson('/api/v1/community/opportunities/claim')->assertOk();
        $lease = $claim->json('data.lease_token');
        $this->assertSame($record->id, $claim->json('data.opportunity.id'));
        $this->assertSame(hash('sha256', $lease), $record->fresh()->lease_hash);
        $this->postJson('/api/v1/community/opportunities/claim')->assertJsonPath('data', null);
        $this->patchJson('/api/v1/community/opportunities/'.$record->id, $this->workerResult($lease))->assertOk()
            ->assertJsonPath('data.status', 'needs_review')->assertJsonMissingPath('data.lease_hash');
        $this->getJson('/api/v1/community/opportunities/'.$record->id)->assertOk()->assertJsonMissingPath('data.lease_token');
        $this->getJson('/api/v1/community/opportunities?status=needs_review')->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson('/api/v1/community/opportunities/'.$record->id, $this->workerResult($lease))->assertConflict();
        $this->patchJson('/api/v1/community/opportunities/'.$record->id, ['lease_token' => $lease, 'status' => 'ready'])->assertUnprocessable();
    }

    public function test_expired_lease_can_be_reclaimed_but_old_worker_cannot_complete(): void
    {
        $record = CommunityOpportunity::factory()->create();
        $first = $this->withToken($this->token)->postJson('/api/v1/community/opportunities/claim')->json('data.lease_token');
        $this->travel(21)->minutes();
        $second = $this->postJson('/api/v1/community/opportunities/claim')->json('data.lease_token');
        $this->assertNotSame($first, $second);
        $this->patchJson('/api/v1/community/opportunities/'.$record->id, $this->workerResult($first))->assertConflict();
        $this->patchJson('/api/v1/community/opportunities/'.$record->id, $this->workerResult($second))->assertOk();
    }

    public function test_retryable_failures_back_off_and_stop_at_three_attempts(): void
    {
        $record = CommunityOpportunity::factory()->create();
        $this->withToken($this->token);
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $lease = $this->postJson('/api/v1/community/opportunities/claim')->json('data.lease_token');
            $this->patchJson('/api/v1/community/opportunities/'.$record->id, [
                'lease_token' => $lease, 'status' => 'failed', 'error' => 'Ollama timeout.', 'retryable' => true,
            ])->assertOk()->assertJsonPath('data.status', $attempt === 3 ? 'failed' : 'queued');
            $this->postJson('/api/v1/community/opportunities/claim')->assertJsonPath('data', null);
            $this->travel(11)->minutes();
        }
        $this->assertSame(3, $record->fresh()->attempts);
    }

    public function test_expired_last_attempt_is_failed_and_disabled_sources_are_not_claimed(): void
    {
        $record = CommunityOpportunity::factory()->create(['status' => 'running', 'attempts' => 3, 'lease_until' => now()->subMinute()]);
        CommunityOpportunity::factory()->for(CommunitySource::factory()->state(['is_active' => false]), 'source')->create();
        $this->withToken($this->token)->postJson('/api/v1/community/opportunities/claim')->assertJsonPath('data', null);
        $this->assertSame('failed', $record->fresh()->status);
    }

    public function test_rule_changes_invalidate_inflight_results(): void
    {
        $record = CommunityOpportunity::factory()->create();
        $lease = $this->withToken($this->token)->postJson('/api/v1/community/opportunities/claim')->json('data.lease_token');
        $record->source->update(['rules_summary' => 'Only reply in weekly threads.']);
        $this->patchJson('/api/v1/community/opportunities/'.$record->id, $this->workerResult($lease))->assertConflict();
    }

    public function test_worker_output_requires_valid_model_analysis_and_published_skill(): void
    {
        $record = CommunityOpportunity::factory()->create();
        $lease = $this->withToken($this->token)->postJson('/api/v1/community/opportunities/claim')->json('data.lease_token');
        $data = $this->workerResult($lease);
        $this->patchJson('/api/v1/community/opportunities/'.$record->id, array_replace($data, ['model' => 'invented-model']))->assertUnprocessable();
        $data['analysis']['relevance_score'] = 101;
        $this->patchJson('/api/v1/community/opportunities/'.$record->id, $data)->assertUnprocessable();
        $data = $this->workerResult($lease);
        $data['matched_skill_id'] = Skill::factory()->create()->id;
        $this->patchJson('/api/v1/community/opportunities/'.$record->id, $data)->assertUnprocessable();
    }

    public function test_skill_matching_exposes_only_published_catalog_entries(): void
    {
        $published = Skill::factory()->published()->create(['title' => 'Spreadsheet helper']);
        Skill::factory()->create(['title' => 'Spreadsheet secret draft']);
        $this->withToken($this->token)->getJson('/api/v1/community/skills?q=spreadsheet')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $published->id)
            ->assertJsonPath('data.0.url', 'https://skillshunter.net/skills/'.$published->slug);
    }
}
