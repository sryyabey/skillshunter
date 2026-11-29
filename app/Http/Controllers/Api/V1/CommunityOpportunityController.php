<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CommunityOpportunityResource;
use App\Models\CommunityOpportunity;
use App\Models\CommunitySource;
use App\Models\Skill;
use App\Support\CommunityWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CommunityOpportunityController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(['queued', 'running', 'needs_review', 'ready', 'rejected', 'shared', 'failed'])],
            'community_source_id' => ['sometimes', 'required', 'integer'],
            'per_page' => ['sometimes', 'required', 'integer', 'between:1,100'],
        ]);

        return CommunityOpportunityResource::collection(CommunityOpportunity::query()
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when(isset($filters['community_source_id']), fn (Builder $query) => $query->where('community_source_id', $filters['community_source_id']))
            ->orderByDesc('id')->paginate($filters['per_page'] ?? 25));
    }

    public function show(CommunityOpportunity $opportunity): CommunityOpportunityResource
    {
        return new CommunityOpportunityResource($opportunity);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'community_source_id' => ['required', 'integer', 'exists:community_sources,id'],
            'url' => ['required', 'url:https', 'max:2048'],
            'title' => ['required', 'string', 'max:500'], 'body' => ['required', 'string', 'max:30000'],
            'posted_at' => ['required', 'date', 'before_or_equal:now', 'after:'.now()->subDays(30)->toDateTimeString()],
        ]);
        $source = CommunitySource::findOrFail($data['community_source_id']);
        abort_unless($source->allowsDrafting(), 422, 'Community access must be enabled and approved.');
        $data['url'] = CommunityWorkflow::canonicalUrl($data['url']);
        abort_unless(parse_url($data['url'], PHP_URL_HOST) === parse_url(CommunityWorkflow::canonicalUrl($source->url), PHP_URL_HOST),
            422, 'The post must belong to the configured community host.');
        $hash = hash('sha256', $data['url']);
        $opportunity = CommunityOpportunity::firstOrCreate(['url_hash' => $hash], $data + ['fetched_at' => now()]);
        abort_unless($opportunity->community_source_id === $source->id, 409, 'This post already belongs to another community.');

        return (new CommunityOpportunityResource($opportunity))->response()->setStatusCode($opportunity->wasRecentlyCreated ? 201 : 200);
    }

    public function skills(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'max:160']]);
        $skills = Skill::published()->catalogSearch($data['q'], allowPartial: true)->limit(8)
            ->get(['id', 'title', 'slug', 'summary', 'use_cases', 'limitations']);

        return response()->json(['data' => $skills->map(fn (Skill $skill): array => [
            'id' => $skill->id, 'title' => $skill->title, 'summary' => $skill->summary,
            'use_cases' => $skill->use_cases, 'limitations' => $skill->limitations,
            'url' => config('community.product.url').'/skills/'.rawurlencode($skill->slug),
        ])]);
    }

    public function claim(): JsonResponse
    {
        return DB::transaction(function (): JsonResponse {
            CommunityOpportunity::where('status', 'running')->where('lease_until', '<=', now())->where('attempts', '>=', 3)
                ->update(['status' => 'failed', 'lease_hash' => null, 'lease_until' => null, 'error' => 'Worker lease expired.']);
            $opportunity = CommunityOpportunity::query()->where('attempts', '<', 3)
                ->whereRelation('source', 'is_active', true)->whereRelation('source', 'access_approved', true)
                ->whereHas('source', fn (Builder $query) => $query->where('promotion_policy', '!=', 'prohibited'))
                ->where('posted_at', '>=', now()->subDays(30))
                ->where(fn (Builder $query) => $query
                    ->where(fn (Builder $queued) => $queued->where('status', 'queued')
                        ->where(fn (Builder $available) => $available->whereNull('available_at')->orWhere('available_at', '<=', now())))
                    ->orWhere(fn (Builder $running) => $running->where('status', 'running')->where('lease_until', '<=', now())))
                ->orderBy('id')->lockForUpdate()->first();
            if (! $opportunity) {
                return response()->json(['data' => null]);
            }
            $source = CommunitySource::lockForUpdate()->findOrFail($opportunity->community_source_id);
            abort_unless($source->allowsDrafting(), 409, 'Community access changed.');
            $lease = Str::random(64);
            $opportunity->forceFill([
                'status' => 'running', 'attempts' => $opportunity->attempts + 1,
                'lease_hash' => hash('sha256', $lease), 'lease_until' => now()->addMinutes(20),
                'context_hash' => CommunityWorkflow::contextHash($opportunity, $source), 'error' => null,
            ])->save();

            return response()->json(['data' => [
                'opportunity' => new CommunityOpportunityResource($opportunity), 'source' => $source,
                'lease_token' => $lease, 'lease_until' => $opportunity->lease_until->toIso8601String(),
                'model' => config('community.model'), 'product' => config('community.product'),
            ]]);
        }, attempts: 3);
    }

    public function complete(Request $request, CommunityOpportunity $opportunity): JsonResponse
    {
        $data = $request->validate([
            'lease_token' => ['required', 'string', 'size:64'], 'status' => ['required', 'in:completed,failed'],
            'error' => ['required_if:status,failed', 'nullable', 'string', 'max:1000'],
            'retryable' => ['sometimes', 'boolean'],
            'model' => ['required_if:status,completed', 'string', Rule::in([config('community.model')])],
            'draft_text' => ['required_if:status,completed', 'string', 'max:10000'],
            'matched_skill_id' => ['nullable', 'integer', Rule::exists('skills', 'id')->where('is_published', true)],
            'analysis' => ['required_if:status,completed', 'array:relevance_score,intent,reason,recommendation,rule_concerns'],
            'analysis.relevance_score' => ['required_if:status,completed', 'integer', 'between:0,100'],
            'analysis.intent' => ['required_if:status,completed', 'string', 'max:1000'],
            'analysis.reason' => ['required_if:status,completed', 'string', 'max:3000'],
            'analysis.recommendation' => ['required_if:status,completed', 'in:reply,skip,review'],
            'analysis.rule_concerns' => ['present_if:status,completed', 'array', 'list', 'max:10'],
            'analysis.rule_concerns.*' => ['string', 'max:500'],
        ]);

        return DB::transaction(function () use ($opportunity, $data): JsonResponse {
            $record = CommunityOpportunity::lockForUpdate()->findOrFail($opportunity->id);
            abort_unless($record->status === 'running' && $record->lease_until?->isFuture()
                && hash_equals((string) $record->lease_hash, hash('sha256', $data['lease_token'])), 409, 'Worker lease expired.');
            $source = CommunitySource::lockForUpdate()->findOrFail($record->community_source_id);
            abort_unless($source->allowsDrafting()
                && hash_equals((string) $record->context_hash, CommunityWorkflow::contextHash($record, $source)),
                409, 'Community rules or post context changed. Reclaim after lease expiry.');
            $attributes = ['lease_hash' => null, 'lease_until' => null, 'context_hash' => null];
            if ($data['status'] === 'failed') {
                $retry = ($data['retryable'] ?? false) && $record->attempts < 3;
                $attributes += ['status' => $retry ? 'queued' : 'failed', 'available_at' => $retry ? now()->addMinutes(10) : null, 'error' => $data['error']];
            } else {
                $attributes += [
                    'status' => 'needs_review', 'available_at' => null, 'analysis' => $data['analysis'],
                    'draft_text' => $data['draft_text'], 'model' => $data['model'],
                    'matched_skill_id' => $data['matched_skill_id'] ?? null, 'error' => null,
                ];
            }
            $record->forceFill($attributes)->save();

            return (new CommunityOpportunityResource($record))->response();
        }, attempts: 3);
    }
}
