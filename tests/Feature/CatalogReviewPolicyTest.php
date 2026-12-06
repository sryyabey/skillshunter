<?php

namespace Tests\Feature;

use App\Filament\Manage\Resources\Skills\Pages\ManageSkills;
use App\Models\Category;
use App\Models\Skill;
use App\Models\User;
use App\Support\CatalogReview;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CatalogReviewPolicyTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'catalog-review-token-at-least-32-characters';

    private function publishedSkill(): Skill
    {
        $editor = User::factory()->create();
        $this->actingAs($editor);
        $skill = Skill::factory()->create([
            'source_commit' => str_repeat('a', 40),
            'source_url' => 'https://github.com/example/skills/blob/'.str_repeat('a', 40).'/example/SKILL.md',
            'source_markdown' => '# Original instructions',
        ]);
        $skill->forceFill(['verified_at' => today(), 'approved_by' => $editor->id, 'is_published' => true])->save();
        config(['skill-integration.quality_token' => self::TOKEN, 'skill-integration.token' => str_repeat('i', 40)]);

        return $skill;
    }

    private function suggest(Skill $skill, array $security): void
    {
        $this->withToken(self::TOKEN);
        $lease = $this->postJson('/api/v1/skill-quality-reviews/claim')->assertOk()->json('data.lease_token');
        $this->patchJson('/api/v1/skill-quality-reviews/'.$skill->id, [
            'lease_token' => $lease, 'changes' => ['summary' => 'A more useful description.'], 'security_review' => $security,
        ])->assertOk()->assertJsonPath('data.is_published', true);
    }

    public function test_advisory_results_preserve_publication_and_edits_wait_for_editor_acceptance(): void
    {
        $skill = $this->publishedSkill();
        $summary = $skill->summary;
        $approver = $skill->approved_by;
        $this->suggest($skill, ['mode' => 'report_only', 'coverage_complete' => false,
            'coverage_issue' => 'missing-referenced-file', 'scanner_version' => 'security-v2',
            'findings' => [['code' => 'external-data-transfer', 'path' => 'SKILL.md', 'line' => 1]],
        ]);
        $skill->refresh();
        $this->assertSame($summary, $skill->summary);
        $this->assertSame($approver, $skill->approved_by);
        $this->assertNull($skill->ai_review_rejected_at);
        $this->assertFalse($skill->ai_review_details['security_review']['coverage_complete']);
        CatalogReview::approveEdits($skill, $approver);
        $this->assertTrue($skill->refresh()->is_published);
        $this->assertSame('A more useful description.', $skill->summary);
        $this->assertFalse($skill->ai_review_details['pending']);
    }

    public function test_clean_scan_with_no_findings_can_be_recorded(): void
    {
        $skill = $this->publishedSkill();
        $this->suggest($skill, ['mode' => 'report_only', 'coverage_complete' => true,
            'scanner_version' => 'security-v2', 'findings' => [],
        ]);
        $this->assertSame([], $skill->refresh()->ai_review_details['security_review']['findings']);
    }

    public function test_stale_suggestions_cannot_overwrite_an_editor_change(): void
    {
        $skill = $this->publishedSkill();
        $this->suggest($skill, ['mode' => 'report_only', 'coverage_complete' => true,
            'scanner_version' => 'security-v2', 'findings' => [],
        ]);
        $skill->refresh()->update(['summary' => 'Manual editor change.']);
        try {
            CatalogReview::approveEdits($skill, $skill->approved_by);
            $this->fail('Stale suggestions must be rejected.');
        } catch (ValidationException) {
            $this->assertSame('Manual editor change.', $skill->refresh()->summary);
            $this->assertTrue($skill->is_published);
        }
    }

    public function test_finder_queues_source_update_and_editor_accepts_without_unpublishing(): void
    {
        $skill = $this->publishedSkill();
        Category::factory()->create(['slug' => 'software-development']);
        $candidate = ['source_url' => str_replace(str_repeat('a', 40), str_repeat('b', 40), $skill->source_url),
            'source_commit' => str_repeat('b', 40), 'source_markdown' => '# Updated instructions'];
        $this->withToken(str_repeat('i', 40))->postJson('/api/v1/discovery-sources', $candidate)
            ->assertOk()->assertJsonPath('data.status', 'changed');
        $this->assertTrue($skill->refresh()->is_published);
        $this->assertSame('# Original instructions', $skill->source_markdown);
        $this->assertSame('# Updated instructions', $skill->pending_source_update['source_markdown']);
        CatalogReview::acceptSourceUpdate($skill, $skill->approved_by);
        $this->assertTrue($skill->refresh()->is_published);
        $this->assertSame('# Updated instructions', $skill->source_markdown);
        $this->assertNull($skill->pending_source_update);
        $this->assertNull($skill->ai_reviewed_at);
        $this->assertDatabaseCount('skills', 1);
    }

    public function test_editor_can_accept_suggestions_through_the_manage_panel(): void
    {
        $skill = $this->publishedSkill();
        $editor = User::findOrFail($skill->approved_by);
        $editor->assignRole(Role::create(['name' => 'panel_user']));
        foreach (['ViewAny:Skill', 'Update:Skill'] as $permission) {
            $editor->givePermissionTo(Permission::create(['name' => $permission]));
        }
        $this->suggest($skill, ['mode' => 'report_only', 'coverage_complete' => true,
            'scanner_version' => 'security-v2', 'findings' => [],
        ]);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        Livewire::test(ManageSkills::class)->assertTableActionVisible('approveCatalogEdits', $skill)
            ->callTableAction('approveCatalogEdits', $skill)->assertHasNoTableActionErrors();
        $this->assertSame('A more useful description.', $skill->refresh()->summary);
        $this->assertTrue($skill->is_published);
    }
}
