<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TaskGuideFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => (string) Str::uuid(), 'title' => 'Turn meeting notes into actions',
            'summary' => 'Choose a workflow for decisions and follow-ups.', 'audience' => 'People with meeting notes.',
            'sample_input' => 'Mina will send the quote on Friday. The budget is undecided.',
            'baseline_prompt' => 'Extract decisions, tasks, owners and deadlines. Mark missing details as unspecified.',
            'checklist' => ['Preserve the owner and deadline.', 'Do not invent a budget decision.'],
            'recommendations' => [], 'is_published' => false,
        ];
    }
}
