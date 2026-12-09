<?php

namespace Tests\Feature;

use App\Filament\Manage\Resources\RiskAiResults\Pages\ManageRiskAiResults;
use App\Filament\Manage\Resources\RiskAiRuns\Pages\ManageRiskAiRuns;
use App\Models\RiskAiResult;
use App\Models\RiskAiRun;
use App\Models\Skill;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RiskAiSyncTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'riskai-quality-token-at-least-32-characters';

    private const ENDPOINT = '/api/v1/riskai/sync';

    protected function setUp(): void
    {
        parent::setUp();
        config(['skill-integration.quality_token' => self::TOKEN, 'skill-integration.token' => str_repeat('i', 40)]);
    }

    private function payload(string $slug = 'example-skill'): array
    {
        return ['run_key' => str_repeat('a', 64), 'run' => [
            'model' => 'qwen3:14b', 'policy_version' => 'riskai-catalog-v2', 'status' => 'running',
            'total' => 2, 'completed' => 1, 'remaining' => 1,
            'states' => ['flagged_for_review' => 1, 'pending' => 1], 'current_slug' => 'another-skill',
            'started_at' => now()->subHour()->toISOString(), 'worker_updated_at' => now()->toISOString(),
            'observed_at' => now()->toISOString(),
        ], 'results' => [[
            'skill_slug' => $slug, 'status' => 'flagged_for_review', 'attempts' => 1,
            'risk_level' => 'review_required', 'coverage_complete' => true, 'coverage_issues' => [],
            'findings_count' => 1,
            'findings' => [['code' => 'external-data-transfer', 'path' => 'SKILL.md', 'line' => 12, 'severity' => 'medium']],
            'model_review' => ['status' => 'reviewed', 'model' => 'qwen3:14b', 'assessment' => 'no_additional_risk', 'focus' => 'none'],
            'source_url' => 'https://github.com/example/repo/blob/'.str_repeat('b', 40).'/SKILL.md',
            'source_commit' => str_repeat('b', 40), 'assessed_at' => now()->toISOString(), 'issue' => null,
        ]]];
    }

    public function test_only_quality_token_can_publish_private_reports(): void
    {
        $this->postJson(self::ENDPOINT, $this->payload())->assertUnauthorized();
        $this->withToken(str_repeat('i', 40))->postJson(self::ENDPOINT, $this->payload())->assertUnauthorized();
        $this->withToken(self::TOKEN)->getJson('/api/v1/riskai/capabilities')->assertOk()->assertJsonPath('mode', 'report_only');
        $this->assertDatabaseCount('risk_ai_runs', 0);
    }

    public function test_repeated_uploads_are_idempotent_and_never_change_a_skill(): void
    {
        $skill = Skill::factory()->published()->create();
        $before = $skill->refresh()->getAttributes();
        $payload = $this->payload($skill->slug);
        $this->withToken(self::TOKEN)->postJson(self::ENDPOINT, $payload)->assertOk()->assertJsonPath('data.accepted', 1);
        $this->postJson(self::ENDPOINT, $payload)->assertOk();
        $this->assertDatabaseCount('risk_ai_runs', 1);
        $this->assertDatabaseCount('risk_ai_results', 1);
        $this->assertSame($before, $skill->refresh()->getAttributes());
        $this->assertSame($skill->id, RiskAiResult::firstOrFail()->skill_id);
    }

    public function test_stale_snapshots_cannot_regress_progress_or_results(): void
    {
        $payload = $this->payload();
        $this->withToken(self::TOKEN)->postJson(self::ENDPOINT, $payload)->assertOk();
        $payload['run']['observed_at'] = now()->subDay()->toISOString();
        $payload['run']['completed'] = 0;
        $payload['run']['remaining'] = 2;
        $payload['run']['states'] = ['pending' => 2];
        $payload['results'][0]['status'] = 'pending';
        $this->postJson(self::ENDPOINT, $payload)->assertOk()->assertJsonPath('data.stale', true);
        $this->assertSame(1, RiskAiRun::firstOrFail()->completed);
        $this->assertSame('flagged_for_review', RiskAiResult::firstOrFail()->status);
    }

    public function test_invalid_counters_and_raw_source_payloads_are_rejected_atomically(): void
    {
        $payload = $this->payload();
        $payload['run']['remaining'] = 50;
        $this->withToken(self::TOKEN)->postJson(self::ENDPOINT, $payload)->assertUnprocessable();
        $payload = $this->payload();
        $payload['results'][0]['source_markdown'] = 'Private source contents';
        $this->postJson(self::ENDPOINT, $payload)->assertUnprocessable();
        $this->assertDatabaseCount('risk_ai_runs', 0);
        $this->assertDatabaseCount('risk_ai_results', 0);
    }

    public function test_pending_results_and_unavailable_models_can_be_synced(): void
    {
        $payload = $this->payload();
        $payload['results'][0]['model_review'] = ['status' => 'unavailable', 'model' => 'qwen3:14b'];
        $this->withToken(self::TOKEN)->postJson(self::ENDPOINT, $payload)->assertOk();
        $payload['results'][0]['model_review'] = null;
        $payload['results'][0]['status'] = 'pending';
        $payload['results'][0]['attempts'] = 0;
        $this->postJson(self::ENDPOINT, $payload)->assertOk();
        $this->assertNull(RiskAiResult::firstOrFail()->model_review);
    }

    public function test_empty_scope_can_be_reported_as_complete(): void
    {
        $payload = $this->payload();
        $payload['run'] = [...$payload['run'], 'status' => 'completed', 'total' => 0, 'completed' => 0, 'remaining' => 0, 'states' => []];
        $payload['results'] = [];
        $this->withToken(self::TOKEN)->postJson(self::ENDPOINT, $payload)->assertOk();
        $this->assertSame('completed', RiskAiRun::firstOrFail()->status);
    }

    public function test_panel_displays_progress_filters_and_assessment_details_for_catalog_editors(): void
    {
        $skill = Skill::factory()->published()->create();
        $this->withToken(self::TOKEN)->postJson(self::ENDPOINT, $this->payload($skill->slug))->assertOk();
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'panel_user']));
        $user->givePermissionTo(Permission::create(['name' => 'ViewAny:Skill']));
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        $run = RiskAiRun::firstOrFail();
        $result = RiskAiResult::firstOrFail();
        Livewire::test(ManageRiskAiRuns::class)->assertSuccessful()->assertCanSeeTableRecords([$run]);
        $page = Livewire::test(ManageRiskAiResults::class)->assertSuccessful()->filterTable('risk_ai_run_id', $run->id)
            ->assertCanSeeTableRecords([$result])->mountTableAction('details', $result);
        $modal = json_encode($page->effects, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $this->assertStringContainsString('external-data-transfer', $modal);
        $this->assertStringContainsString('no_additional_risk', $modal);
        $this->assertTrue($skill->refresh()->is_published);
    }

    public function test_panel_reports_are_not_visible_without_catalog_permission(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'panel_user']));
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        Livewire::test(ManageRiskAiRuns::class)->assertForbidden();
        Livewire::test(ManageRiskAiResults::class)->assertForbidden();
    }

    public function test_panel_filters_publication_findings_and_scan_coverage(): void
    {
        $run = RiskAiRun::factory()->create();
        $published = Skill::factory()->published()->create();
        $draft = Skill::factory()->create();
        $visible = RiskAiResult::factory()->create([
            'risk_ai_run_id' => $run->id, 'skill_id' => $published->id,
            'skill_slug' => $published->slug, 'findings_count' => 2, 'coverage_complete' => true,
        ]);
        $unpublished = RiskAiResult::factory()->create([
            'risk_ai_run_id' => $run->id, 'skill_id' => $draft->id,
            'skill_slug' => $draft->slug, 'coverage_complete' => false,
        ]);
        $missing = RiskAiResult::factory()->create(['risk_ai_run_id' => $run->id]);
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'panel_user']));
        $user->givePermissionTo(Permission::create(['name' => 'ViewAny:Skill']));
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('manage'));

        $page = Livewire::test(ManageRiskAiResults::class)->assertSuccessful()
            ->assertCanSeeTableRecords([$visible, $unpublished, $missing])
            ->filterTable('publication_status', 'published')
            ->assertCanSeeTableRecords([$visible])->assertCanNotSeeTableRecords([$unpublished, $missing])
            ->filterTable('publication_status', 'unpublished')
            ->assertCanSeeTableRecords([$unpublished])->assertCanNotSeeTableRecords([$visible, $missing])
            ->filterTable('publication_status', 'missing')
            ->assertCanSeeTableRecords([$missing])->assertCanNotSeeTableRecords([$visible, $unpublished]);

        $page->resetTableFilters()->filterTable('has_findings', true)
            ->assertCanSeeTableRecords([$visible])->assertCanNotSeeTableRecords([$unpublished, $missing])
            ->filterTable('has_findings', false)
            ->assertCanSeeTableRecords([$unpublished, $missing])->assertCanNotSeeTableRecords([$visible]);

        $page->resetTableFilters()->filterTable('coverage_complete', true)
            ->assertCanSeeTableRecords([$visible])->assertCanNotSeeTableRecords([$unpublished, $missing])
            ->filterTable('coverage_complete', false)
            ->assertCanSeeTableRecords([$unpublished, $missing])->assertCanNotSeeTableRecords([$visible]);
    }
}
