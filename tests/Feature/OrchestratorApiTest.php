<?php

namespace Tests\Feature;

use App\Models\Prompt;
use App\Models\PromptJob;
use App\Models\PromptSource;
use App\Models\Skill;
use App\Services\PromptWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrchestratorApiTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_skill_queue_readiness_respects_review_leases(): void
    {
        config(['skill-integration.quality_token' => str_repeat('q', 64)]);
        $skill = Skill::factory()->create(['source_url' => 'https://github.com/example/repo/blob/'.str_repeat('a', 40).'/SKILL.md']);
        $this->withToken(str_repeat('q', 64))->getJson('/api/v1/orchestrator/snapshot')->assertJsonPath('data.skills.quality_ready', 1);
        $skill->forceFill(['ai_review_lease_until' => now()->addMinutes(40)])->save();
        $this->getJson('/api/v1/orchestrator/snapshot')->assertJsonPath('data.skills.quality_ready', 0)->assertJsonPath('data.skills.quality_pending', 1);
    }
}
