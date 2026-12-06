<?php

namespace Tests\Feature;

use App\Filament\Manage\Resources\Skills\Pages\ManageSkills;
use App\Models\Skill;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SkillQualityReviewTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'quality-review-test-token-at-least-32-characters';

    private const ENDPOINT = '/api/v1/skill-quality-reviews';

    protected function setUp(): void
    {
        parent::setUp();
        config(['skill-integration.quality_token' => self::TOKEN, 'skill-integration.token' => str_repeat('i', 40)]);
    }

    public function test_worker_saves_suggestions_without_changing_a_published_listing(): void
    {
        Skill::factory()->create(['created_at' => now()->subDays(3)]);
        $old = Skill::factory()->published()->create([
            'source_markdown' => "## Setup\nInstall Example CLI.\n\nExample request.\n",
            'created_at' => now()->subDays(2),
            'verified_at' => today(),
            'editor_note' => 'Previous editorial note.',
            'source_url' => 'https://github.com/example/skills/blob/main/SKILL.md',
        ]);
        $new = Skill::factory()->create(['source_markdown' => 'New instructions.', 'source_url' => 'https://github.com/example/skills/blob/main/new/SKILL.md']);

        $this->withToken(str_repeat('i', 40))->postJson(self::ENDPOINT.'/claim')->assertUnauthorized();

        $this->withToken(self::TOKEN);
        $path = self::ENDPOINT.'/'.$old->id;
        $lease = $this->postJson(self::ENDPOINT.'/claim')->assertOk()->assertJsonPath('data.id', $old->id)
            ->json('data.lease_token');
        $this->postJson(self::ENDPOINT.'/claim')->assertOk()->assertJsonPath('data.id', $new->id);
        $this->assertTrue($old->refresh()->is_published);

        $this->patchJson($path, ['lease_token' => $lease, 'changes' => ['setup_tip' => 'Run invented.py']])
            ->assertUnprocessable()->assertJsonValidationErrors('changes.setup_tip');
        $this->patchJson($path, ['lease_token' => $lease, 'changes' => ['sample_output' => 'Example request.']])
            ->assertUnprocessable()->assertJsonValidationErrors('changes.sample_input');
        $this->patchJson($path, ['lease_token' => $lease, 'changes' => [
            'editor_note' => 'The setup requires Example CLI.',
            'setup_tip' => 'Install Example CLI.',
            'sample_input' => 'Example request.',
        ]])->assertOk()->assertJsonPath('data.ai_reviewed', true)->assertJsonPath('data.is_published', true);

        $old->refresh();
        $this->assertSame('Previous editorial note.', $old->editor_note);
        $this->assertTrue($old->is_published);
        $this->assertNotNull($old->verified_at);
        $this->assertNotNull($old->ai_reviewed_at);
        $this->assertNull($old->sample_input);
        $this->assertTrue($old->ai_review_details['pending']);
        $this->assertNull($old->sample_output);
        $this->assertSame(true, $old->ai_review_details['was_published']);
        $this->assertSame($old->source_url, $old->ai_review_details['source_url']);
        $this->assertSame([
            ['field' => 'editor_note', 'before' => 'Previous editorial note.', 'after' => 'The setup requires Example CLI.'],
            ['field' => 'setup_tip', 'before' => null, 'after' => 'Install Example CLI.'],
            ['field' => 'sample_input', 'before' => null, 'after' => 'Example request.'],
        ], $old->ai_review_details['changes']);
        $this->postJson(self::ENDPOINT.'/claim')->assertOk()->assertJsonPath('data', null);
        $this->withToken(self::TOKEN)->getJson('/api/v1/skills')->assertUnauthorized();

        $editor = User::factory()->create();
        $editor->assignRole(Role::create(['name' => 'panel_user']));
        $editor->givePermissionTo(Permission::create(['name' => 'ViewAny:Skill']));
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));

        $page = Livewire::test(ManageSkills::class)
            ->assertTableActionHidden('aiReviewDetails', $new)
            ->assertTableActionVisible('aiReviewDetails', $old)
            ->mountTableAction('aiReviewDetails', $old);

        $modal = json_encode($page->effects, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $this->assertStringContainsString('Previous editorial note.', $modal);
        $this->assertStringContainsString('The setup requires Example CLI.', $modal);
        $this->assertStringContainsString($old->source_url, $modal);
    }

    public function test_review_can_fill_missing_instructions_from_the_verified_github_revision(): void
    {
        $commit = str_repeat('a', 40);
        $skill = Skill::factory()->published()->create([
            'source_url' => 'https://github.com/example/skills/blob/main/SKILL.md',
        ]);
        $raw = "## Setup\nInstall Example CLI.\n";
        Http::preventStrayRequests();
        Http::fake(["https://raw.githubusercontent.com/example/skills/{$commit}/SKILL.md" => Http::response($raw)]);
        $this->withToken(self::TOKEN);
        $lease = $this->postJson(self::ENDPOINT.'/claim')->assertOk()->assertJsonPath('data.id', $skill->id)->json('data.lease_token');
        $this->patchJson(self::ENDPOINT.'/'.$skill->id, [
            'lease_token' => $lease,
            'changes' => ['setup_tip' => 'Install Example CLI.'],
            'source_revision' => ['url' => "https://github.com/example/skills/blob/{$commit}/SKILL.md", 'commit' => $commit],
        ])->assertOk()->assertJsonPath('data.is_published', true);
        $skill->refresh();
        $this->assertNotSame($raw, $skill->source_markdown);
        $this->assertTrue($skill->is_published);
        $this->assertTrue($skill->ai_review_details['pending']);
        $this->assertNull($skill->source_commit);
        $this->assertSame($commit, $skill->ai_review_details['source_commit']);
        $this->assertTrue($skill->ai_review_details['was_published']);
        $this->assertNotNull($skill->ai_reviewed_at);
    }

    public function test_quality_review_cannot_overwrite_a_concurrent_editor_change(): void
    {
        $skill = Skill::factory()->published()->create(['source_markdown' => 'Source text.', 'source_url' => 'https://github.com/example/skills/blob/main/SKILL.md']);
        $this->withToken(self::TOKEN);
        $lease = $this->postJson(self::ENDPOINT.'/claim')->assertOk()->json('data.lease_token');

        $skill->update(['summary' => 'Editor changed the summary.']);
        $this->patchJson(self::ENDPOINT.'/'.$skill->id, [
            'lease_token' => $lease,
            'changes' => ['summary' => 'Worker edit.'],
        ])->assertConflict();

        $this->assertTrue($skill->refresh()->is_published);
        $this->assertSame('Editor changed the summary.', $skill->summary);
    }

    public function test_rejected_source_is_unpublished_and_excluded_until_source_is_corrected(): void
    {
        $skill = Skill::factory()->published()->create([
            'source_markdown' => 'Old source.',
            'source_url' => 'https://github.com/example/skills/blob/main/SKILL.md',
        ]);
        $next = Skill::factory()->create(['source_url' => 'https://github.com/example/skills/blob/main/next/SKILL.md']);
        $path = self::ENDPOINT.'/'.$skill->id.'/reject';
        $this->postJson($path, ['reason' => 'Source contains placeholder instructions'])->assertUnauthorized();
        $this->withToken(self::TOKEN);
        $lease = $this->postJson(self::ENDPOINT.'/claim')->assertOk()->assertJsonPath('data.id', $skill->id)->json('data.lease_token');
        $this->postJson($path, ['lease_token' => str_repeat('x', 64), 'reason' => 'Invalid source'])->assertConflict();
        $this->postJson($path, ['lease_token' => $lease, 'reason' => 'Source contains placeholder instructions'])
            ->assertOk()->assertJsonPath('data.status', 'rejected');
        $skill->refresh();
        $this->assertNotNull($skill->ai_review_rejected_at);
        $this->assertSame('Source contains placeholder instructions', $skill->ai_review_rejection_reason);
        $this->assertNull($skill->ai_reviewed_at);
        $this->assertNull($skill->ai_review_lease_hash);
        $this->assertNull($skill->ai_review_lease_until);
        $this->assertFalse($skill->is_published);
        $this->assertNull($skill->verified_at);
        $this->postJson($path, ['lease_token' => $lease, 'reason' => 'Invalid source'])->assertConflict();
        $this->postJson(self::ENDPOINT.'/claim')->assertOk()->assertJsonPath('data.id', $next->id);
        $this->travel(46)->minutes();
        $this->postJson(self::ENDPOINT.'/claim')->assertOk()->assertJsonPath('data.id', $next->id);
        $skill->update(['summary' => 'An editorial change.']);
        $this->assertNotNull($skill->refresh()->ai_review_rejected_at);
        $skill->update(['source_markdown' => 'Corrected source instructions.']);
        $this->assertNull($skill->refresh()->ai_review_rejected_at);
        $this->assertNull($skill->ai_review_rejection_reason);
        $this->postJson(self::ENDPOINT.'/claim')->assertOk()->assertJsonPath('data.id', $skill->id);
    }
}
