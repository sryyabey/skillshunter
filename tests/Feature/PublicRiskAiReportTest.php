<?php

namespace Tests\Feature;

use App\Models\RiskAiResult;
use App\Models\RiskAiRun;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicRiskAiReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_can_inspect_findings_and_limits_without_exposing_markup(): void
    {
        $skill = Skill::factory()->published()->create();
        RiskAiResult::factory()->create([
            'skill_id' => $skill->id, 'skill_slug' => $skill->slug,
            'status' => 'flagged_for_review', 'risk_level' => 'high',
            'coverage_complete' => false, 'coverage_issues' => ['missing-referenced-file'],
            'model_review' => ['status' => 'unavailable', 'model' => 'qwen3:14b'],
            'findings_count' => 1, 'findings' => [[
                'code' => 'remote-shell-pipeline', 'path' => '<script>alert(1)</script>',
                'line' => 17, 'severity' => 'high',
            ]],
            'source_url' => 'https://github.com/example/repo/blob/'.str_repeat('a', 40).'/SKILL.md',
            'source_commit' => str_repeat('a', 40),
        ]);

        $this->get(route('detail', $skill->slug))->assertOk()
            ->assertSee('High-priority review finding')->assertSee('Remote script passed to a shell')
            ->assertSee('A referenced file could not be found')->assertSee('no AI assessment was completed')
            ->assertSee('Inspect the recorded source')->assertSee(str_repeat('a', 40))
            ->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('<details class="rounded-2xl border border-borderline bg-white">', false);
    }

    public function test_latest_run_is_shown_even_when_its_rescan_is_pending(): void
    {
        $skill = Skill::factory()->published()->create();
        $older = RiskAiRun::factory()->create(['started_at' => now()->subDay()]);
        $newer = RiskAiRun::factory()->create(['started_at' => now()]);
        foreach ([[$older, 'no_findings_after_rescan'], [$newer, 'pending']] as [$run, $status]) {
            RiskAiResult::factory()->create([
                'risk_ai_run_id' => $run->id, 'skill_id' => $skill->id,
                'skill_slug' => $skill->slug, 'status' => $status,
            ]);
        }

        $this->get(route('detail', $skill->slug))->assertOk()
            ->assertSee('Rescan pending')->assertDontSee('No findings after rescan');
    }

    public function test_missing_reports_do_not_imply_safety_and_drafts_remain_private(): void
    {
        $skill = Skill::factory()->published()->create();
        $this->get(route('detail', $skill->slug))->assertOk()
            ->assertSee('No RiskAI report available')->assertSee('not a safety assessment');
        $skill->update(['is_published' => false]);
        $this->get(route('detail', $skill->slug))->assertNotFound();
    }

    public function test_report_remains_visible_after_the_skill_slug_changes(): void
    {
        $skill = Skill::factory()->published()->create();
        RiskAiResult::factory()->create([
            'skill_id' => $skill->id, 'skill_slug' => 'previous-catalog-slug',
            'status' => 'flagged_for_review', 'risk_level' => 'high',
        ]);

        $this->get(route('detail', $skill->slug))->assertOk()
            ->assertSee('Findings to review')->assertSee('High-priority review finding');
    }

    public function test_unlinked_report_can_match_by_slug_but_another_skills_report_cannot(): void
    {
        $skill = Skill::factory()->published()->create();
        $other = Skill::factory()->create();
        $report = RiskAiResult::factory()->create([
            'skill_id' => $other->id, 'skill_slug' => $skill->slug,
            'status' => 'flagged_for_review',
        ]);

        $this->get(route('detail', $skill->slug))->assertOk()
            ->assertSee('No RiskAI report available');

        $report->update(['skill_id' => null]);

        $this->get(route('detail', $skill->slug))->assertOk()
            ->assertSee('Findings to review');
    }
}
