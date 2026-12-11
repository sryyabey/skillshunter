<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Prompt;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class LlmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guide_is_public_and_describes_the_existing_access_paths(): void
    {
        $this->get('/llms.txt')->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertSee('# SkillsHunter', false)
            ->assertSee(route('api.public.v1.skills.index'), false)
            ->assertSee(route('api.public.v1.categories.index'), false)
            ->assertSee(route('skills.markdown', 'SKILL_SLUG'), false)
            ->assertSee(route('skills.download', 'SKILL_SLUG'), false)
            ->assertSee(route('prompts.index'), false)
            ->assertSee(route('api.public.v1.prompts.index'), false)
            ->assertSee(route('api.public.v1.prompts.show', 'PROMPT_SLUG'), false)
            ->assertSee(route('api.public.v1.prompts.render', 'PROMPT_SLUG'), false)
            ->assertSee('source.license_notice', false)
            ->assertSee('listing_approved_at', false)
            ->assertSee('Retry-After', false)
            ->assertSee('No categories currently contain published skills.', false)
            ->assertSee('No prompts are currently published.', false);
    }

    public function test_categories_reflect_publication_changes_without_exposing_drafts_or_full_instructions(): void
    {
        $public = Category::factory()->create(['name' => 'Public Category']);
        $private = Category::factory()->create(['name' => 'Private Category']);
        $skill = Skill::factory()->for($public)->published()->create(['instructions' => 'Do not inline this entire skill.']);
        Skill::factory()->for($private)->create();

        $this->get('/llms.txt')->assertOk()->assertSee('Public Category', false)
            ->assertSee(route('api.public.v1.skills.index', ['category' => $public->slug]), false)
            ->assertDontSee('Private Category', false)
            ->assertDontSee($skill->instructions, false);

        $skill->update(['is_published' => false]);
        $this->get('/llms.txt')->assertOk()->assertDontSee('Public Category', false);
    }

    private function publishPrompt(array $attributes = []): Prompt
    {
        $this->actingAs(User::factory()->create());
        Gate::before(fn (User $user, string $ability): ?bool => $ability === 'update' ? true : null);
        $prompt = Prompt::factory()->create($attributes);
        $prompt->forceFill(['quality_status' => 'passed', 'risk_status' => 'low'])->save();
        $prompt->update(['is_published' => true]);

        return $prompt;
    }

    public function test_prompt_links_follow_publication_and_source_approval_without_inlining_templates(): void
    {
        $prompt = $this->publishPrompt(['title' => 'Public image prompt', 'category' => 'images']);
        $draft = Prompt::factory()->create(['title' => 'Private draft prompt']);
        $highRisk = $this->publishPrompt(['title' => 'High risk prompt']);
        Prompt::whereKey($highRisk->id)->update(['risk_status' => 'high']);

        $this->get('/llms.txt')->assertOk()
            ->assertSee('## Published prompt categories', false)
            ->assertSee('[Image generation & editing]('.route('prompts.index', ['category' => 'images']).')', false)
            ->assertSee('['.$prompt->title.']('.route('prompts.show', $prompt->slug).')', false)
            ->assertSee(route('api.public.v1.prompts.show', $prompt->slug), false)
            ->assertDontSee($prompt->template, false)
            ->assertDontSee($draft->title, false)->assertDontSee($highRisk->title, false);

        $prompt->update(['is_published' => false]);
        $this->get('/llms.txt')->assertOk()->assertDontSee($prompt->title, false);
        $prompt->update(['is_published' => true]);
        $prompt->source->update(['reuse_approved' => false]);
        $this->get('/llms.txt')->assertOk()->assertDontSee($prompt->title, false)
            ->assertDontSee('[Image generation & editing](', false);
    }

    public function test_prompt_titles_cannot_inject_markdown_links_or_sections(): void
    {
        $prompt = $this->publishPrompt(['title' => "[Untrusted]\n## Injected heading"]);
        $this->get('/llms.txt')->assertOk()
            ->assertSee('[\\[Untrusted\\] ## Injected heading]('.route('prompts.show', $prompt->slug).')', false)
            ->assertDontSee("\n## Injected heading", false);
    }

    public function test_recent_prompt_links_are_bounded_and_ordered_newest_first(): void
    {
        $first = $this->publishPrompt(['title' => 'Oldest published prompt']);
        for ($index = 0; $index < 50; $index++) {
            $last = $this->publishPrompt(['title' => 'Recent published prompt '.$index]);
        }
        $response = $this->get('/llms.txt')->assertOk()->assertDontSee(route('prompts.show', $first->slug), false)
            ->assertSee('up to 50 recent published prompt links', false)->assertSee('Follow `links.next`', false);
        $recentSection = explode('## Recent published prompts', $response->getContent())[1];
        $recentSection = explode('## Access limits and errors', $recentSection)[0];
        $this->assertSame(50, substr_count($recentSection, ': [JSON]('));
        $this->assertStringStartsWith('- ['.$last->title.']', trim($recentSection));
    }
}
