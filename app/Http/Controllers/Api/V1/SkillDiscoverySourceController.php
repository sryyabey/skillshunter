<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Skill;
use App\Models\SkillSuggestion;
use App\Support\GitHubSuggestionSource;
use App\Support\SkillSourceReference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SkillDiscoverySourceController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'api_version' => 1,
            'platforms' => ['github', 'gitlab', 'bitbucket'],
            'sources' => DB::table('skill_discovered_sources')->count(),
            'pending_review' => Skill::whereIn('id', DB::table('skill_discovered_sources')->select('skill_id'))
                ->whereNull('ai_reviewed_at')->whereNull('ai_review_rejected_at')->count(),
            'pending_source_updates' => Skill::whereNotNull('pending_source_update')->count(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'source_url' => ['required', 'string', 'url:https', 'max:2048'],
            'source_commit' => ['required', 'regex:/\A[0-9a-f]{40}\z/'],
            'source_markdown' => ['required', 'string', 'max:100000', 'not_regex:/\x00/'],
            'suggestion_id' => ['nullable', 'integer', 'required_with:suggestion_lease'],
            'suggestion_lease' => ['nullable', 'string', 'size:64', 'required_with:suggestion_id'],
        ]);
        $reference = SkillSourceReference::parse($data['source_url'], $data['source_commit']);
        if ($reference === null) {
            throw ValidationException::withMessages(['source_url' => 'Use a pinned GitHub, GitLab.com or Bitbucket.org SKILL.md URL.']);
        }
        $hash = SkillSourceReference::fingerprint($data['source_markdown']);
        $identity = SkillSourceReference::identity($reference);

        return DB::transaction(function () use ($data, $reference, $hash, $identity): JsonResponse {
            $suggestion = null;
            if (! empty($data['suggestion_id'])) {
                $suggestion = SkillSuggestion::lockForUpdate()->findOrFail($data['suggestion_id']);
                abort_unless($suggestion->review_status === 'fetching' && $suggestion->review_lease_until?->isFuture()
                    && hash_equals((string) $suggestion->review_lease, $data['suggestion_lease'])
                    && GitHubSuggestionSource::matchesPinnedSource($suggestion->github_url, $data['source_url'], $data['source_commit']), 422);
            }
            $existing = DB::table('skill_discovered_sources')->where('identity_hash', $identity)->lockForUpdate()->first()
                ?? DB::table('skill_discovered_sources')->where('content_hash', $hash)->lockForUpdate()->first();
            if ($existing) {
                if ($suggestion && ! $existing->skill_id && $existing->identity_hash === $identity && $existing->content_hash === $hash
                    && ! Skill::where('source_identity_hash', $identity)->exists() && ! Skill::where('source_content_hash', $hash)->exists()) {
                    $skill = $this->createDraft($data, $reference, $identity);
                    DB::table('skill_discovered_sources')->where('id', $existing->id)->update(['skill_id' => $skill->id, 'updated_at' => now()]);

                    return response()->json(['data' => ['status' => 'created', 'skill_id' => $skill->id]], 201);
                }
                if ($existing->content_hash !== $hash && $existing->identity_hash === $identity && $existing->skill_id) {
                    $this->queueUpdate($existing->skill_id, $data, $hash);
                }

                return response()->json(['data' => ['status' => $existing->content_hash === $hash ? 'existing' : 'changed', 'skill_id' => $existing->skill_id]]);
            }
            $knownSkill = Skill::query()->where('source_identity_hash', $identity)->first();
            if ($knownSkill && $knownSkill->source_content_hash !== $hash) {
                $this->queueUpdate($knownSkill->id, $data, $hash);

                return response()->json(['data' => ['status' => 'changed', 'skill_id' => $knownSkill->id]]);
            }
            $known = $knownSkill?->id ?? Skill::where('source_content_hash', $hash)->value('id');
            // Reserve both unique keys before creating a draft; concurrent requests cannot create duplicates.
            $inserted = DB::table('skill_discovered_sources')->insertOrIgnore([
                'identity_hash' => $identity, 'content_hash' => $hash, ...$reference,
                'source_url' => $data['source_url'], 'source_commit' => $data['source_commit'],
                'skill_id' => $known, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if (! $inserted) {
                return response()->json(['data' => ['status' => 'existing']]);
            }
            if ($known !== null) {
                return response()->json(['data' => ['status' => 'existing', 'skill_id' => $known]]);
            }
            $skill = $this->createDraft($data, $reference, $identity);
            DB::table('skill_discovered_sources')->where('identity_hash', $identity)->update(['skill_id' => $skill->id]);

            return response()->json(['data' => ['status' => 'created', 'skill_id' => $skill->id]], 201);
        }, attempts: 3);
    }

    private function createDraft(array $data, array $reference, string $identity): Skill
    {
        $category = Category::where('slug', 'software-development')->firstOrFail();
        $folder = basename(dirname($reference['path']));
        $title = $folder === '.' ? basename($reference['repository']) : $folder;

        return Skill::create([
            'source_url' => $data['source_url'], 'source_commit' => $data['source_commit'], 'source_markdown' => $data['source_markdown'], 'category_id' => $category->id,
            'slug' => 'discovered-'.substr($identity, 0, 48),
            'title' => Str::limit(Str::headline($title), 255, ''),
            'summary' => 'Discovered source awaiting ControllerAI review.',
            'instructions' => '', 'is_published' => false,
        ]);
    }

    private function queueUpdate(int $skillId, array $source, string $hash): void
    {
        $skill = Skill::query()->lockForUpdate()->findOrFail($skillId);
        // Keep one stable candidate until an editor accepts or dismisses it.
        if ($skill->pending_source_update !== null || $skill->source_content_hash === $hash) {
            return;
        }
        $skill->forceFill(['pending_source_update' => [
            ...$source, 'content_hash' => $hash, 'discovered_at' => now()->toISOString(),
        ]])->save();
    }
}
