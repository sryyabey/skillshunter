<?php

namespace Tests\Feature;

use App\Filament\Manage\Resources\TodayReviews\Pages\ManageTodayReviews;
use App\Models\Prompt;
use App\Models\Skill;
use App\Models\TodayReview;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TodayReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_accepts_only_authenticated_drafts_for_current_published_sources(): void
    {
        config(['skill-integration.today_token' => str_repeat('t', 64)]);
        $skill = Skill::factory()->published()->create();
        $payload = [
            'kind' => 'skill', 'slot' => 1, 'record_id' => $skill->id, 'fingerprint' => TodayReview::fingerprint($skill),
            'title' => 'A practical trial', 'summary' => 'An example trial.', 'article' => str_repeat('Trial result. ', 50),
            'test_input' => 'Example input', 'test_output' => 'Observed output', 'test_method' => 'Text-only trial', 'model' => 'Codex',
            'is_published' => true,
        ];
        $this->postJson('/api/v1/today/reviews', $payload)->assertUnauthorized();
        $this->withToken(str_repeat('t', 64))->getJson('/api/v1/today/candidates')->assertOk()->assertJsonPath('skills.0.id', $skill->id);
        $this->postJson('/api/v1/today/reviews', $payload)->assertCreated()->assertJsonPath('data.is_published', false);
        $this->postJson('/api/v1/today/reviews', $payload)->assertConflict();
        $review = TodayReview::firstOrFail();
        $this->get('/today/'.$review->id)->assertNotFound();
        $this->get('/today')->assertDontSee('A practical trial');
        $other = Skill::factory()->published()->create();
        $payload['record_id'] = $other->id;
        $payload['slot'] = 2;
        $this->postJson('/api/v1/today/reviews', $payload)->assertConflict();
    }

    public function test_editor_can_publish_a_draft_and_public_can_see_it(): void
    {
        $skill = Skill::factory()->published()->create();
        $review = TodayReview::create([
            'review_date' => now('Europe/Istanbul')->toDateString(), 'kind' => 'skill', 'slot' => 1,
            'skill_id' => $skill->id, 'source_fingerprint' => TodayReview::fingerprint($skill),
            'title' => 'Example trial', 'summary' => 'A summary', 'article' => 'Observed result',
            'test_input' => 'Input', 'test_output' => 'Output', 'test_method' => 'Text trial', 'model' => 'Codex',
        ]);
        $editor = User::factory()->create();
        $editor->assignRole(Role::firstOrCreate(['name' => 'panel_user']));
        foreach (['ViewAny:Skill', 'Update:Skill'] as $permission) {
            $editor->givePermissionTo(Permission::firstOrCreate(['name' => $permission]));
        }
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        Livewire::test(ManageTodayReviews::class)->callTableAction('publish', $review);
        $this->assertTrue($review->refresh()->is_published);
        $this->assertSame($editor->id, $review->published_by);
        $this->get('/today')->assertOk()->assertSee('Example trial');
        $this->get('/today/'.$review->id)->assertOk()->assertSee('Observed result')->assertSee('Output');
        $skill->update(['is_published' => false]);
        $this->get('/today/'.$review->id)->assertNotFound();
    }

    public function test_prompt_drafts_require_published_source_and_respect_daily_slots(): void
    {
        config(['skill-integration.today_token' => str_repeat('t', 64)]);
        $editor = User::factory()->create();
        $editor->givePermissionTo(Permission::firstOrCreate(['name' => 'Update:Prompt']));
        $this->actingAs($editor);
        $prompt = Prompt::factory()->create();
        $prompt->forceFill(['quality_status' => 'passed', 'risk_status' => 'low'])->save();
        $prompt->update(['is_published' => true]);
        $payload = [
            'kind' => 'prompt', 'slot' => 1, 'record_id' => $prompt->id, 'fingerprint' => TodayReview::fingerprint($prompt),
            'title' => 'Prompt trial', 'summary' => 'A summary', 'article' => str_repeat('Trial result. ', 50),
            'test_input' => 'Input', 'test_output' => 'Output', 'test_method' => 'Text trial', 'model' => 'Codex',
        ];
        $this->withToken(str_repeat('t', 64))->postJson('/api/v1/today/reviews', $payload)->assertCreated();
        $this->postJson('/api/v1/today/reviews', array_replace($payload, ['slot' => 3]))->assertUnprocessable();
        $this->postJson('/api/v1/today/reviews', array_replace($payload, ['slot' => 2]))->assertConflict();
    }

    public function test_editor_cannot_publish_when_tested_source_changed(): void
    {
        $skill = Skill::factory()->published()->create();
        $review = TodayReview::factory()->create(['skill_id' => $skill->id, 'source_fingerprint' => TodayReview::fingerprint($skill)]);
        $skill->update(['instructions' => 'Changed instructions']);
        $editor = User::factory()->create();
        $editor->assignRole(Role::firstOrCreate(['name' => 'panel_user']));
        foreach (['ViewAny:Skill', 'Update:Skill'] as $permission) {
            $editor->givePermissionTo(Permission::firstOrCreate(['name' => $permission]));
        }
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        Livewire::test(ManageTodayReviews::class)->callTableAction('publish', $review);
        $this->assertFalse($review->refresh()->is_published);
    }

    public function test_bulk_publish_skips_stale_and_unauthorized_records(): void
    {
        $skill = Skill::factory()->published()->create();
        $staleSkill = Skill::factory()->published()->create();
        $draft = TodayReview::factory()->create(['skill_id' => $skill->id, 'source_fingerprint' => TodayReview::fingerprint($skill), 'slot' => 1]);
        $stale = TodayReview::factory()->create(['skill_id' => $staleSkill->id, 'source_fingerprint' => TodayReview::fingerprint($staleSkill), 'slot' => 2]);
        $staleSkill->update(['instructions' => 'Changed after the test']);
        $prompt = Prompt::factory()->create();
        $promptReview = TodayReview::factory()->create(['kind' => 'prompt', 'skill_id' => null, 'prompt_id' => $prompt->id, 'source_fingerprint' => TodayReview::fingerprint($prompt), 'slot' => 1]);
        $editor = User::factory()->create();
        $editor->assignRole(Role::firstOrCreate(['name' => 'panel_user']));
        foreach (['ViewAny:Skill', 'Update:Skill'] as $permission) {
            $editor->givePermissionTo(Permission::firstOrCreate(['name' => $permission]));
        }
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        Livewire::test(ManageTodayReviews::class)->callTableBulkAction('publish', [$draft, $stale, $promptReview]);
        $this->assertTrue($draft->refresh()->is_published);
        $this->assertSame($editor->id, $draft->published_by);
        $this->assertFalse($stale->refresh()->is_published);
        $this->assertFalse($promptReview->refresh()->is_published);
    }

    public function test_reviews_can_be_filtered_by_type_status_and_date(): void
    {
        $draft = TodayReview::factory()->create(['review_date' => '2026-12-19', 'kind' => 'skill']);
        $prompt = TodayReview::factory()->create(['review_date' => '2026-12-18', 'kind' => 'prompt', 'slot' => 2, 'is_published' => true]);
        $editor = User::factory()->create();
        $editor->assignRole(Role::firstOrCreate(['name' => 'panel_user']));
        $editor->givePermissionTo(Permission::firstOrCreate(['name' => 'ViewAny:Skill']));
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        Livewire::test(ManageTodayReviews::class)->filterTable('kind', 'skill')->assertCanSeeTableRecords([$draft])->assertCanNotSeeTableRecords([$prompt]);
        Livewire::test(ManageTodayReviews::class)->filterTable('is_published', false)->assertCanSeeTableRecords([$draft])->assertCanNotSeeTableRecords([$prompt]);
        Livewire::test(ManageTodayReviews::class)->filterTable('review_date', ['from' => '2026-12-19'])->assertCanSeeTableRecords([$draft])->assertCanNotSeeTableRecords([$prompt]);
    }

    public function test_today_metadata_and_sitemap_only_expose_visible_reviews(): void
    {
        $skill = Skill::factory()->published()->create();
        $review = TodayReview::factory()->create([
            'skill_id' => $skill->id, 'is_published' => true, 'title' => 'A tested skill', 'summary' => 'A practical review.',
            'review_date' => now('Europe/Istanbul')->toDateString(), 'slot' => 1,
        ]);
        $draft = TodayReview::factory()->create(['is_published' => false, 'slot' => 2]);
        $future = TodayReview::factory()->create(['is_published' => true, 'review_date' => now('Europe/Istanbul')->addDay()->toDateString()]);
        $hiddenSkill = Skill::factory()->create();
        $hidden = TodayReview::factory()->create(['is_published' => true, 'skill_id' => $hiddenSkill->id, 'review_date' => now('Europe/Istanbul')->subDay()->toDateString()]);
        $this->get('/today')->assertOk()->assertSee('Today: AI Skills and Prompts Tested')
            ->assertSee('<link rel="canonical" href="'.route('today.index').'">', false);
        $this->get('/today?page=2')->assertOk()->assertSee('<link rel="canonical" href="'.route('today.index', ['page' => 2]).'">', false)
            ->assertSee('Page 2.', false);
        $this->get('/today/'.$review->id)->assertOk()->assertSee('<meta property="og:title" content="A tested skill">', false)
            ->assertSee('"@type":"Article"', false)->assertSee('"headline":"A tested skill"', false);
        $sitemap = $this->get('/sitemap.xml')->assertOk();
        $sitemap->assertSee(route('today.index'), false)->assertSee(route('today.show', $review), false);
        foreach ([$draft, $future, $hidden] as $excluded) {
            $sitemap->assertDontSee(route('today.show', $excluded), false);
        }
    }

    public function test_publication_date_is_preserved_and_shared_with_social_metadata(): void
    {
        $skill = Skill::factory()->published()->create();
        $review = TodayReview::factory()->create(['skill_id' => $skill->id, 'source_fingerprint' => TodayReview::fingerprint($skill)]);
        $editor = User::factory()->create();
        $editor->assignRole(Role::firstOrCreate(['name' => 'panel_user']));
        foreach (['ViewAny:Skill', 'Update:Skill'] as $permission) {
            $editor->givePermissionTo(Permission::firstOrCreate(['name' => $permission]));
        }
        $this->actingAs($editor);
        Filament::setCurrentPanel(Filament::getPanel('manage'));
        $this->travelTo(now()->startOfSecond());
        Livewire::test(ManageTodayReviews::class)->callTableAction('publish', $review);
        $published = $review->refresh()->published_at->toAtomString();
        $this->get(route('today.show', $review))->assertOk()
            ->assertSee('"datePublished":"'.$published.'"', false)
            ->assertSee('property="article:published_time" content="'.$published.'"', false)
            ->assertSee('property="og:image" content="'.asset('images/today-share.png').'"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false);
        Livewire::test(ManageTodayReviews::class)->callTableAction('unpublish', $review);
        $this->assertSame($published, $review->refresh()->published_at->toAtomString());
        $this->travel(2)->days();
        Livewire::test(ManageTodayReviews::class)->callTableAction('publish', $review->refresh());
        $this->assertSame($published, $review->refresh()->published_at->toAtomString());
        $this->assertTrue($review->is_published);
    }

    public function test_missing_publication_date_is_not_invented(): void
    {
        $review = TodayReview::factory()->create(['is_published' => true, 'published_at' => null]);
        $this->get(route('today.show', $review))->assertOk()->assertDontSee('datePublished')->assertDontSee('article:published_time');
    }

    public function test_visitors_can_filter_public_trials_by_review_date(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 12:00:00', 'Europe/Istanbul'));
        $past = TodayReview::factory()->create(['title' => 'Past public trial', 'review_date' => '2026-12-19', 'is_published' => true, 'slot' => 1]);
        $current = TodayReview::factory()->create(['title' => 'Current public trial', 'review_date' => '2026-12-20', 'is_published' => true, 'slot' => 1]);
        $draft = TodayReview::factory()->create(['title' => 'Past private draft', 'review_date' => '2026-12-19', 'is_published' => false, 'slot' => 2]);
        $this->get('/today?date=2026-12-19')->assertOk()->assertSee($past->title)->assertDontSee($current->title)
            ->assertDontSee($draft->title)->assertSee('datetime="2026-12-19"', false)
            ->assertSee('name="robots" content="noindex, follow"', false)->assertSee('All days')
            ->assertSee('name="date" type="date" value="2026-12-19" max="2026-12-20"', false)
            ->assertSee('href="'.route('today.index', ['date' => '2026-12-18']).'"', false)
            ->assertSee('href="'.route('today.index', ['date' => '2026-12-20']).'"', false);
        $this->get('/today?date=2026-12-18')->assertOk()->assertSee('No trials were published for this day.');
        $this->getJson('/today?date=2026-13-01')->assertUnprocessable();
        $this->getJson('/today?date=2026-12-21')->assertUnprocessable();
        $this->getJson('/today?date[]=2026-12-19')->assertUnprocessable();
        $this->get('/today')->assertOk()->assertSee($past->title)->assertSee($current->title)->assertDontSee($draft->title);
    }
}
