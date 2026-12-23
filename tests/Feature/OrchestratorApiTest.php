<?php

namespace Tests\Feature;

use App\Models\Prompt;
use App\Models\PromptJob;
use App\Models\PromptSource;
use App\Models\Skill;
use App\Models\SkillSuggestion;
use App\Services\PromptWorkflow;
use Database\Seeders\PromptSourcesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrchestratorApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggested_skills_take_priority_in_controller_and_risk_queues(): void
    {
        config(['skill-integration.quality_token' => str_repeat('q', 64)]);
        $source = ['source_url' => 'https://github.com/example/repo/blob/'.str_repeat('a', 40).'/SKILL.md', 'source_commit' => str_repeat('a', 40), 'source_markdown' => '# Instructions'];
        Skill::factory()->create($source);
        $suggested = Skill::factory()->create($source);
        SkillSuggestion::factory()->create(['skill_id' => $suggested->id, 'review_status' => 'linked']);

        $this->withToken(str_repeat('q', 64))->postJson('/api/v1/skill-quality-reviews/claim', [])
            ->assertOk()->assertJsonPath('data.id', $suggested->id);

        $ordinaryRisk = Skill::factory()->create($source);
        $ordinaryRisk->forceFill(['ai_reviewed_at' => now()->subDay()])->save();
        $suggestedRisk = Skill::factory()->create($source);
        $suggestedRisk->forceFill(['ai_reviewed_at' => now()])->save();
        SkillSuggestion::factory()->create(['skill_id' => $suggestedRisk->id, 'review_status' => 'linked']);

        $this->getJson('/api/v1/orchestrator/snapshot')->assertOk()
            ->assertJsonPath('data.skills.risk_next', $suggestedRisk->slug);
    }

    public function test_snapshot_is_authenticated_and_does_not_claim_or_expose_sources(): void
    {
        config(['skill-integration.quality_token' => str_repeat('q', 64)]);
        $prompt = Prompt::factory()->create();
        app(PromptWorkflow::class)->queueReview($prompt);
        $this->getJson('/api/v1/orchestrator/snapshot')->assertUnauthorized();
        $this->withToken(str_repeat('q', 64))->getJson('/api/v1/orchestrator/snapshot')->assertOk()
            ->assertJsonPath('data.version', 1)->assertJsonPath('data.prompts.quality.ready', 1)
            ->assertJsonMissingPath('data.source_markdown')->assertJsonMissingPath('data.lease_token');
        $this->assertDatabaseHas('prompt_jobs', ['stage' => 'quality', 'status' => 'queued', 'attempts' => 0]);
        $prompt->update(['template' => 'Build another accessible game in the browser.']);
        $this->getJson('/api/v1/orchestrator/snapshot')->assertJsonPath('data.prompts.quality.ready', 0);
    }

    public function test_daily_discovery_is_idempotent_after_completion_and_requires_source_approval(): void
    {
        config(['skill-integration.quality_token' => str_repeat('q', 64)]);
        $this->withToken(str_repeat('q', 64))->postJson('/api/v1/orchestrator/prompt-discovery', ['day' => '2026-12-09', 'limit' => 100])
            ->assertOk()->assertJsonPath('data.status', 'no_approved_source');
        $source = PromptSource::create(['name' => 'prompts.chat', 'url' => 'https://github.com/f/prompts.chat', 'license' => 'CC0-1.0', 'is_enabled' => true, 'reuse_approved' => true]);
        $first = $this->postJson('/api/v1/orchestrator/prompt-discovery', ['day' => '2026-12-09', 'limit' => 100])->assertOk()->json('data.job_id');
        PromptJob::findOrFail($first)->forceFill(['status' => 'completed'])->save();
        $this->postJson('/api/v1/orchestrator/prompt-discovery', ['day' => '2026-12-09', 'limit' => 100])->assertOk()->assertJsonPath('data.job_id', $first);
        $this->assertDatabaseCount('prompt_jobs', 1);
        $this->postJson('/api/v1/orchestrator/prompt-discovery', ['day' => '2026-12-10', 'limit' => 101])->assertUnprocessable();
        $source->update(['reuse_approved' => false]);
        $this->getJson('/api/v1/orchestrator/snapshot')->assertJsonPath('data.prompt_source_available', false);
    }

    public function test_existing_discovery_is_reused_without_creating_another_executable_job(): void
    {
        config(['skill-integration.quality_token' => str_repeat('q', 64)]);
        $source = PromptSource::create(['name' => 'prompts.chat', 'url' => 'https://github.com/f/prompts.chat', 'license' => 'CC0-1.0', 'is_enabled' => true, 'reuse_approved' => true]);
        $job = app(PromptWorkflow::class)->queueDiscovery($source, null, 20);
        $this->withToken(str_repeat('q', 64))->postJson('/api/v1/orchestrator/prompt-discovery', ['day' => '2026-12-09', 'limit' => 100])
            ->assertOk()->assertJsonPath('data.job_id', $job->id);
        $job->forceFill(['status' => 'completed'])->save();
        $this->postJson('/api/v1/orchestrator/prompt-discovery', ['day' => '2026-12-09', 'limit' => 100])->assertJsonPath('data.job_id', $job->id);
        $this->assertSame(0, PromptJob::where('status', 'queued')->count());
    }

    public function test_prompt_sources_rotate_without_breaking_request_idempotency(): void
    {
        config(['skill-integration.quality_token' => str_repeat('q', 64)]);
        $this->seed(PromptSourcesSeeder::class);
        $sources = PromptSource::where('is_enabled', true)->orderBy('id')->get();
        $this->assertCount(2, $sources);
        $ids = [];
        foreach (['2026-12-11', '2026-12-12'] as $day) {
            $payload = ['day' => $day, 'limit' => 5];
            $first = $this->withToken(str_repeat('q', 64))->postJson('/api/v1/orchestrator/prompt-discovery', $payload)->assertOk()->json('data.job_id');
            $this->postJson('/api/v1/orchestrator/prompt-discovery', $payload)->assertOk()->assertJsonPath('data.job_id', $first);
            $ids[] = PromptJob::findOrFail($first)->prompt_source_id;
        }
        $this->assertSame($sources->pluck('id')->all(), $ids);
        $this->getJson('/api/v1/orchestrator/snapshot')->assertJsonPath('data.prompt_source_available', true);
        $this->assertDatabaseCount('prompt_jobs', 2);
    }

    public function test_skill_queue_readiness_respects_review_leases(): void
    {
        config(['skill-integration.quality_token' => str_repeat('q', 64)]);
        $skill = Skill::factory()->create(['source_url' => 'https://github.com/example/repo/blob/'.str_repeat('a', 40).'/SKILL.md']);
        $this->withToken(str_repeat('q', 64))->getJson('/api/v1/orchestrator/snapshot')->assertJsonPath('data.skills.quality_ready', 1);
        $skill->forceFill(['ai_review_lease_until' => now()->addMinutes(40)])->save();
        $this->getJson('/api/v1/orchestrator/snapshot')->assertJsonPath('data.skills.quality_ready', 0)->assertJsonPath('data.skills.quality_pending', 1);
    }

    public function test_manual_prompt_request_is_idempotent_and_separate_from_daily_work(): void
    {
        config(['skill-integration.quality_token' => str_repeat('q', 64), 'skill-integration.prompt_finder_token' => str_repeat('f', 64)]);
        $source = PromptSource::create(['name' => 'prompts.chat', 'url' => 'https://github.com/f/prompts.chat', 'license' => 'CC0-1.0', 'is_enabled' => true, 'reuse_approved' => true]);
        $daily = app(PromptWorkflow::class)->queueDiscovery($source, null, 100);
        $payload = ['day' => '2026-12-09', 'limit' => 5, 'request_id' => (string) Str::uuid(), 'topic' => 'Excel'];
        $response = $this->withToken(str_repeat('q', 64))->postJson('/api/v1/orchestrator/prompt-discovery', $payload)->assertOk();
        $manualId = $response->json('data.job_id');
        $run = $response->json('data.run_id');
        $this->assertNotSame($daily->id, $manualId);
        $this->postJson('/api/v1/orchestrator/prompt-discovery', $payload)->assertJsonPath('data.job_id', $manualId);
        $this->assertDatabaseCount('prompt_jobs', 2);
        $this->getJson('/api/v1/orchestrator/snapshot?run_id='.$run)->assertJsonPath('data.prompts.discovery.ready', 1);
        $this->withToken(str_repeat('f', 64))->postJson('/api/v1/prompts/discovery/claim', ['run_id' => $run])->assertOk()->assertJsonPath('data.id', $manualId)->assertJsonPath('data.topic', 'Excel');
        $this->assertDatabaseHas('prompt_jobs', ['id' => $daily->id, 'status' => 'queued', 'attempts' => 0]);
    }

    public function test_manual_skill_scope_returns_only_requested_records(): void
    {
        config(['skill-integration.quality_token' => str_repeat('q', 64)]);
        $source = ['source_url' => 'https://github.com/example/repo/blob/'.str_repeat('a', 40).'/SKILL.md', 'source_commit' => str_repeat('a', 40), 'source_markdown' => '# Real source instructions'];
        $wanted = Skill::factory()->create($source);
        Skill::factory()->create($source);
        $this->withToken(str_repeat('q', 64))->getJson('/api/v1/orchestrator/snapshot?scoped_skills=1&skill_ids[]='.$wanted->id)
            ->assertOk()->assertJsonPath('data.skills.quality_ready', 1)->assertJsonPath('data.skills.quality_target.skill_slug', $wanted->slug)
            ->assertJsonPath('data.skills.quality_target.source_revision.sha256', hash('sha256', $wanted->source_markdown));
        $this->getJson('/api/v1/orchestrator/snapshot?scoped_skills=1')->assertJsonPath('data.skills.quality_ready', 0);
    }
}
