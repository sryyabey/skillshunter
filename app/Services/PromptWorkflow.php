<?php

namespace App\Services;

use App\Models\Prompt;
use App\Models\PromptJob;
use App\Models\PromptSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PromptWorkflow
{
    public function queueDiscovery(PromptSource $source, ?string $topic, int $limit): PromptJob
    {
        abort_unless($source->is_enabled && $source->reuse_approved, 422, 'Enable and approve source reuse first.');
        abort_unless($limit >= 1 && $limit <= config('prompts.max_results'), 422, 'Invalid result limit.');

        return DB::transaction(function () use ($source, $topic, $limit): PromptJob {
            $source = PromptSource::whereKey($source->id)->lockForUpdate()->firstOrFail();
            abort_unless($source->is_enabled && $source->reuse_approved, 422, 'Source is not approved.');
            $existing = PromptJob::where('prompt_source_id', $source->id)->where('stage', 'discovery')
                ->whereIn('status', ['queued', 'running'])->first();

            return $existing ?? PromptJob::create([
                'run_id' => (string) Str::uuid(), 'stage' => 'discovery', 'prompt_source_id' => $source->id,
                'topic' => $topic, 'result_limit' => $limit,
            ]);
        });
    }

    public function queueReview(Prompt $prompt): PromptJob
    {
        return DB::transaction(function () use ($prompt): PromptJob {
            $prompt = Prompt::lockForUpdate()->findOrFail($prompt->id);
            abort_unless($prompt->source->allowsUrl($prompt->source_url), 422, 'Source is not approved.');
            $job = PromptJob::firstOrCreate([
                'prompt_id' => $prompt->id, 'prompt_revision' => $prompt->revision, 'stage' => 'quality',
            ], ['run_id' => (string) Str::uuid(), 'prompt_source_id' => $prompt->prompt_source_id]);
            if ($job->status === 'failed') {
                $job->forceFill(['status' => 'queued', 'attempts' => 0, 'error' => null, 'available_at' => null])->save();
            }

            return $job;
        });
    }

    public function retry(PromptJob $job): void
    {
        DB::transaction(function () use ($job): void {
            $job = PromptJob::lockForUpdate()->findOrFail($job->id);
            abort_unless($job->status === 'failed', 409, 'Only failed jobs can be retried.');
            $source = $job->source;
            abort_unless($source->is_enabled && $source->reuse_approved, 422, 'Source is not approved.');
            if ($job->prompt_id) {
                $prompt = Prompt::lockForUpdate()->findOrFail($job->prompt_id);
                abort_unless($prompt->revision === $job->prompt_revision, 409, 'Queue a review for the current revision instead.');
                abort_unless($source->allowsUrl($prompt->source_url), 422, 'Prompt source URL is not allowed.');
            }
            $job->forceFill(['status' => 'queued', 'attempts' => 0, 'error' => null, 'available_at' => null, 'lease_hash' => null, 'lease_until' => null])->save();
        });
    }

    public function claim(string $stage, ?string $runId = null): ?array
    {
        return DB::transaction(function () use ($stage, $runId): ?array {
            $max = config('prompts.max_attempts');
            PromptJob::where('stage', $stage)->whereIn('status', ['queued', 'running'])
                ->where('attempts', '>=', $max)
                ->where(fn (Builder $query) => $query->where('status', 'queued')->orWhere('lease_until', '<=', now()))
                ->update(['status' => 'failed', 'lease_hash' => null, 'lease_until' => null, 'error' => 'Worker retry limit reached.']);

            // Old revisions can never be reviewed or published using a newer template.
            PromptJob::where('stage', $stage)->whereIn('status', ['queued', 'running'])
                ->whereNotNull('prompt_id')->whereHas('prompt', fn (Builder $query) => $query->whereColumn('prompts.revision', '!=', 'prompt_jobs.prompt_revision'))
                ->update(['status' => 'cancelled', 'lease_hash' => null, 'lease_until' => null]);

            $job = PromptJob::where('stage', $stage)->when($runId !== null, fn (Builder $query) => $query->where('run_id', $runId))->where('attempts', '<', $max)
                ->whereHas('source', fn (Builder $source) => $source->where('is_enabled', true)->where('reuse_approved', true))
                ->where(fn (Builder $query) => $query
                    ->where(fn (Builder $queued) => $queued->where('status', 'queued')->where(fn (Builder $available) => $available->whereNull('available_at')->orWhere('available_at', '<=', now())))
                    ->orWhere(fn (Builder $running) => $running->where('status', 'running')->where('lease_until', '<=', now())))
                ->orderBy('id')->lockForUpdate()->first();
            if (! $job) {
                return null;
            }
            $token = Str::random(64);
            $job->forceFill([
                'status' => 'running', 'attempts' => $job->attempts + 1,
                'lease_hash' => hash('sha256', $token), 'lease_until' => now()->addMinutes(config('prompts.lease_minutes')),
                'available_at' => null,
            ])->save();

            return [
                'id' => $job->id, 'run_id' => $job->run_id, 'stage' => $stage, 'lease_token' => $token,
                'lease_until' => $job->lease_until->toAtomString(), 'topic' => $job->topic, 'result_limit' => $job->result_limit,
                'source' => $job->source->only(['id', 'name', 'url', 'license', 'license_notes']),
                'prompt' => $job->prompt?->only(array_merge(['id', 'revision', 'quality_report'], Prompt::CONTENT_FIELDS)),
            ];
        }, attempts: 3);
    }

    public function complete(string $stage, int $id, array $data): PromptJob
    {
        return DB::transaction(function () use ($stage, $id, $data): PromptJob {
            $job = PromptJob::where('stage', $stage)->lockForUpdate()->findOrFail($id);
            abort_unless($job->status === 'running' && $job->lease_until?->isFuture()
                && hash_equals((string) $job->lease_hash, hash('sha256', $data['lease_token'])), 409, 'Worker lease expired.');
            $source = PromptSource::lockForUpdate()->findOrFail($job->prompt_source_id);
            abort_unless($source->is_enabled && $source->reuse_approved, 409, 'Source approval has been withdrawn.');
            $prompt = $job->prompt_id ? Prompt::lockForUpdate()->findOrFail($job->prompt_id) : null;
            abort_if($prompt && $prompt->revision !== $job->prompt_revision, 409, 'Prompt changed; queue a review of the new revision.');
            if ($data['status'] === 'running') {
                $job->forceFill(['lease_until' => now()->addMinutes(config('prompts.lease_minutes'))])->save();

                return $job;
            }
            if ($data['status'] === 'failed') {
                $retry = ($data['retryable'] ?? false) && $job->attempts < config('prompts.max_attempts');
                $job->forceFill([
                    'status' => $retry ? 'queued' : 'failed', 'error' => $data['error'],
                    'available_at' => $retry ? now()->addMinutes(10) : null, 'lease_hash' => null, 'lease_until' => null,
                ])->save();

                return $job;
            }
            if ($stage === 'discovery') {
                $result = $this->importCandidates($job, $source, $data['candidates']);
            } else {
                abort_unless($prompt && $source->allowsUrl($prompt->source_url), 409, 'Prompt source is no longer allowed.');
                $report = $data['report'];
                if ($stage === 'quality') {
                    $prompt->forceFill(['quality_status' => $report['verdict'], 'quality_report' => $report, 'quality_reviewed_at' => now()])->save();
                    if ($report['verdict'] === 'passed') {
                        PromptJob::firstOrCreate([
                            'prompt_id' => $prompt->id, 'prompt_revision' => $prompt->revision, 'stage' => 'risk',
                        ], ['run_id' => $job->run_id, 'prompt_source_id' => $source->id]);
                    }
                } else {
                    abort_unless($prompt->quality_status === 'passed', 409, 'Quality review must pass first.');
                    $prompt->forceFill(['risk_status' => $report['verdict'], 'risk_report' => $report, 'risk_reviewed_at' => now()])->save();
                }
                $result = $report;
            }
            $job->forceFill(['status' => 'completed', 'result' => $result, 'error' => null, 'lease_hash' => null, 'lease_until' => null, 'available_at' => null])->save();

            return $job;
        }, attempts: 3);
    }

    private function importCandidates(PromptJob $job, PromptSource $source, array $candidates): array
    {
        if (count($candidates) > $job->result_limit) {
            throw ValidationException::withMessages(['candidates' => 'Discovery result limit exceeded.']);
        }
        $result = ['created' => 0, 'duplicates' => 0, 'prompt_ids' => []];
        foreach ($candidates as $index => $candidate) {
            if (! $source->allowsUrl($candidate['source_url'])) {
                throw ValidationException::withMessages(["candidates.{$index}.source_url" => 'URL must be inside the approved source URL.']);
            }
            preg_match_all('/\{\{([a-z][a-z0-9_]{0,49})\}\}/', $candidate['template'], $matches);
            $names = array_column($candidate['variables'], 'name');
            $placeholders = array_values(array_unique($matches[1]));
            if (count($names) !== count(array_unique($names)) || array_diff($names, $placeholders) || array_diff($placeholders, $names)) {
                throw ValidationException::withMessages(["candidates.{$index}.variables" => 'Variables must uniquely match the {{name}} placeholders.']);
            }
            $identity = hash('sha256', $source->id.':'.$candidate['external_id']);
            if (Prompt::where('source_identity', $identity)->orWhere('content_hash', Prompt::fingerprint($candidate['template']))->exists()) {
                $result['duplicates']++;

                continue;
            }
            $slug = Str::slug($candidate['title']) ?: 'prompt';
            $prompt = Prompt::create($candidate + ['prompt_source_id' => $source->id, 'slug' => $slug.'-'.substr($identity, 0, 12)]);
            PromptJob::create([
                'run_id' => $job->run_id, 'stage' => 'quality', 'prompt_source_id' => $source->id,
                'prompt_id' => $prompt->id, 'prompt_revision' => $prompt->revision,
            ]);
            $result['created']++;
            $result['prompt_ids'][] = $prompt->id;
        }

        return $result;
    }
}
