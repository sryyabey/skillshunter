<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\RiskAiRun;
use App\Models\Skill;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RiskAiSyncController extends Controller
{
    public const STATES = ['pending', 'retry', 'flagged_for_review', 'scan_incomplete', 'no_findings_after_rescan', 'removed', 'needs_attention'];

    public function capabilities(): JsonResponse
    {
        return response()->json(['api_version' => 1, 'mode' => 'report_only', 'max_results' => 50]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'run_key' => ['required', 'regex:/\A[0-9a-f]{64}\z/'],
            'run' => ['required', 'array:model,policy_version,status,total,completed,remaining,states,current_slug,started_at,worker_updated_at,observed_at'],
            'run.model' => ['required', 'string', 'max:100'],
            'run.policy_version' => ['required', 'in:riskai-catalog-v2'],
            'run.status' => ['required', Rule::in(['running', 'waiting', 'completed', 'failed', 'stopped'])],
            'run.total' => ['required', 'integer', 'min:0', 'max:1000000'],
            'run.completed' => ['required', 'integer', 'min:0'],
            'run.remaining' => ['required', 'integer', 'min:0'],
            'run.states' => ['present', 'array:'.implode(',', self::STATES)],
            'run.states.*' => ['integer', 'min:0'],
            'run.current_slug' => ['nullable', 'string', 'max:255'],
            'run.started_at' => ['nullable', 'date'],
            'run.worker_updated_at' => ['nullable', 'date'],
            'run.observed_at' => ['required', 'date'],
            'results' => ['present', 'array', 'list', 'max:50'],
            'results.*' => ['array:skill_slug,status,attempts,risk_level,coverage_complete,coverage_issues,findings,findings_count,model_review,source_url,source_commit,assessed_at,issue'],
            'results.*.skill_slug' => ['required', 'string', 'max:255', 'distinct'],
            'results.*.status' => ['required', Rule::in(self::STATES)],
            'results.*.attempts' => ['required', 'integer', 'min:0'],
            'results.*.risk_level' => ['nullable', Rule::in(['high', 'review_required', 'no_findings'])],
            'results.*.coverage_complete' => ['nullable', 'boolean'],
            'results.*.coverage_issues' => ['nullable', 'array', 'max:100'],
            'results.*.coverage_issues.*' => ['string', 'max:255'],
            'results.*.findings_count' => ['required', 'integer', 'min:0'],
            'results.*.findings' => ['present', 'array', 'max:200'],
            'results.*.findings.*' => ['array:code,path,line,severity'],
            'results.*.findings.*.code' => ['required', 'string', 'max:100'],
            'results.*.findings.*.path' => ['required', 'string', 'max:1000'],
            'results.*.findings.*.line' => ['required', 'integer', 'min:1'],
            'results.*.findings.*.severity' => ['nullable', 'in:high,medium'],
            'results.*.model_review' => ['nullable', 'array:status,model,assessment,focus'],
            'results.*.model_review.status' => ['required_with:results.*.model_review', 'in:reviewed,unavailable'],
            'results.*.model_review.model' => ['required_with:results.*.model_review', 'string', 'max:100'],
            'results.*.model_review.assessment' => ['nullable', 'in:risk_remains,insufficient_evidence,no_additional_risk'],
            'results.*.model_review.focus' => ['nullable', 'in:credentials,endpoint_ownership,coverage,none'],
            'results.*.source_url' => ['nullable', 'string', 'url:https', 'max:2048'],
            'results.*.source_commit' => ['nullable', 'regex:/\A[0-9a-f]{40}\z/'],
            'results.*.assessed_at' => ['nullable', 'date'],
            'results.*.issue' => ['nullable', 'string', 'max:255'],
        ]);
        $summary = $data['run'];
        $terminal = ['flagged_for_review', 'scan_incomplete', 'no_findings_after_rescan', 'removed', 'needs_attention'];
        if ($summary['total'] !== $summary['completed'] + $summary['remaining']
            || array_sum($summary['states']) !== $summary['total']
            || array_sum(array_intersect_key($summary['states'], array_flip($terminal))) !== $summary['completed']
            || ($summary['status'] === 'completed' && $summary['remaining'] !== 0)) {
            throw ValidationException::withMessages(['run' => 'Inconsistent progress counters.']);
        }

        return DB::transaction(function () use ($data, $summary): JsonResponse {
            $run = RiskAiRun::firstOrCreate(['run_key' => $data['run_key']], [...$summary, 'synced_at' => now()]);
            $run = RiskAiRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
            if ($run->observed_at->greaterThan(CarbonImmutable::parse($summary['observed_at']))) {
                return response()->json(['data' => ['run_id' => $run->id, 'stale' => true]]);
            }
            $run->fill([...$summary, 'synced_at' => now()])->save();
            $skills = Skill::whereIn('slug', array_column($data['results'], 'skill_slug'))->pluck('id', 'slug');
            foreach ($data['results'] as $result) {
                $run->results()->updateOrCreate(['skill_slug' => $result['skill_slug']], [
                    ...$result, 'skill_id' => $skills[$result['skill_slug']] ?? null,
                ]);
            }

            return response()->json(['data' => ['run_id' => $run->id, 'accepted' => count($data['results']), 'stale' => false]]);
        }, attempts: 3);
    }
}
