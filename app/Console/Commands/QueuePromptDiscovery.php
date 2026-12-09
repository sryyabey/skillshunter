<?php

namespace App\Console\Commands;

use App\Models\PromptSource;
use App\Services\PromptWorkflow;
use Illuminate\Console\Command;

class QueuePromptDiscovery extends Command
{
    protected $signature = 'prompts:discover {source : Approved prompt source ID} {--topic= : Discovery topic} {--limit=20 : Maximum candidate count (1–100)}';

    protected $description = 'Queue a prompt discovery run for external AI workers';

    public function handle(PromptWorkflow $workflow): int
    {
        $source = PromptSource::find($this->argument('source'));
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT);
        if (! $source || ! $source->is_enabled || ! $source->reuse_approved || $limit === false || $limit < 1 || $limit > config('prompts.max_results') || mb_strlen($this->option('topic') ?? '') > 200) {
            $this->error('Choose an enabled, reuse-approved source, a limit between 1 and 100, and a topic of at most 200 characters.');

            return self::FAILURE;
        }
        $job = $workflow->queueDiscovery($source, $this->option('topic'), $limit);
        $this->info("Prompt run {$job->run_id}; discovery job {$job->id} ({$job->status}).");

        return self::SUCCESS;
    }
}
