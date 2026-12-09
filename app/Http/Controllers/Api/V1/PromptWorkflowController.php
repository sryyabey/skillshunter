<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompletePromptJobRequest;
use App\Models\Prompt;
use App\Models\PromptJob;
use App\Services\PromptWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromptWorkflowController extends Controller
{
    public function capabilities(): JsonResponse
    {
        return response()->json(['data' => [
            'version' => 1, 'scoped_claims' => true, 'stages' => ['discovery', 'quality', 'risk'], 'categories' => Prompt::CATEGORIES,
            'lease_minutes' => config('prompts.lease_minutes'), 'max_attempts' => config('prompts.max_attempts'),
            'max_results' => config('prompts.max_results'), 'publication' => 'editor_only',
            'template_variable_syntax' => '{{name}}',
            'quality_verdicts' => ['passed', 'rejected'], 'risk_verdicts' => ['low', 'medium', 'high', 'blocked'],
            'report_fields' => ['verdict', 'summary', 'findings', 'model', 'test_method', 'evidence'],
            'test_methods' => ['review_only', 'execution'],
            'execution_evidence_required' => true,
            'candidate_fields' => ['external_id', 'source_url', 'title', 'category', 'language', 'summary', 'template', 'variables', 'compatible_tools', 'sample_input', 'sample_output'],
            'variable_fields' => ['name', 'label', 'default', 'required'],
        ]]);
    }

    public function claim(Request $request, string $stage, PromptWorkflow $workflow): JsonResponse
    {
        $data = $request->validate(['run_id' => ['sometimes', 'uuid']]);

        return response()->json(['data' => $workflow->claim($stage, $data['run_id'] ?? null)]);
    }

    public function complete(CompletePromptJobRequest $request, int $job, string $stage, PromptWorkflow $workflow): JsonResponse
    {
        $record = $workflow->complete($stage, $job, $request->validated());

        return response()->json(['data' => $record->only(['id', 'run_id', 'stage', 'status', 'result', 'lease_until', 'available_at'])]);
    }

    public function run(string $run, string $stage): JsonResponse
    {
        $jobs = PromptJob::where('run_id', $run)->get();
        abort_if($jobs->isEmpty(), 404);

        return response()->json(['data' => [
            'run_id' => $run,
            'status' => $jobs->contains(fn (PromptJob $job) => in_array($job->status, ['queued', 'running'], true))
                ? 'active' : ($jobs->contains('status', 'failed') ? 'partial_failure' : 'completed'),
            'counts' => $jobs->groupBy('stage')->map(fn ($group) => $group->countBy('status')),
        ]]);
    }
}
