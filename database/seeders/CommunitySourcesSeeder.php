<?php

namespace Database\Seeders;

use App\Models\CommunitySource;
use Illuminate\Database\Seeder;

class CommunitySourcesSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            [
                'name' => 'Cursor Community',
                'url' => 'https://forum.cursor.com/',
                'topics' => 'agent skills SKILL.md claude codex workflow directory reusable instructions',
                'promotion_policy' => 'restricted',
                'rules_summary' => 'Relevant projects built with or for Cursor may be shared, especially in Showcase. Contribute before promoting, disclose affiliation, and lead with useful help. Do not insert product links into unrelated support threads. Entirely AI-generated posts may be removed; a human must substantially review and personalize every draft. Automated posting bots are not allowed.',
            ],
            [
                'name' => 'Hugging Face Forums',
                'url' => 'https://discuss.huggingface.co/',
                'topics' => 'agent skills SKILL.md smolagents workflow tools directory reusable instructions',
                'promotion_policy' => 'unknown',
                'rules_summary' => 'Improve the discussion, stay on topic, and use the correct category. Spam, duplicate cross-posting, empty replies, and diverting discussions are prohibited. The reviewed general guidelines do not explicitly grant self-promotion permission. Check category-specific rules before sharing a SkillsHunter link.',
            ],
            [
                'name' => 'n8n Community',
                'url' => 'https://community.n8n.io/',
                'topics' => 'agent skills SKILL.md claude codex reusable workflow directory',
                'promotion_policy' => 'unknown',
                'rules_summary' => 'Make a useful contribution, keep replies relevant, and post in the correct category. Spam, repeated cross-posting, and derailing discussions are prohibited. General guidelines do not explicitly permit self-promotion; verify the applicable category and thread rules before linking SkillsHunter. A generic n8n support question alone is not a promotion opportunity.',
            ],
            [
                'name' => 'CrewAI Community',
                'url' => 'https://community.crewai.com/',
                'topics' => 'agent skills SKILL.md reusable tools workflow directory instructions',
                'promotion_policy' => 'unknown',
                'rules_summary' => 'Add a useful contribution, respect category definitions, and avoid spam, repeated cross-posts, or diverting another discussion. General guidelines do not explicitly permit commercial self-promotion. Verify category and thread rules before sharing a SkillsHunter link. Do not claim CrewAI compatibility unless documented for the specific skill.',
            ],
        ];

        foreach ($sources as $source) {
            CommunitySource::firstOrCreate(['url' => $source['url']], $source + [
                'platform' => 'discourse',
                'feed_url' => $source['url'].'latest.rss',
                'language' => 'en',
                'is_active' => false,
                'access_approved' => false,
                'access_notes' => 'Public RSS successfully fetched and parsed by CommunityAI on 2026-11-29. RSS availability alone is not approval of automated collection or AI processing; confirm applicable access terms before enabling this source.',
                'rules_url' => $source['url'].'guidelines',
                'rules_checked_at' => '2026-11-29 20:00:00',
            ]);
        }
    }
}
