<?php

namespace Tests\Feature;

use App\Models\Prompt;
use App\Models\Skill;
use App\Models\TaskGuide;
use App\Models\TodayReview;
use App\Models\User;
use App\Services\TaskGuideTrialImport;
use Database\Seeders\TaskGuidePilotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class TaskGuideTrialImportTest extends TestCase
{
    use RefreshDatabase;

    private function comparison(): array
    {
        $this->actingAs(User::factory()->create());
        Gate::before(fn (User $user, string $ability): ?bool => $ability === 'update' ? true : null);
        $prompt = Prompt::factory()->create(['template' => 'Summarize the supplied notes.']);
        $prompt->forceFill(['quality_status' => 'passed', 'risk_status' => 'low'])->save();
        $prompt->update(['is_published' => true]);
        $skills = Skill::factory()->published()->count(2)->create();
        $guide = TaskGuide::factory()->create();
        $options = collect([$prompt, ...$skills])->map(fn (Skill|Prompt $record, int $index): array => [
            'kind' => $record instanceof Skill ? 'skill' : 'prompt', 'slug' => $record->slug,
            'reason' => 'A source-based reason.', 'best_for' => 'Short meeting notes.', 'tool' => 'ChatGPT text-only',
            'limitations' => 'Installation was not tested.', 'steps' => "Read the source.\nPaste instructions and notes.\nCheck the output.",
            'trial' => [
                'source_sha256' => TaskGuide::instructionHash($record), 'input_sha256' => TaskGuide::inputHash($guide->sample_input),
                'model' => 'Recorded runner', 'tested_at' => now('Europe/Istanbul')->toDateString(),
                'summary' => 'An observed result.', 'output' => 'Observed response '.$index,
                'method' => 'One text-only run; no installation.', 'outcome' => $index === 2 ? 'needs_input' : 'completed',
            ],
        ])->all();

        return [$guide, [
            'slug' => $guide->slug, 'sample_input' => $guide->sample_input, 'baseline_prompt' => $guide->baseline_prompt,
            'summary' => 'Start with the no-install baseline for this example.', 'recommendations' => $options,
            'baseline_trial' => ['model' => 'Recorded runner', 'tested_at' => now('Europe/Istanbul')->toDateString(), 'output' => 'Observed baseline', 'method' => 'One baseline run.'],
        ], $skills];
    }

    public function test_import_is_idempotent_and_preserves_daily_trials_and_existing_baseline_method(): void
    {
        [$guide, $data] = $this->comparison();
        $guide->update(['baseline_trial' => array_replace($data['baseline_trial'], ['method' => 'Method already recorded in the live panel.'])]);
        $daily = TodayReview::factory()->create();
        $imported = app(TaskGuideTrialImport::class)->import($data, publish: true);
        $this->assertTrue($imported->is_published);
        $this->assertCount(3, $imported->recommendations);
        $this->assertSame('Method already recorded in the live panel.', $imported->baseline_trial['method']);
        $this->assertSame(1, TodayReview::count());
        $this->assertFalse($daily->refresh()->is_published);
        $updatedAt = $imported->updated_at;
        $this->travel(1)->minutes();
        $again = app(TaskGuideTrialImport::class)->import($data);
        $this->assertSame($guide->id, $again->id);
        $this->assertTrue($again->is_published);
        $this->assertTrue($updatedAt->equalTo($again->updated_at));
        $this->get(route('tasks.show', $guide->slug))->assertOk()->assertSee('Observed response 0')
            ->assertSee('Observed response 1')->assertSee('Observed response 2')
            ->assertSee('Matches the current instructions and shared example.')
            ->assertSee('Needs more input under the trial conditions');
    }

    public function test_import_refuses_changed_source_without_partial_writes(): void
    {
        [$guide, $data, $skills] = $this->comparison();
        $skills->last()->update(['instructions' => 'A changed source after the trial.']);
        try {
            app(TaskGuideTrialImport::class)->import($data, publish: true);
            $this->fail('A stale comparison must not be imported.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('tested instructions differ', $exception->getMessage());
        }
        $this->assertSame([], $guide->refresh()->recommendations);
        $this->assertFalse($guide->is_published);
        $this->assertNull($guide->baseline_trial);
    }

    public function test_import_preserves_different_editorial_work(): void
    {
        [$guide, $data] = $this->comparison();
        $option = $data['recommendations'][0];
        $option['reason'] = 'An editor changed this recommendation.';
        $guide->update(['recommendations' => [$option]]);
        try {
            app(TaskGuideTrialImport::class)->import($data);
            $this->fail('Different editorial work must be preserved.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('editorial work was left untouched', $exception->getMessage());
        }
        $this->assertSame('An editor changed this recommendation.', $guide->refresh()->recommendations[0]['reason']);
    }

    public function test_import_rejects_a_changed_shared_input(): void
    {
        [$guide, $data] = $this->comparison();
        $guide->update(['sample_input' => 'A different meeting']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('input or baseline prompt has changed');
        app(TaskGuideTrialImport::class)->import($data);
    }

    public function test_import_rejects_trial_input_not_matching_the_guide(): void
    {
        [$guide, $data] = $this->comparison();
        $data['recommendations'][1]['trial']['input_sha256'] = str_repeat('a', 64);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('recorded input does not match');
        app(TaskGuideTrialImport::class)->import($data);
    }

    public function test_source_and_sample_changes_mark_imported_results_as_historical(): void
    {
        [$guide, $data, $skills] = $this->comparison();
        app(TaskGuideTrialImport::class)->import($data, publish: true);
        $skills->first()->update(['instructions' => 'A later version']);
        $this->get(route('tasks.show', $guide->slug))->assertOk()
            ->assertSee('Historical result: the instructions or shared example have changed since this trial.')
            ->assertSee('Observed response 1');
        $guide->refresh()->update(['sample_input' => 'Changed meeting notes']);
        foreach ($guide->choices() as $choice) {
            $this->assertFalse($choice['recorded_trial_current']);
        }
        $this->assertNull($guide->baseline_trial);
    }

    public function test_incomplete_trial_cannot_be_saved_even_as_a_draft(): void
    {
        [$guide, $data] = $this->comparison();
        unset($data['recommendations'][0]['trial']['method']);
        $this->expectException(ValidationException::class);
        app(TaskGuideTrialImport::class)->import($data);
    }

    public function test_command_explains_missing_published_sources_and_does_not_publish(): void
    {
        $this->seed(TaskGuidePilotSeeder::class);
        $this->artisan('task-guides:import-meeting-notes', ['--publish' => true])
            ->expectsOutputToContain('Missing or unpublished catalog entry:')->assertFailed();
        $guide = TaskGuide::where('slug', 'meeting-notes')->firstOrFail();
        $this->assertFalse($guide->is_published);
        $this->assertSame([], $guide->recommendations);
    }
}
