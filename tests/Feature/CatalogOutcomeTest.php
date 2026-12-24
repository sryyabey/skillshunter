<?php

namespace Tests\Feature;

use App\Models\CatalogOutcome;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogOutcomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_feedback_can_be_updated_per_session_and_tool_and_is_version_specific(): void
    {
        $skill = Skill::factory()->published()->create();
        $url = route('outcomes.store', ['kind' => 'skill', 'slug' => $skill->slug]);
        $this->post($url, ['tool' => 'Codex', 'outcome' => 'worked'])->assertRedirect(route('detail', $skill->slug).'#usage-feedback');
        $this->post($url, ['tool' => 'Codex', 'outcome' => 'partly'])->assertSessionHas('outcomeStatus');
        $this->assertSame(1, CatalogOutcome::count());
        $this->assertSame('partly', CatalogOutcome::first()->outcome);
        $this->post($url, ['tool' => 'Claude', 'outcome' => 'worked']);
        $this->assertSame(2, CatalogOutcome::count());
        $summary = CatalogOutcome::summaryFor($skill);
        $this->assertSame(1, $summary['worked']['total']);
        $this->assertSame(1, $summary['partly']['total']);
        $skill->update(['instructions' => 'Changed source']);
        $this->assertSame(0, CatalogOutcome::summaryFor($skill)['worked']['total']);
        $this->post($url, ['tool' => 'Codex', 'outcome' => 'failed']);
        $this->assertSame(2, CatalogOutcome::count());
        $this->assertSame(1, CatalogOutcome::summaryFor($skill)['failed']['total']);
    }

    public function test_invalid_tools_outcomes_and_private_records_are_rejected(): void
    {
        $skill = Skill::factory()->published()->create();
        $url = route('outcomes.store', ['kind' => 'skill', 'slug' => $skill->slug]);
        $this->postJson($url, ['tool' => 'Private arbitrary text', 'outcome' => 'worked'])->assertUnprocessable();
        $this->postJson($url, ['tool' => 'Codex', 'outcome' => 'Unknown'])->assertUnprocessable();
        $skill->update(['is_published' => false]);
        $this->post($url, ['tool' => 'Codex', 'outcome' => 'worked'])->assertNotFound();
        $this->post('/outcomes/unknown/example', ['tool' => 'Codex', 'outcome' => 'worked'])->assertNotFound();
        $this->assertSame(0, CatalogOutcome::count());
    }

    public function test_usage_event_is_emitted_only_after_a_successful_feedback_receipt(): void
    {
        $skill = Skill::factory()->published()->create();
        $this->get(route('detail', $skill->slug))->assertDontSee('id="catalog-outcome-receipt"', false);
        $this->followingRedirects()->post(route('outcomes.store', ['kind' => 'skill', 'slug' => $skill->slug]), ['tool' => 'Codex', 'outcome' => 'worked'])
            ->assertOk()->assertSee('id="catalog-outcome-receipt"', false)->assertSee('data-tool="Codex"', false);
    }
}
