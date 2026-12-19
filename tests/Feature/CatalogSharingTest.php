<?php

namespace Tests\Feature;

use App\Models\Prompt;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CatalogSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_skill_and_prompt_share_their_own_urls_and_images(): void
    {
        $skill = Skill::factory()->published()->create(['title' => 'A skill & example']);
        $editor = User::factory()->create();
        $this->actingAs($editor);
        Gate::before(fn (User $user, string $ability): ?bool => $ability === 'update' ? true : null);
        $prompt = Prompt::factory()->create(['title' => 'A prompt & example']);
        $prompt->forceFill(['quality_status' => 'passed', 'risk_status' => 'low'])->save();
        $prompt->update(['is_published' => true]);
        auth()->forgetGuards();

        foreach ([[$skill, 'detail', 'skills-share.png'], [$prompt, 'prompts.show', 'prompts-share.png']] as [$record, $route, $image]) {
            $url = route($route, $record->slug);
            $this->get($url)->assertOk()
                ->assertSee('data-url="'.$url.'"', false)
                ->assertSee('aria-label="Copy page link"', false)
                ->assertSee('aria-label="Share on Reddit (opens in a new tab)"', false)
                ->assertSee('property="og:image" content="'.asset('images/'.$image).'"', false)
                ->assertSee('name="twitter:card" content="summary_large_image"', false);
        }
    }
}
