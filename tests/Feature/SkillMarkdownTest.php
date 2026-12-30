<?php

namespace Tests\Feature;

use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class SkillMarkdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_markdown_and_json_share_published_content_and_preserve_raw_download(): void
    {
        $instructions = "---\nname: example\n---\n\n# Instructions\n\nUse <example> & keep **formatting**.\n";
        $skill = Skill::factory()->published()->create([
            'source_url' => 'https://example.com/SKILL.md',
            'source_markdown' => $instructions,
            'editor_note' => 'Catalog note.',
            'use_cases' => ['Create a deck'],
            'limitations' => ['Requires local tools'],
            'compatibility' => [['model' => 'Example', 'success' => 90]],
            'sample_input' => 'Create slides.',
        ]);
        $json = $this->getJson(route('api.public.v1.skills.show', $skill->slug))->assertOk();
        $json->assertJsonPath('data.markdown_url', route('skills.markdown', $skill->slug))
            ->assertJsonPath('data.download_url', route('skills.download', $skill->slug));
        $this->get(route('skills.markdown', $skill->slug))->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderMissing('Content-Disposition')
            ->assertSee($json->json('data.title'), false)
            ->assertSee($json->json('data.summary'), false)
            ->assertSee('Catalog note.', false)->assertSee('Create a deck', false)
            ->assertSee('Requires local tools', false)->assertSee('"model":"Example"', false)
            ->assertSee($instructions, false)->assertDontSee('ai_review_details', false);
        $this->get(route('skills.download', $skill->slug))->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertDownload('SKILL.md')->assertStreamedContent($instructions);
        $this->get(route('detail', $skill->slug))->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('rel="alternate" type="text/markdown"', false)
            ->assertSee(route('skills.markdown', $skill->slug), false)
            ->assertSee('rel="alternate" type="application/json"', false);
    }

    public function test_drafts_and_unknown_slugs_are_unavailable_in_all_formats(): void
    {
        $draft = Skill::factory()->create();
        foreach ([$draft->slug, 'missing-skill'] as $slug) {
            foreach (['skills.markdown', 'skills.download', 'detail', 'api.public.v1.skills.show'] as $route) {
                $this->get(route($route, $slug))->assertNotFound();
            }
        }
    }

    public function test_legacy_records_and_missing_optional_fields_are_supported(): void
    {
        $skill = Skill::factory()->published()->create(['instructions' => 'Legacy instructions.']);
        $this->get(route('skills.markdown', $skill->slug))->assertOk()
            ->assertSee('Legacy instructions.', false)->assertDontSee('### Compatibility', false);
        $this->get(route('skills.download', $skill->slug))->assertDownload($skill->slug.'.md')
            ->assertStreamedContent('Legacy instructions.');
    }

    public function test_license_package_contains_original_markdown_and_verified_license(): void
    {
        $instructions = "# Example\n\n    keep indentation\n";
        $licenseHash = 'bc6b3af2f331cbc7fb0da1344efb2cbe5877a31498b4d70dbc7000f3405a1362';
        $skill = Skill::factory()->published()->create([
            'slug' => 'license-package-test',
            'source_url' => 'https://example.com/SKILL.md',
            'source_markdown' => $instructions,
            'license' => 'https://example.com/LICENSE.txt',
        ]);
        config(['skill_license_packages.'.$skill->slug => [
            'source_url' => $skill->source_url,
            'source_sha256' => hash('sha256', $instructions),
            'license_url' => $skill->license,
            'license_sha256' => $licenseHash,
        ]]);

        $this->get(route('detail', $skill->slug))->assertOk()->assertSee(route('skills.package', $skill->slug), false);
        $this->getJson(route('api.public.v1.skills.show', $skill->slug))->assertOk()
            ->assertJsonPath('data.license_package_url', route('skills.package', $skill->slug));
        $response = $this->get(route('skills.package', $skill->slug))->assertOk()
            ->assertHeader('Content-Type', 'application/zip')->assertHeader('X-Robots-Tag', 'noindex')
            ->assertDownload($skill->slug.'-with-license.zip');

        $path = tempnam(sys_get_temp_dir(), 'test-skill-zip-');
        try {
            file_put_contents($path, $response->streamedContent());
            $archive = new ZipArchive;
            $this->assertTrue($archive->open($path));
            $this->assertSame($instructions, $archive->getFromName('SKILL.md'));
            $this->assertSame(file_get_contents(resource_path('skill-licenses/'.$licenseHash.'.txt')), $archive->getFromName('LICENSE.txt'));
            $this->assertSame(2, $archive->numFiles);
            $archive->close();
        } finally {
            unlink($path);
        }

        $this->get(route('skills.download', $skill->slug))->assertStreamedContent($instructions);
        DB::table('skills')->where('id', $skill->id)->update(['source_markdown' => 'A different source']);
        $this->get(route('skills.package', $skill->slug))->assertNotFound();
        $this->get(route('detail', $skill->slug))->assertDontSee(route('skills.package', $skill->slug), false);
        DB::table('skills')->where('id', $skill->id)->update([
            'source_markdown' => $instructions,
            'license' => 'https://example.com/different-license.txt',
        ]);
        $this->get(route('skills.package', $skill->slug))->assertNotFound();
    }

    public function test_license_package_is_unavailable_for_drafts_and_unreviewed_sources(): void
    {
        $draft = Skill::factory()->create();
        $published = Skill::factory()->published()->create();

        $this->get(route('skills.package', $draft->slug))->assertNotFound();
        $this->get(route('skills.package', $published->slug))->assertNotFound();
    }
}
