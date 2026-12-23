<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PromptJob;
use App\Models\PromptSource;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrchestratorController extends Controller
{
    public function snapshot(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'scoped_skills' => ['sometimes', 'boolean'],
            'skill_ids' => ['sometimes', 'array', 'list', 'max:100'],
            'skill_ids.*' => ['integer', 'min:1', 'distinct'],
            'run_id' => ['sometimes', 'uuid'],
        ]);
        $quality = Skill::whereNull('ai_reviewed_at')->whereNull('ai_review_rejected_at')
            ->where(fn (Builder $query) => $query->whereLike('source_url', 'https://github.com/%/blob/%/SKILL.md')
                ->orWhereIn('id', DB::table('skill_discovered_sources')->select('skill_id')->whereNotNull('skill_id')));
        $risk = Skill::whereNotNull('ai_reviewed_at')->whereNotNull('source_commit')->whereNotNull('source_url')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('risk_ai_results')
                    ->whereColumn('risk_ai_results.skill_id', 'skills.id')
                    ->whereColumn('risk_ai_results.source_commit', 'skills.source_commit')
                    ->whereColumn('risk_ai_results.assessed_at', '>=', 'skills.ai_reviewed_at')
                    ->whereIn('risk_ai_results.status', ['flagged_for_review', 'scan_incomplete', 'no_findings_after_rescan', 'needs_attention']);
            });
        if ($request->boolean('scoped_skills')) {
            $quality->whereIn('id', $filters['skill_ids'] ?? []);
            $risk->whereIn('id', $filters['skill_ids'] ?? []);
        }
        $available = fn (Builder $query) => $query->whereNull('ai_review_lease_until')->orWhere('ai_review_lease_until', '<=', now());
        $promptQueues = [];
        foreach (['discovery', 'quality', 'risk'] as $stage) {
            $query = PromptJob::where('stage', $stage)->when(isset($filters['run_id']), fn (Builder $query) => $query->where('run_id', $filters['run_id']))->where('attempts', '<', config('prompts.max_attempts'))
                ->whereHas('source', fn (Builder $source) => $source->where('is_enabled', true)->where('reuse_approved', true))
                ->where(fn (Builder $query) => $query->whereNull('prompt_id')->orWhereHas('prompt', fn (Builder $prompt) => $prompt->whereColumn('prompts.revision', 'prompt_jobs.prompt_revision')));
            $ready = (clone $query)->where(fn (Builder $query) => $query
                ->where(fn (Builder $queued) => $queued->where('status', 'queued')->where(fn (Builder $available) => $available->whereNull('available_at')->orWhere('available_at', '<=', now())))
                ->orWhere(fn (Builder $running) => $running->where('status', 'running')->where('lease_until', '<=', now())))->count();
            $pending = (clone $query)->whereIn('status', ['queued', 'running'])->count();
            $promptQueues[$stage] = ['ready' => $ready, 'pending' => $pending];
        }

        $target = $request->boolean('scoped_skills') ? (clone $quality)->where($available)->suggestedFirst()->orderBy('created_at')->orderBy('id')->first() : null;

        return response()->json(['data' => [
            'manual_requests_supported' => true,
            'version' => 1, 'observed_at' => now()->toISOString(), 'publication' => 'editor_only',
            'skills' => [
                'quality_ready' => (clone $quality)->where($available)->count(), 'quality_pending' => $quality->count(),
                'quality_target' => $target ? ['skill_slug' => $target->slug, 'source_revision' => ['url' => $target->source_url, 'commit' => $target->source_commit, 'sha256' => hash('sha256', $target->source_markdown ?? '')]] : null,
                'risk_ready' => $risk->count(), 'risk_next' => (clone $risk)->suggestedFirst()->orderBy('ai_reviewed_at')->orderBy('id')->value('slug'),
            ],
            'prompts' => $promptQueues,
            'prompt_source_available' => PromptSource::supported()->where('is_enabled', true)->where('reuse_approved', true)->exists(),
        ]]);
    }

    public function seedPrompts(Request $request): JsonResponse
    {
        $data = $request->validate([
            'day' => ['required', 'date_format:Y-m-d'], 'limit' => ['required', 'integer', 'min:1', 'max:100'],
            'request_id' => ['sometimes', 'uuid'], 'topic' => ['sometimes', 'nullable', 'string', 'max:200'],
        ]);

        return DB::transaction(function () use ($data): JsonResponse {
            $hash = hash('sha256', isset($data['request_id']) ? 'manual:'.$data['request_id'] : 'orchestrator:'.$data['day']);
            $runId = substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-4'.substr($hash, 13, 3).'-a'.substr($hash, 17, 3).'-'.substr($hash, 20, 12);
            $marker = PromptJob::where('run_id', $runId)->where('stage', 'discovery')->first();
            if (! $marker) {
                $source = PromptSource::supported()->where('is_enabled', true)->where('reuse_approved', true)
                    ->orderBy(PromptJob::select('created_at')->whereColumn('prompt_source_id', 'prompt_sources.id')
                        ->where('stage', 'discovery')->latest('id')->limit(1))
                    ->orderBy('id')->lockForUpdate()->first();
                if (! $source) {
                    return response()->json(['data' => ['status' => 'no_approved_source']]);
                }
                $active = isset($data['request_id']) ? null : PromptJob::where('prompt_source_id', $source->id)->where('stage', 'discovery')->whereIn('status', ['queued', 'running'])->first();
                $marker = PromptJob::create(['run_id' => $runId, 'stage' => 'discovery', 'prompt_source_id' => $source->id, 'result_limit' => $data['limit'], 'topic' => $data['topic'] ?? null]);
                if ($active) {
                    $marker->forceFill(['status' => 'cancelled', 'result' => ['reused_job_id' => $active->id]])->save();
                }
            }

            return response()->json(['data' => ['status' => 'scheduled', 'job_id' => $marker->result['reused_job_id'] ?? $marker->id, 'run_id' => $marker->run_id]]);
        }, attempts: 3);
    }
}
