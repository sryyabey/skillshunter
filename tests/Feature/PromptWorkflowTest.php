<?php

namespace Tests\Feature;

use App\Filament\Manage\Resources\PromptJobs\Pages\ManagePromptJobs;
use App\Filament\Manage\Resources\Prompts\Pages\ManagePrompts;
use App\Filament\Manage\Resources\PromptSources\Pages\ManagePromptSources;
use App\Models\Prompt;
use App\Models\PromptJob;
use App\Models\PromptSource;
use App\Models\User;
use App\Services\PromptWorkflow;
use Database\Seeders\PromptSourcesSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PromptWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'skill-integration.prompt_finder_token' => str_repeat('f', 64),
            'skill-integration.prompt_quality_token' => str_repeat('q', 64),
            'skill-integration.prompt_risk_token' => str_repeat('r', 64),
        ]);
    }

    private function source(): PromptSource
    {
        return PromptSource::create(['name' => 'Example', 'url' => 'https://example.com/prompts', 'license' => 'CC0-1.0', 'reuse_approved' => true, 'is_enabled' => true]);
    }

    private function candidate(): array
    {
        return [
            'external_id' => 'memory-game', 'source_url' => 'https://example.com/prompts/memory-game',
            'title' => 'Memory game', 'category' => 'games', 'language' => 'en', 'summary' => 'Build a memory game.',
            'template' => 'Build an accessible browser memory game about {{theme}}.',
            'variables' => [['name' => 'theme', 'label' => 'Theme', 'required' => true, 'default' => 'space']],
            'compatible_tools' => ['ChatGPT'], 'sample_input' => 'space', 'sample_output' => 'Example game code',
        ];
    }

    private function claim(string $stage): ?array
    {
        $letter = ['discovery' => 'f', 'quality' => 'q', 'risk' => 'r'][$stage];

        return $this->withToken(str_repeat($letter, 64))->postJson('/api/v1/prompts/'.$stage.'/claim')->assertOk()->json('data');
    }

    private function report(string $verdict): array
    {
        return ['verdict' => $verdict, 'summary' => 'Reviewed source content.', 'findings' => [], 'model' => 'test-model', 'test_method' => 'review_only'];
    }

    private function finish(array $job, array $payload): TestResponse
    {
        return $this->patchJson('/api/v1/prompts/'.$job['stage'].'/jobs/'.$job['id'], ['lease_token' => $job['lease_token'], 'status' => 'completed'] + $payload);
    }

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'panel_user']));
        foreach (['ViewAny:Prompt', 'View:Prompt', 'Create:Prompt', 'Update:Prompt', 'ViewAny:PromptSource', 'View:PromptSource', 'Create:PromptSource', 'Update:PromptSource', 'ViewAny:PromptJob', 'View:PromptJob', 'Update:PromptJob'] as $name) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $name]));
        }
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('manage'));

        return $user;
    }

    public function test_pipeline_reviews_risk_and_editor_publication_then_renders_variables(): void
    {
        $source = $this->source();
        $job = app(PromptWorkflow::class)->queueDiscovery($source, 'games', 5);
        $this->postJson('/api/v1/prompts/discovery/claim')->assertUnauthorized();
        $this->withToken(str_repeat('f', 64))->postJson('/api/v1/prompts/quality/claim')->assertUnauthorized();
        $this->getJson('/api/v1/prompts/discovery/capabilities')->assertOk()->assertJsonPath('data.publication', 'editor_only');
        $discovery = $this->claim('discovery');
        $this->finish($discovery, ['candidates' => [$this->candidate()]])->assertOk()->assertJsonPath('data.result.created', 1);
        $prompt = Prompt::firstOrFail();
        $this->assertSame(1, $prompt->revision);
        $this->assertDatabaseHas('prompt_jobs', ['prompt_id' => $prompt->id, 'stage' => 'quality', 'prompt_revision' => 1]);
        $this->claim('risk');
        $this->assertDatabaseMissing('prompt_jobs', ['stage' => 'risk']);
        $quality = $this->claim('quality');
        $this->finish($quality, ['report' => $this->report('passed')])->assertOk();
        $risk = $this->claim('risk');
        $this->finish($risk, ['report' => $this->report('low')])->assertOk();
        $this->getJson('/api/v1/prompts/risk/runs/'.$job->run_id)->assertOk()->assertJsonPath('data.status', 'completed');
        $this->getJson('/api/public/v1/prompts/'.$prompt->slug)->assertNotFound();
        $editor = $this->editor();
        Livewire::test(ManagePrompts::class)->callTableAction('edit', $prompt, ['is_published' => true])->assertHasNoTableActionErrors();
        $this->assertSame($editor->id, $prompt->refresh()->approved_by);
        $this->getJson('/api/public/v1/prompts?category=games&tool=ChatGPT')->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.approved_by');
        $this->postJson('/api/public/v1/prompts/'.$prompt->slug.'/render', ['values' => ['theme' => 'ocean']])
            ->assertOk()->assertJsonPath('data.prompt', 'Build an accessible browser memory game about ocean.');
        $this->postJson('/api/public/v1/prompts/'.$prompt->slug.'/render', ['values' => []])->assertOk()->assertJsonPath('data.prompt', 'Build an accessible browser memory game about space.');
        $this->postJson('/api/public/v1/prompts/'.$prompt->slug.'/render', ['values' => ['unknown' => 'x']])->assertUnprocessable();
        $this->postJson('/api/public/v1/prompts/'.$prompt->slug.'/render', ['values' => ['theme' => '']])->assertUnprocessable();
        $source->update(['reuse_approved' => false]);
        $this->getJson('/api/public/v1/prompts/'.$prompt->slug)->assertNotFound();
        $source->update(['reuse_approved' => true]);
        $this->assertFalse($prompt->refresh()->is_published);
    }

    public function test_bulk_publish_skips_ineligible_prompts_and_records_editor_approval(): void
    {
        $editor = $this->editor();
        $first = Prompt::factory()->create();
        $pending = Prompt::factory()->create();
        $highRisk = Prompt::factory()->create();
        $unapproved = Prompt::factory()->create();
        $last = Prompt::factory()->create();
        $medium = Prompt::factory()->create();
        foreach ([$first, $highRisk, $unapproved, $last, $medium] as $prompt) {
            $prompt->forceFill(['quality_status' => 'passed', 'risk_status' => 'low'])->save();
        }
        $highRisk->forceFill(['risk_status' => 'high'])->save();
        $medium->forceFill(['risk_status' => 'medium'])->save();
        $unapproved->source->update(['reuse_approved' => false]);

        Livewire::test(ManagePrompts::class)
            ->callTableBulkAction('publish', [$first, $pending, $highRisk, $unapproved, $last, $medium])
            ->assertHasNoTableBulkActionErrors();

        foreach ([$first, $last, $medium] as $prompt) {
            $this->assertTrue($prompt->refresh()->is_published);
            $this->assertSame($editor->id, $prompt->approved_by);
            $this->assertNotNull($prompt->approved_at);
        }
        $this->getJson('/api/public/v1/prompts/'.$medium->slug)->assertOk();
        foreach ([$pending, $highRisk, $unapproved] as $prompt) {
            $this->assertFalse($prompt->refresh()->is_published);
            $this->assertNull($prompt->approved_by);
        }
    }

    public function test_bulk_publish_requires_editor_update_permission(): void
    {
        $editor = $this->editor();
        $editor->revokePermissionTo('Update:Prompt');
        $prompt = Prompt::factory()->create();
        $prompt->forceFill(['quality_status' => 'passed', 'risk_status' => 'low'])->save();

        Livewire::test(ManagePrompts::class)->callTableBulkAction('publish', [$prompt]);

        $this->assertFalse($prompt->refresh()->is_published);
        $this->assertNull($prompt->approved_by);
    }

    public function test_publication_explains_missing_reviews_and_source_approval(): void
    {
        $this->editor();
        $prompt = Prompt::factory()->create();
        $prompt->source->update(['reuse_approved' => false, 'is_enabled' => false]);
        $this->assertSame([
            'Source is disabled.',
            'Source content reuse is not approved.',
            'Quality review: pending; passed required.',
            'Risk review: pending; low or medium required.',
        ], $prompt->publicationBlockers());

        try {
            $prompt->update(['is_published' => true]);
            $this->fail('Publication should be blocked.');
        } catch (ValidationException $exception) {
            $message = $exception->errors()['is_published'][0];
            foreach ($prompt->publicationBlockers() as $reason) {
                $this->assertStringContainsString($reason, $message);
            }
        }
        $this->assertFalse($prompt->refresh()->is_published);
    }

    public function test_publication_distinguishes_unapproved_url_from_review_failures(): void
    {
        $prompt = Prompt::factory()->create(['source_url' => 'https://other.example.com/prompt']);
        $prompt->forceFill(['quality_status' => 'passed', 'risk_status' => 'high'])->save();
        $this->assertSame([
            'Prompt URL is outside the approved source URL.',
            'Risk review: high; low or medium required.',
        ], $prompt->publicationBlockers());
    }

    public function test_discovery_deduplicates_source_identity_and_normalized_template(): void
    {
        $source = $this->source();
        app(PromptWorkflow::class)->queueDiscovery($source, null, 10);
        $job = $this->claim('discovery');
        $second = array_replace($this->candidate(), ['external_id' => 'duplicate', 'template' => 'Build an accessible browser memory game about {{theme}}.   ']);
        $this->finish($job, ['candidates' => [$this->candidate(), $second]])->assertOk()->assertJsonPath('data.result.duplicates', 1);
        $this->assertDatabaseCount('prompts', 1);
        app(PromptWorkflow::class)->queueDiscovery($source, null, 10);
        $next = $this->claim('discovery');
        $this->finish($next, ['candidates' => [$this->candidate()]])->assertOk()->assertJsonPath('data.result.created', 0);
        $this->assertDatabaseCount('prompt_jobs', 3);
    }

    public function test_source_scope_variables_limits_and_mass_assignment_are_enforced(): void
    {
        $source = $this->source();
        app(PromptWorkflow::class)->queueDiscovery($source, null, 1);
        $job = $this->claim('discovery');
        $candidate = $this->candidate();
        $this->finish($job, ['candidates' => [$candidate, $candidate]])->assertUnprocessable();
        $this->finish($job, ['candidates' => [array_replace($candidate, ['source_url' => 'https://example.com/prompts-evil/123'])]])->assertUnprocessable();
        $this->finish($job, ['candidates' => [array_replace($candidate, ['variables' => []])]])->assertUnprocessable();
        $this->finish($job, ['candidates' => [$candidate + ['is_published' => true]]])->assertUnprocessable();
        $this->assertDatabaseCount('prompts', 0);
        $source->update(['is_enabled' => false]);
        $this->finish($job, ['candidates' => [$candidate]])->assertConflict();
    }

    public function test_expired_leases_retry_and_reject_previous_owner_until_attempt_limit(): void
    {
        app(PromptWorkflow::class)->queueDiscovery($this->source(), null, 1);
        $first = $this->claim('discovery');
        $this->postJson('/api/v1/prompts/discovery/claim')->assertOk()->assertJsonPath('data', null);
        $this->travel(41)->minutes();
        $second = $this->claim('discovery');
        $this->assertNotSame($first['lease_token'], $second['lease_token']);
        $this->finish($first, ['candidates' => []])->assertConflict();
        $this->patchJson('/api/v1/prompts/discovery/jobs/'.$second['id'], ['lease_token' => $second['lease_token'], 'status' => 'running'])->assertOk();
        $this->patchJson('/api/v1/prompts/discovery/jobs/'.$second['id'], ['lease_token' => $second['lease_token'], 'status' => 'failed', 'error' => 'Temporary failure', 'retryable' => true])
            ->assertOk()->assertJsonPath('data.status', 'queued');
        $this->postJson('/api/v1/prompts/discovery/claim')->assertOk()->assertJsonPath('data', null);
        $this->travel(11)->minutes();
        $third = $this->claim('discovery');
        $this->travel(41)->minutes();
        $this->postJson('/api/v1/prompts/discovery/claim')->assertOk()->assertJsonPath('data', null);
        $this->assertDatabaseHas('prompt_jobs', ['id' => $third['id'], 'status' => 'failed', 'attempts' => 3]);
    }

    public function test_template_changes_invalidate_reviews_and_reject_stale_worker_results(): void
    {
        $prompt = Prompt::factory()->create();
        app(PromptWorkflow::class)->queueReview($prompt);
        $job = $this->claim('quality');
        $prompt->update(['template' => 'Build a completely different browser game.']);
        $this->finish($job, ['report' => $this->report('passed')])->assertConflict();
        $this->assertSame(2, $prompt->refresh()->revision);
        $this->claim('quality');
        $this->assertDatabaseHas('prompt_jobs', ['id' => $job['id'], 'status' => 'cancelled']);
        app(PromptWorkflow::class)->queueReview($prompt);
        $next = $this->claim('quality');
        $this->finish($next, ['report' => $this->report('passed')])->assertOk();
        $risk = $this->claim('risk');
        $this->finish($risk, ['report' => $this->report('low')])->assertOk();
        $this->editor();
        $prompt->refresh()->update(['is_published' => true]);
        $prompt->update(['summary' => 'A new description requiring review.']);
        $this->assertFalse($prompt->is_published);
        $this->assertNull($prompt->approved_by);
        $this->assertNull($prompt->risk_report);
        $this->assertSame('pending', $prompt->quality_status);
    }

    public function test_rejected_quality_does_not_queue_risk_and_high_risk_cannot_publish(): void
    {
        $prompt = Prompt::factory()->create();
        app(PromptWorkflow::class)->queueReview($prompt);
        $job = $this->claim('quality');
        $this->finish($job, ['report' => $this->report('rejected')])->assertOk();
        $this->assertDatabaseMissing('prompt_jobs', ['stage' => 'risk']);
        $prompt->update(['title' => 'Revised title']);
        app(PromptWorkflow::class)->queueReview($prompt);
        $job = $this->claim('quality');
        $this->finish($job, ['report' => $this->report('passed')])->assertOk();
        $job = $this->claim('risk');
        $this->finish($job, ['report' => $this->report('high')])->assertOk();
        $this->editor();
        $this->expectException(ValidationException::class);
        $prompt->refresh()->update(['is_published' => true]);
    }

    public function test_panel_permissions_forms_job_reports_and_source_seeding(): void
    {
        $this->seed(PromptSourcesSeeder::class);
        $this->seed(PromptSourcesSeeder::class);
        $this->assertDatabaseCount('prompt_sources', 3);
        $this->assertFalse(PromptSource::first()->reuse_approved);
        $this->artisan('shield:generate', [
            '--resource' => 'PromptResource,PromptSourceResource,PromptJobResource',
            '--option' => 'permissions', '--panel' => 'manage', '--no-interaction' => true,
        ])->assertSuccessful();
        $this->assertTrue(Permission::where('name', 'ViewAny:Prompt')->exists());
        $path = route('filament.manage.resources.prompts.index');
        $this->get($path)->assertRedirect();
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'panel_user']));
        $this->actingAs($user)->get($path)->assertForbidden();
        $this->editor();
        $prompt = Prompt::factory()->create();
        $job = app(PromptWorkflow::class)->queueReview($prompt);
        $this->get($path)->assertOk()->assertSee($prompt->title);
        $this->get(route('filament.manage.resources.prompt-sources.index'))->assertOk();
        $this->get(route('filament.manage.resources.prompt-jobs.index'))->assertOk();
        Livewire::test(ManagePrompts::class)->mountTableAction('edit', $prompt)->assertHasNoTableActionErrors();
        Livewire::test(ManagePromptSources::class)->mountTableAction('edit', $prompt->source)->assertHasNoTableActionErrors();
        Livewire::test(ManagePromptJobs::class)->mountTableAction('view', $job)->assertHasNoTableActionErrors();
    }

    public function test_failed_risk_job_can_be_retried_without_repeating_discovery_or_quality(): void
    {
        $prompt = Prompt::factory()->create();
        app(PromptWorkflow::class)->queueReview($prompt);
        $quality = $this->claim('quality');
        $execution = $this->report('passed');
        $execution['test_method'] = 'execution';
        $this->finish($quality, ['report' => $execution])->assertUnprocessable();
        $execution['evidence'] = 'Browser game opened and keyboard interactions checked.';
        $this->finish($quality, ['report' => $execution])->assertOk();
        $risk = $this->claim('risk');
        $this->patchJson('/api/v1/prompts/risk/jobs/'.$risk['id'], ['lease_token' => $risk['lease_token'], 'status' => 'failed', 'error' => 'Provider unavailable'])->assertOk();
        $this->editor();
        Livewire::test(ManagePromptJobs::class)
            ->callTableAction('retry', PromptJob::findOrFail($risk['id']))->assertHasNoTableActionErrors();
        $retried = $this->claim('risk');
        $this->finish($retried, ['report' => $this->report('low')])->assertOk();
        $this->assertDatabaseCount('prompt_jobs', 2);
        $this->assertSame('passed', $prompt->refresh()->quality_status);
        $this->assertSame('low', $prompt->risk_status);
    }

    public function test_api_workers_cannot_publish_even_after_both_reviews_pass(): void
    {
        $prompt = Prompt::factory()->create();
        app(PromptWorkflow::class)->queueReview($prompt);
        $quality = $this->claim('quality');
        $this->finish($quality, ['report' => $this->report('passed')])->assertOk();
        $risk = $this->claim('risk');
        $this->withToken(str_repeat('f', 64))->patchJson('/api/v1/prompts/risk/jobs/'.$risk['id'], ['lease_token' => $risk['lease_token'], 'status' => 'completed', 'report' => $this->report('low')])->assertUnauthorized();
        $this->withToken(str_repeat('r', 64));
        $this->finish($risk, ['report' => $this->report('low'), 'is_published' => true])->assertOk();
        $this->assertFalse($prompt->refresh()->is_published);
        $this->expectException(ValidationException::class);
        $prompt->update(['is_published' => true]);
    }

    public function test_command_reuses_active_discovery_and_rejects_unapproved_source(): void
    {
        $source = $this->source();
        $this->artisan('prompts:discover', ['source' => $source->id, '--limit' => 5])->assertSuccessful();
        $this->artisan('prompts:discover', ['source' => $source->id])->assertSuccessful();
        $this->assertDatabaseCount('prompt_jobs', 1);
        $source->update(['reuse_approved' => false]);
        $this->artisan('prompts:discover', ['source' => $source->id])->assertFailed();
    }
}
