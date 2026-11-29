<?php

namespace App\Support;

use App\Models\CommunityOpportunity;
use App\Models\CommunitySource;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommunityWorkflow
{
    public static function canonicalUrl(string $url): string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || (isset($parts['port']) && $parts['port'] !== 443)) {
            throw ValidationException::withMessages(['url' => 'Use an HTTPS URL without credentials or a custom port.']);
        }

        $query = array_filter(explode('&', $parts['query'] ?? ''), function (string $pair): bool {
            $key = strtolower(urldecode(explode('=', $pair, 2)[0]));

            return $pair !== '' && ! str_starts_with($key, 'utm_') && ! in_array($key, ['fbclid', 'gclid'], true);
        });
        sort($query);

        return 'https://'.strtolower($parts['host']).($parts['path'] ?? '/')
            .($query ? '?'.implode('&', $query) : '');
    }

    public static function contextHash(CommunityOpportunity $opportunity, CommunitySource $source): string
    {
        return hash('sha256', json_encode([
            $opportunity->only(['url', 'title', 'body', 'posted_at']),
            $source->only(['url', 'language', 'is_active', 'access_approved', 'rules_url', 'rules_summary', 'promotion_policy', 'rules_checked_at']),
        ], JSON_THROW_ON_ERROR));
    }

    public static function review(int $id, string $action, int $userId, array $data = []): void
    {
        DB::transaction(function () use ($id, $action, $userId, $data): void {
            $record = CommunityOpportunity::lockForUpdate()->findOrFail($id);
            $source = CommunitySource::lockForUpdate()->findOrFail($record->community_source_id);
            $attributes = ['reviewed_by' => $userId, 'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null];

            if ($action === 'ready') {
                if ($record->status !== 'needs_review' || ! $source->allowsSharing()
                    || $record->posted_at->lt(now()->subDays(30))
                    || ($record->matched_skill_id && ! $record->matchedSkill?->is_published)
                    || blank($data['draft_text'] ?? $record->draft_text)) {
                    throw ValidationException::withMessages(['draft_text' => 'A draft and current sharing rules are required before approval.']);
                }
                if ($source->promotion_policy === 'restricted' && blank($data['review_note'] ?? null)) {
                    throw ValidationException::withMessages(['review_note' => 'Confirm how this reply satisfies the community restrictions.']);
                }
                $attributes += ['status' => 'ready', 'draft_text' => $data['draft_text'] ?? $record->draft_text,
                    'review_context_hash' => self::contextHash($record, $source)];
            } elseif ($action === 'shared') {
                if ($record->status !== 'ready' || ! $source->allowsSharing()
                    || $record->posted_at->lt(now()->subDays(30))
                    || ($record->matched_skill_id && ! $record->matchedSkill?->is_published)
                    || ! hash_equals((string) $record->review_context_hash, self::contextHash($record, $source))) {
                    throw ValidationException::withMessages(['shared_url' => 'Approve the draft and check current rules first.']);
                }
                $url = self::canonicalUrl($data['shared_url'] ?? '');
                if (parse_url($url, PHP_URL_HOST) !== parse_url(self::canonicalUrl($source->url), PHP_URL_HOST)) {
                    throw ValidationException::withMessages(['shared_url' => 'The shared reply must belong to this community host.']);
                }
                $attributes += ['status' => 'shared', 'shared_url' => $data['shared_url'], 'shared_at' => now()];
            } elseif ($action === 'needs_review') {
                if ($record->status !== 'ready') {
                    throw ValidationException::withMessages(['status' => 'Only approved drafts can return to review.']);
                }
                $attributes += ['status' => 'needs_review', 'review_context_hash' => null];
            } elseif ($action === 'rejected') {
                if ($record->status === 'shared') {
                    throw ValidationException::withMessages(['status' => 'A shared opportunity cannot be rejected.']);
                }
                $attributes += ['status' => 'rejected', 'lease_hash' => null, 'lease_until' => null, 'context_hash' => null];
            } elseif ($action === 'queued') {
                if (! in_array($record->status, ['failed', 'needs_review', 'ready'], true) || ! $source->allowsDrafting()) {
                    throw ValidationException::withMessages(['status' => 'Only unshared drafts or failed jobs can be regenerated.']);
                }
                $attributes += [
                    'status' => 'queued', 'attempts' => 0, 'available_at' => null, 'lease_hash' => null,
                    'lease_until' => null, 'context_hash' => null, 'error' => null,
                    'analysis' => null, 'draft_text' => null, 'model' => null, 'matched_skill_id' => null,
                ];
            } else {
                throw ValidationException::withMessages(['status' => 'Unknown review action.']);
            }

            $record->forceFill($attributes)->save();
        }, attempts: 3);
    }
}
