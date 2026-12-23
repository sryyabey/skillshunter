<?php

namespace Tests\Feature;

use App\Filament\Manage\Resources\Skills\Pages\ManageSkills;
use App\Filament\Manage\Resources\SkillSuggestions\Pages\ManageSkillSuggestions;
use App\Jobs\NotifySuggestionPublished;
use App\Mail\SuggestionPublished;
use App\Models\RiskAiResult;
use App\Models\RiskAiRun;
use App\Models\Skill;
use App\Models\SkillSuggestion;
use App\Models\User;
use App\Support\GitHubSuggestionSource;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuggestionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_optional_notification_email_is_validated_and_saved(): void
    {
        $data = SkillSuggestion::factory()->make()->toArray();
        $this->post(route('suggestions.store'), [...$data, 'notification_email' => 'invalid'])
            ->assertSessionHasErrors('notification_email');
        $this->post(route('suggestions.store'), [...$data, 'notification_email' => 'reader@example.com'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('skill_suggestions', ['notification_email' => 'reader@example.com']);
        $this->post(route('suggestions.store'), $data)->assertSessionHasNoErrors();
    }

    public function test_notification_is_sent_only_for_published_linked_skills_and_only_once(): void
    {
        Mail::fake();
        $skill = Skill::factory()->create(['is_published' => false]);
        $suggestion = SkillSuggestion::factory()->create(['skill_id' => $skill->id, 'review_status' => 'linked', 'notification_email' => 'reader@example.com']);
        (new NotifySuggestionPublished($suggestion->id))->handle();
        Mail::assertNothingSent();
        $skill->forceFill(['is_published' => true])->saveQuietly();
        (new NotifySuggestionPublished($suggestion->id))->handle();
        (new NotifySuggestionPublished($suggestion->id))->handle();
        Mail::assertSent(SuggestionPublished::class, 1);
        Mail::assertSent(SuggestionPublished::class, fn (SuggestionPublished $mail): bool => $mail->hasTo('reader@example.com') && $mail->skillSlug === $skill->slug);
        $this->assertNotNull($suggestion->fresh()->publication_notified_at);
    }

    public function test_draft_suggestion_link_searches_skills_by_slug(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole(Role::create(['name' => 'panel_user']));
        foreach (['ViewAny:SkillSuggestion', 'ViewAny:Skill'] as $permission) {
            $editor->givePermissionTo(Permission::create(['name' => $permission]));
        }
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));

        $skill = Skill::factory()->create(['title' => 'Unpublished listing', 'slug' => 'discovered-4d04a3bd9727aaae425e9551d0a479bda25acfdad13934e1', 'is_published' => false]);
        $other = Skill::factory()->create(['title' => 'Another listing']);
        $suggestion = SkillSuggestion::factory()->create(['skill_id' => $skill->id, 'review_status' => 'linked']);

        Livewire::test(ManageSkillSuggestions::class)
            ->assertSee('tableSearch='.$skill->slug);
        Livewire::withQueryParams(['tableSearch' => $skill->slug])->test(ManageSkills::class)
            ->assertCanSeeTableRecords([$skill])
            ->assertCanNotSeeTableRecords([$other]);
        Livewire::test(ManageSkills::class)->searchTable('Unpublished listing')
            ->assertCanSeeTableRecords([$skill])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_submission_requires_a_github_skill_file(): void
    {
        $data = SkillSuggestion::factory()->make()->toArray();
        $this->post(route('suggestions.store'), [...$data, 'github_url' => 'https://example.com/SKILL.md'])
            ->assertSessionHasErrors('github_url');
        $this->post(route('suggestions.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('skill_suggestions', ['github_url' => $data['github_url'], 'review_status' => 'new']);
    }

    public function test_submission_accepts_repository_and_folder_links_and_rejects_unsafe_paths(): void
    {
        $data = SkillSuggestion::factory()->make()->toArray();
        foreach (['https://github.com/baala3/chibi-illustrations', 'https://github.com/baala3/chibi-illustrations/tree/'.str_repeat('a', 40), 'https://github.com/baala3/chibi-illustrations/tree/main/chibi-illustrations'] as $url) {
            $this->post(route('suggestions.store'), [...$data, 'github_url' => $url])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('skill_suggestions', ['github_url' => $url]);
        }
        foreach (['https://github.com.evil.test/owner/repo', 'https://github.com/owner/repo/tree/main/../secret', 'https://github.com/owner/repo/issues/1'] as $url) {
            $this->post(route('suggestions.store'), [...$data, 'github_url' => $url])->assertSessionHasErrors('github_url');
        }
    }

    public function test_repository_source_matching_respects_commit_and_folder(): void
    {
        $commit = str_repeat('a', 40);
        $actual = "https://github.com/owner/repo/blob/{$commit}/skills/demo/SKILL.md";
        $source = GitHubSuggestionSource::class;
        $this->assertTrue($source::matchesPinnedSource('https://github.com/owner/repo', $actual, $commit));
        $this->assertTrue($source::matchesPinnedSource("https://github.com/owner/repo/tree/{$commit}/skills", $actual, $commit));
        $this->assertFalse($source::matchesPinnedSource('https://github.com/owner/repo/tree/main/other', $actual, $commit));
        $this->assertFalse($source::matchesPinnedSource('https://github.com/other/repo', $actual, $commit));
        $this->assertFalse($source::matchesPinnedSource('https://github.com/owner/repo/tree/'.str_repeat('b', 40), $actual, $commit));
    }

    public function test_finder_lease_links_only_the_requested_revision_and_tracks_reviews(): void
    {
        Queue::fake();
        config(['skill-integration.token' => str_repeat('t', 40)]);
        $commit = str_repeat('a', 40);
        $suggestion = SkillSuggestion::factory()->create(['review_status' => 'queued', 'notification_email' => 'reader@example.com']);
        $skill = Skill::factory()->create(['source_url' => "https://github.com/example/skills/blob/{$commit}/example/SKILL.md",
            'source_commit' => $commit, 'source_markdown' => '# Instructions']);
        $this->postJson('/api/v1/suggestion-reviews/claim')->assertUnauthorized();
        $this->withToken(str_repeat('t', 40));
        $lease = $this->postJson('/api/v1/suggestion-reviews/claim')->assertOk()->json('data.lease');
        $path = '/api/v1/suggestion-reviews/'.$suggestion->id;
        $this->patchJson($path, ['lease' => str_repeat('x', 64), 'skill_id' => $skill->id, 'source_commit' => $commit])->assertConflict();
        $this->patchJson($path, ['lease' => $lease, 'skill_id' => $skill->id, 'source_commit' => str_repeat('b', 40)])->assertUnprocessable();
        $other = Skill::factory()->create(['source_url' => "https://github.com/example/skills/blob/{$commit}/Example/SKILL.md",
            'source_commit' => $commit, 'source_markdown' => '# Another skill']);
        $this->patchJson($path, ['lease' => $lease, 'skill_id' => $other->id, 'source_commit' => $commit])->assertUnprocessable();
        $this->patchJson($path, ['lease' => $lease, 'skill_id' => $skill->id, 'source_commit' => $commit])->assertOk();
        $this->assertSame('controller_review', $suggestion->refresh()->reviewOutcome());
        $skill->forceFill(['ai_reviewed_at' => now()])->save();
        $this->assertSame('risk_review', $suggestion->fresh()->reviewOutcome());
        $run = RiskAiRun::create(['run_key' => str_repeat('c', 64), 'model' => 'test', 'policy_version' => 'riskai-catalog-v2',
            'status' => 'completed', 'total' => 1, 'completed' => 1, 'remaining' => 0, 'states' => [], 'observed_at' => now(), 'synced_at' => now()]);
        RiskAiResult::create(['risk_ai_run_id' => $run->id, 'skill_id' => $skill->id, 'skill_slug' => $skill->slug,
            'status' => 'no_findings_after_rescan', 'attempts' => 1, 'coverage_complete' => true,
            'findings_count' => 0, 'source_commit' => $commit, 'assessed_at' => now()]);
        $this->assertSame('ready', $suggestion->fresh()->reviewOutcome());
        $editor = User::factory()->create();
        $editor->assignRole(Role::create(['name' => 'panel_user']));
        foreach (['ViewAny:SkillSuggestion', 'Update:SkillSuggestion', 'Update:Skill'] as $permission) {
            $editor->givePermissionTo(Permission::create(['name' => $permission]));
        }
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        Livewire::test(ManageSkillSuggestions::class)->assertTableActionVisible('publish', $suggestion->fresh());
        $risk = RiskAiResult::firstOrFail();
        $risk->update(['status' => 'flagged_for_review', 'assessed_at' => now()->addSecond()]);
        $this->assertSame('needs_review', $suggestion->fresh()->reviewOutcome());
        Livewire::test(ManageSkillSuggestions::class)->assertTableActionHidden('publish', $suggestion->fresh());
        $risk->update(['status' => 'no_findings_after_rescan']);
        Livewire::test(ManageSkillSuggestions::class)->callTableAction('publish', $suggestion->fresh())->assertHasNoTableActionErrors();
        $this->assertTrue($skill->fresh()->is_published);
        $this->assertSame('published', $suggestion->fresh()->reviewOutcome());
        Queue::assertPushed(NotifySuggestionPublished::class, fn (NotifySuggestionPublished $job): bool => $job->suggestionId === $suggestion->id);
    }

    public function test_editor_can_queue_suggestion_for_finder(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole(Role::create(['name' => 'panel_user']));
        foreach (['ViewAny:SkillSuggestion', 'Update:SkillSuggestion'] as $permission) {
            $editor->givePermissionTo(Permission::create(['name' => $permission]));
        }
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        $suggestion = SkillSuggestion::factory()->create(['github_url' => null]);
        Livewire::test(ManageSkillSuggestions::class)->assertTableActionVisible('review', $suggestion)
            ->callTableAction('review', $suggestion, ['github_url' => 'https://github.com/example/skills/blob/main/example/SKILL.md'])
            ->assertHasNoTableActionErrors();
        $this->assertSame('queued', $suggestion->fresh()->review_status);
        $this->assertSame('https://github.com/example/skills/blob/main/example/SKILL.md', $suggestion->fresh()->github_url);
    }

    public function test_suggested_skill_cannot_be_published_before_current_reviews_complete(): void
    {
        $commit = str_repeat('a', 40);
        $skill = Skill::factory()->create(['source_url' => "https://github.com/example/skills/blob/{$commit}/example/SKILL.md",
            'source_commit' => $commit, 'source_markdown' => '# Instructions', 'is_published' => false]);
        SkillSuggestion::factory()->create(['skill_id' => $skill->id, 'review_status' => 'linked']);
        try {
            $skill->forceFill(['is_published' => true])->save();
            $this->fail('Publication should require ControllerAI and RiskAI review.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('is_published', $exception->errors());
        }
        $this->assertFalse($skill->fresh()->is_published);
        $run = RiskAiRun::create(['run_key' => str_repeat('c', 64), 'model' => 'test', 'policy_version' => 'riskai-catalog-v2',
            'status' => 'completed', 'total' => 1, 'completed' => 1, 'remaining' => 0, 'states' => [], 'observed_at' => now(), 'synced_at' => now()]);
        RiskAiResult::create(['risk_ai_run_id' => $run->id, 'skill_id' => $skill->id, 'skill_slug' => $skill->slug,
            'status' => 'no_findings_after_rescan', 'attempts' => 1, 'coverage_complete' => false,
            'findings_count' => 0, 'source_commit' => $commit, 'assessed_at' => now()->addSecond()]);
        try {
            $skill->refresh()->forceFill(['is_published' => true])->save();
            $this->fail('Incomplete RiskAI coverage must not allow publication.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('is_published', $exception->errors());
        }
        $skill->refresh()->forceFill(['ai_reviewed_at' => now()])->save();
        try {
            $skill->forceFill(['is_published' => true])->save();
            $this->fail('Publication should require RiskAI review.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('is_published', $exception->errors());
        }
        $this->assertFalse($skill->fresh()->is_published);
    }
}
