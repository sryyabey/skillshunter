<?php

namespace Database\Seeders;

use App\Models\PromptSource;
use Illuminate\Database\Seeder;

class PromptSourcesSeeder extends Seeder
{
    public function run(): void
    {
        PromptSource::firstOrCreate(['url' => 'https://github.com/f/prompts.chat'], [
            'name' => 'prompts.chat', 'license' => 'CC0-1.0',
            'license_notes' => 'Prompt data only (prompts.csv / PROMPTS.md). Review https://github.com/f/prompts.chat/blob/main/LICENSE before enabling. Site code and authored documentation use a separate license.',
            'is_enabled' => false, 'reuse_approved' => false,
        ]);
    }
}
