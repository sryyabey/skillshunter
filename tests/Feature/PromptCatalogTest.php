<?php

namespace Tests\Feature;

use App\Models\Prompt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PromptCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function publish(array $attributes = []): Prompt
    {
        $editor = User::factory()->create();
        $this->actingAs($editor);
        Gate::before(fn (User $user, string $ability): ?bool => $ability === 'update' ? true : null);
        $prompt = Prompt::factory()->create($attributes);
        $prompt->forceFill(['quality_status' => 'passed', 'risk_status' => 'low'])->save();
        $prompt->update(['is_published' => true]);
        auth()->forgetGuards();

        return $prompt;
    }

    public function test_visitors_can_browse_published_prompts_and_open_details(): void
    {
        $prompt = $this->publish(['title' => 'Published memory game']);
        $draft = Prompt::factory()->create(['title' => 'Private draft prompt']);
        $this->get('/prompts')->assertOk()->assertSee($prompt->title)->assertDontSee($draft->title)
            ->assertSee(route('prompts.show', $prompt->slug));
        $this->get(route('prompts.show', $prompt->slug))->assertOk()->assertSee($prompt->template)
            ->assertSee('Copy prompt')->assertSee($prompt->source->name);
        $this->get(route('prompts.show', $draft->slug))->assertNotFound();
        $this->get('/')->assertOk()->assertSeeText('Explore prompts')->assertSee(route('prompts.index'));
    }

    public function test_search_and_category_filters_combine_and_paginate(): void
    {
        $wanted = $this->publish(['title' => 'Galaxy game', 'category' => 'games']);
        $other = $this->publish(['title' => 'Galaxy writing', 'category' => 'writing']);
        $this->get('/prompts?q=Galaxy&category=games')->assertOk()->assertSee($wanted->title)->assertDontSee($other->title);
        $this->get('/prompts?q=%25')->assertOk()->assertSee('No prompts match yet.');
        $this->getJson('/prompts?category=unknown')->assertUnprocessable();
        $this->getJson('/prompts?q[]=invalid')->assertUnprocessable();
        $this->get('/prompts?q=&category=')->assertOk();
        for ($index = 0; $index < 12; $index++) {
            $this->publish(['title' => 'Galaxy game '.$index, 'category' => 'games']);
        }
        $this->get('/prompts?q=Galaxy&category=games')->assertOk()
            ->assertViewHas('prompts', fn ($prompts): bool => $prompts->total() === 13 && $prompts->count() === 12)
            ->assertSee('page=2', false);
    }

    public function test_mit_prompt_keeps_its_license_notice_in_public_html_and_api(): void
    {
        $prompt = $this->publish();
        $prompt->source->update(['license' => 'MIT', 'license_notes' => 'Copyright (c) Example. MIT permission notice.']);
        $this->actingAs(User::firstOrFail());
        $prompt->refresh()->update(['is_published' => true]);
        $this->get(route('prompts.show', $prompt->slug))->assertOk()->assertSee('id="prompt-license-notice"', false)
            ->assertSee('Copyright (c) Example. MIT permission notice.');
        $this->getJson('/api/public/v1/prompts/'.$prompt->slug)->assertOk()
            ->assertJsonPath('data.source.license_notice', 'Copyright (c) Example. MIT permission notice.');
    }

    public function test_empty_library_has_an_honest_empty_state(): void
    {
        $this->get('/prompts')->assertOk()->assertSee('The library is getting ready.');
    }

    public function test_source_withdrawal_removes_prompt_from_all_public_pages(): void
    {
        $prompt = $this->publish();
        $prompt->source->update(['reuse_approved' => false]);
        $this->get('/prompts')->assertOk()->assertDontSee($prompt->title);
        $this->get(route('prompts.show', $prompt->slug))->assertNotFound();
        $this->post(route('prompts.preview', $prompt->slug), ['values' => []])->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee(route('prompts.show', $prompt->slug));
    }

    public function test_preview_substitutes_variables_without_executing_or_interpreting_html(): void
    {
        $prompt = $this->publish([
            'template' => 'Write a game about {{theme}} with {{style}}.',
            'variables' => [
                ['name' => 'theme', 'label' => 'Theme', 'required' => true, 'default' => 'space'],
                ['name' => 'style', 'label' => 'Style', 'required' => false, 'default' => 'pixel art'],
            ],
        ]);
        $this->get(route('prompts.show', $prompt->slug))->assertOk()->assertSee('Make it yours');
        $this->post(route('prompts.preview', $prompt->slug), ['values' => ['theme' => '<script>alert(1)</script>']])
            ->assertOk()->assertSee('Write a game about &lt;script&gt;alert(1)&lt;/script&gt; with pixel art.', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->postJson(route('prompts.preview', $prompt->slug), ['values' => ['theme' => '']])
            ->assertUnprocessable()->assertJsonValidationErrors('values.theme');
        $this->postJson(route('prompts.preview', $prompt->slug), ['values' => ['unknown' => 'text']])->assertUnprocessable();
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('prompts.show', $prompt->slug));
        $this->assertSame('Write a game about {{theme}} with {{style}}.', $prompt->refresh()->template);
    }

    public function test_high_risk_prompt_remains_hidden_even_if_publication_flag_is_set(): void
    {
        $prompt = $this->publish();
        Prompt::whereKey($prompt->id)->update(['risk_status' => 'high']);
        $this->get('/prompts')->assertOk()->assertDontSee($prompt->title);
        $this->get(route('prompts.show', $prompt->slug))->assertNotFound();
    }

    public function test_catalog_seo_uses_category_metadata_and_canonical_pagination(): void
    {
        config(['app.url' => 'https://skillshunter.net']);
        for ($index = 0; $index < 13; $index++) {
            $this->publish(['category' => 'spreadsheets']);
        }
        $response = $this->get('/prompts?category=spreadsheets&page=2&utm_source=test')->assertOk()
            ->assertSee('<title>Excel &amp; data AI Prompts — Page 2 — SkillsHunter</title>', false)
            ->assertSee('Page 2.', false)
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<link rel="canonical" href="https://skillshunter.net/prompts?category=spreadsheets&amp;page=2">', false)
            ->assertSee('property="og:title"', false)->assertSee('name="twitter:description"', false);
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $response->getContent(), $matches);
        $schema = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('CollectionPage', $schema['@type']);
        $this->assertSame(1, $schema['mainEntity']['numberOfItems']);
        $this->assertSame(13, $schema['mainEntity']['itemListElement'][0]['position']);
        $this->assertStringNotContainsString('utm_source', $schema['url']);
        $this->get('/prompts?page=1&utm_source=test')->assertOk()
            ->assertSee('<link rel="canonical" href="https://skillshunter.net/prompts">', false);
        $this->get('/prompts?q=0')->assertOk()
            ->assertSee('<link rel="canonical" href="https://skillshunter.net/prompts?q=0">', false);
        $this->get('/prompts?category=spreadsheets&page=99')->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_search_and_empty_categories_are_not_indexable(): void
    {
        $this->get('/prompts?q=game')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get('/prompts?category=images')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get('/prompts')->assertOk()->assertSee('<meta name="robots" content="index, follow">', false);
    }

    public function test_search_navigation_preserves_zero_and_omits_tracking_parameters(): void
    {
        for ($index = 0; $index < 13; $index++) {
            $this->publish(['title' => 'Prompt 0 '.$index, 'category' => 'games']);
        }

        $this->get('/prompts?q=0&category=games&utm_source=example')->assertOk()
            ->assertSee('q=0&amp;category=games&amp;page=2', false)
            ->assertSee('q=0&amp;category=writing', false)
            ->assertDontSee('utm_source');
    }

    public function test_detail_schema_is_safe_and_personalized_previews_are_private(): void
    {
        config(['app.url' => 'https://skillshunter.net']);
        $prompt = $this->publish([
            'title' => 'Prompt </script><script>alert(1)</script>',
            'template' => 'Build a game about {{theme}}.',
            'variables' => [['name' => 'theme', 'label' => 'Theme', 'required' => true]],
        ]);
        $url = 'https://skillshunter.net/prompts/'.$prompt->slug;
        $response = $this->get('/prompts/'.$prompt->slug.'?utm_source=test')->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'">', false)
            ->assertDontSee('</script><script>alert(1)</script>', false);
        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $response->getContent(), $matches);
        $schema = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('WebPage', $schema['@graph'][0]['@type']);
        $this->assertSame('CreativeWork', $schema['@graph'][1]['@type']);
        $this->assertSame($prompt->title, $schema['@graph'][1]['name']);
        $this->assertSame('BreadcrumbList', $schema['@graph'][2]['@type']);
        $this->assertCount(4, $schema['@graph'][2]['itemListElement']);
        $this->assertArrayNotHasKey('aggregateRating', $schema['@graph'][1]);
        $preview = $this->post('/prompts/'.$prompt->slug.'/preview', ['values' => ['theme' => 'Private project']])
            ->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('<link rel="canonical" href="'.$url.'">', false);
        $this->assertStringContainsString('no-store', $preview->headers->get('Cache-Control'));
    }

    public function test_sitemap_includes_only_published_prompts_and_populated_categories(): void
    {
        config(['app.url' => 'https://skillshunter.net']);
        $published = $this->publish(['category' => 'games']);
        $draft = Prompt::factory()->create(['category' => 'images']);
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $urls = array_map(fn ($url): string => (string) $url->loc, iterator_to_array($xml->url, false));
        $this->assertContains('https://skillshunter.net/prompts', $urls);
        $this->assertContains('https://skillshunter.net/prompts?category=games', $urls);
        $this->assertContains('https://skillshunter.net/prompts/'.$published->slug, $urls);
        $this->assertNotContains('https://skillshunter.net/prompts?category=images', $urls);
        $this->assertNotContains('https://skillshunter.net/prompts/'.$draft->slug, $urls);
        $this->assertCount(count(array_unique($urls)), $urls);
        $published->update(['is_published' => false]);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/prompts?category=games')->assertDontSee('/prompts/'.$published->slug);
    }
}
