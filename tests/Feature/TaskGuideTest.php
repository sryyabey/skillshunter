<?php

namespace Tests\Feature;

use App\Filament\Manage\Resources\TaskGuides\Pages\ManageTaskGuides;
use App\Filament\Manage\Resources\TaskGuides\TaskGuideResource;
use App\Models\Prompt;
use App\Models\Skill;
use App\Models\TaskGuide;
use App\Models\TodayReview;
use App\Models\User;
use Database\Seeders\TaskGuidePilotSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TaskGuideTest extends TestCase
{
    use RefreshDatabase;

    private function recommendation(Skill|Prompt $record): array
    {
        return [
            'kind' => $record instanceof Skill ? 'skill' : 'prompt', 'slug' => $record->slug,
            'reason' => 'Produces a structured action list.', 'best_for' => 'Repeated team check-ins.',
            'tool' => 'Claude', 'limitations' => 'Review missing owners manually.',
            'steps' => "Read the source requirements.\nInstall the documented files.\nRun the example and check every task.",
        ];
    }

    public function test_public_guide_shows_only_matching_current_trials_and_published_choices(): void
    {
        $skill = Skill::factory()->published()->create();
        $guide = TaskGuide::factory()->create(['recommendations' => [$this->recommendation($skill)], 'is_published' => true]);
        $trial = TodayReview::factory()->create([
            'skill_id' => $skill->id, 'source_fingerprint' => TodayReview::fingerprint($skill),
            'is_published' => true, 'test_input' => $guide->sample_input, 'test_output' => 'Actual observed output',
        ]);
        TodayReview::factory()->create([
            'skill_id' => $skill->id, 'source_fingerprint' => TodayReview::fingerprint($skill),
            'is_published' => true, 'review_date' => now('Europe/Istanbul')->subDay(), 'test_input' => 'Different input', 'test_output' => 'Unrelated result',
        ]);
        $draft = TaskGuide::factory()->create();
        $this->get(route('tasks.index'))->assertOk()->assertSee($guide->title)->assertDontSee(route('tasks.show', $draft->slug), false);
        $this->get(route('tasks.show', $draft->slug))->assertNotFound();
        $this->get(route('tasks.show', $guide->slug))->assertOk()->assertSee($skill->title)
            ->assertSee('Actual observed output')->assertDontSee('Unrelated result')->assertSee(route('today.show', $trial), false);
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('tasks.show', $guide->slug), false)->assertDontSee(route('tasks.show', $draft->slug), false);
        $skill->update(['instructions' => 'A revised workflow']);
        $this->get(route('tasks.show', $guide->slug))->assertOk()->assertDontSee('Actual observed output')->assertSee('No comparable published trial');
        $skill->update(['is_published' => false]);
        $this->get(route('tasks.show', $guide->slug))->assertOk()->assertDontSee($skill->title)->assertSee('Catalog recommendations are being updated');
    }

    public function test_skill_details_show_trials_with_stale_warning_but_hide_private_and_future_trials(): void
    {
        $skill = Skill::factory()->published()->create(['setup_tip' => 'Read companion files.', 'limitations' => ['Not for audio recordings.']]);
        TodayReview::factory()->create(['skill_id' => $skill->id, 'is_published' => true, 'title' => 'Older observed trial']);
        TodayReview::factory()->create(['skill_id' => $skill->id, 'is_published' => false, 'review_date' => now('Europe/Istanbul')->subDay(), 'title' => 'Private evidence']);
        TodayReview::factory()->create(['skill_id' => $skill->id, 'is_published' => true, 'review_date' => now('Europe/Istanbul')->addDay(), 'title' => 'Future evidence']);
        $this->get(route('detail', $skill->slug))->assertOk()->assertSee('Read companion files.')
            ->assertSee('Not for audio recordings.')->assertSee('Older observed trial')->assertSee('Earlier version tested')
            ->assertDontSee('Private evidence')->assertDontSee('Future evidence');
    }

    public function test_prompt_preview_keeps_trials_and_does_not_expose_private_input_to_measurement(): void
    {
        $editor = User::factory()->create();
        $editor->givePermissionTo(Permission::firstOrCreate(['name' => 'Update:Prompt']));
        $this->actingAs($editor);
        $prompt = Prompt::factory()->create([
            'template' => 'Summarize {{notes}}',
            'variables' => [['name' => 'notes', 'label' => 'Meeting notes', 'required' => true]],
        ]);
        $prompt->forceFill(['quality_status' => 'passed', 'risk_status' => 'low'])->save();
        $prompt->update(['is_published' => true]);
        TodayReview::factory()->create([
            'kind' => 'prompt', 'skill_id' => null, 'prompt_id' => $prompt->id,
            'source_fingerprint' => TodayReview::fingerprint($prompt), 'is_published' => true, 'title' => 'Prompt observed trial',
        ]);
        $this->get(route('prompts.show', $prompt->slug))->assertOk()->assertSee('Prompt observed trial')->assertSee('Matches the current catalog version');
        $this->post(route('prompts.preview', $prompt->slug), ['values' => ['notes' => 'Private meeting text']])
            ->assertOk()->assertSee('Summarize Private meeting text')->assertSee('Prompt observed trial')->assertSee('Did it work for you?');
    }

    public function test_incomplete_or_duplicate_recommendations_cannot_be_published(): void
    {
        $skill = Skill::factory()->published()->create();
        $option = $this->recommendation($skill);
        $guide = TaskGuide::factory()->create(['recommendations' => [$option, $option]]);
        $this->expectException(ValidationException::class);
        $guide->update(['is_published' => true]);
    }

    public function test_pilot_seeder_is_idempotent_and_does_not_invent_tests_or_publish_unselected_content(): void
    {
        $this->seed(TaskGuidePilotSeeder::class);
        $guide = TaskGuide::where('slug', 'meeting-notes')->firstOrFail();
        $guide->update(['summary' => 'Edited by an editor']);
        $this->seed(TaskGuidePilotSeeder::class);
        $this->assertSame(1, TaskGuide::count());
        $this->assertFalse($guide->refresh()->is_published);
        $this->assertSame('Edited by an editor', $guide->summary);
        $this->assertSame(0, TodayReview::count());
    }

    public function test_management_page_reuses_editor_permissions_and_saves_valid_guide(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole(Role::firstOrCreate(['name' => 'panel_user']));
        foreach (['ViewAny:Skill', 'Update:Skill', 'Update:Prompt'] as $name) {
            $editor->givePermissionTo(Permission::firstOrCreate(['name' => $name]));
        }
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        $skill = Skill::factory()->published()->create();
        Livewire::test(ManageTaskGuides::class)->callAction('create', data: [
            'slug' => 'meeting-pilot', 'title' => 'Meeting pilot', 'summary' => 'A comparison',
            'audience' => 'Small teams', 'sample_input' => 'Meeting notes', 'baseline_prompt' => 'Extract tasks.',
            'checklist' => ['Keep owners'], 'recommendations' => [$this->recommendation($skill)], 'is_published' => true,
        ])->assertHasNoActionErrors();
        $this->assertDatabaseHas('task_guides', ['slug' => 'meeting-pilot', 'is_published' => true]);
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::firstOrCreate(['name' => 'ViewAny:Skill']));
        $this->actingAs($viewer);
        $this->assertFalse(TaskGuideResource::canCreate());
    }

    public function test_baseline_evidence_is_cleared_after_input_changes(): void
    {
        $skill = Skill::factory()->published()->create();
        $guide = TaskGuide::factory()->create([
            'recommendations' => [$this->recommendation($skill)], 'is_published' => true,
            'baseline_trial' => ['model' => 'A recorded model', 'output' => 'Observed baseline output', 'method' => 'Ran the baseline with the shared input.', 'tested_at' => '2026-12-20'],
        ]);
        $this->get(route('tasks.show', $guide->slug))->assertOk()->assertSee('Observed baseline output');
        $guide->update(['sample_input' => 'A new meeting']);
        $this->assertNull($guide->refresh()->baseline_trial);
        $this->get(route('tasks.show', $guide->slug))->assertOk()->assertDontSee('Observed baseline output')->assertSee('No observed baseline result');
    }

    public function test_related_skills_match_the_topic_instead_of_only_the_category(): void
    {
        $skill = Skill::factory()->published()->create(['title' => 'Meeting notes extraction']);
        $related = Skill::factory()->published()->create(['category_id' => $skill->category_id, 'title' => 'Meeting notes summary']);
        $unrelated = Skill::factory()->published()->create(['category_id' => $skill->category_id, 'title' => 'Database index optimizer', 'summary' => 'Optimizes database indexes.', 'editor_note' => null, 'use_cases' => []]);
        $this->get(route('detail', $skill->slug))->assertOk()->assertSee($related->title)->assertDontSee($unrelated->title);
    }
}
