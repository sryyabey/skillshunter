<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Models\SkillSuggestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SuggestionReviewController extends Controller
{
    public function claim(): JsonResponse
    {
        return DB::transaction(function (): JsonResponse {
            $suggestion = SkillSuggestion::where(function ($query): void {
                $query->where('review_status', 'queued')->orWhere(function ($query): void {
                    $query->where('review_status', 'fetching')->where('review_lease_until', '<=', now());
                });
            })->orderBy('id')->lockForUpdate()->first();
            if (! $suggestion) {
                return response()->json(['data' => null]);
            }
            $suggestion->forceFill(['review_status' => 'fetching', 'review_lease' => Str::random(64),
                'review_lease_until' => now()->addMinutes(15), 'review_error' => null])->save();

            return response()->json(['data' => ['id' => $suggestion->id, 'github_url' => $suggestion->github_url,
                'lease' => $suggestion->review_lease]]);
        }, attempts: 3);
    }

    public function complete(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['lease' => ['required', 'string', 'size:64'],
            'skill_id' => ['nullable', 'integer', 'exists:skills,id', 'required_without:error'],
            'source_commit' => ['required_with:skill_id', 'nullable', 'regex:/\A[0-9a-f]{40}\z/'],
            'error' => ['nullable', 'string', 'max:500', 'required_without:skill_id']]);

        return DB::transaction(function () use ($id, $data): JsonResponse {
            $suggestion = SkillSuggestion::lockForUpdate()->findOrFail($id);
            abort_unless($suggestion->review_status === 'fetching' && $suggestion->review_lease_until?->isFuture()
                && hash_equals((string) $suggestion->review_lease, $data['lease']), 409);
            if (! empty($data['skill_id'])) {
                $skill = Skill::findOrFail($data['skill_id']);
                $pattern = '~\Ahttps://github\.com/([^/]+/[^/]+)/blob/([^/]+)/(.+)\z~i';
                $requested = preg_match($pattern, $suggestion->github_url, $requestedParts);
                $actual = preg_match($pattern, $skill->source_url ?? '', $actualParts);
                abort_unless($requested && $actual && strcasecmp($requestedParts[1], $actualParts[1]) === 0
                    && $requestedParts[3] === $actualParts[3] && $actualParts[2] === $data['source_commit']
                    && $skill->source_commit === $data['source_commit']
                    && (! preg_match('/\A[0-9a-f]{40}\z/', $requestedParts[2]) || $requestedParts[2] === $data['source_commit']),
                    422, 'Skill source does not match suggestion.');
            }
            $suggestion->forceFill(['review_status' => empty($data['skill_id']) ? 'failed' : 'linked',
                'skill_id' => $data['skill_id'] ?? null, 'review_error' => $data['error'] ?? null,
                'review_lease' => null, 'review_lease_until' => null])->save();

            return response()->json(['data' => ['status' => $suggestion->review_status]]);
        }, attempts: 3);
    }
}
