<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Skill;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogReview
{
    public static function approveEdits(Skill $skill, int $editorId): void
    {
        DB::transaction(function () use ($skill, $editorId): void {
            $record = Skill::query()->lockForUpdate()->findOrFail($skill->id);
            $details = $record->ai_review_details;
            if (! ($details['pending'] ?? false)) {
                throw ValidationException::withMessages(['review' => 'No pending editorial suggestions.']);
            }
            $changes = [];
            foreach ($details['changes'] as $change) {
                $current = $change['field'] === 'category' ? $record->category->name : $record->{$change['field']};
                if ($current !== $change['before']) {
                    throw ValidationException::withMessages(['review' => 'The listing changed after review. Review it again before applying suggestions.']);
                }
                if ($change['field'] === 'category') {
                    $changes['category_id'] = Category::where('name', $change['after'])->firstOrFail()->id;
                } else {
                    $changes[$change['field']] = $change['after'];
                }
            }
            $published = $record->is_published;
            $record->fill($changes)->save();
            $record->forceFill([
                'ai_review_details' => [...$details, 'pending' => false, 'accepted_by' => $editorId, 'accepted_at' => now()->toISOString()],
                'ai_reviewed_at' => now(),
                'verified_at' => today(), 'approved_by' => $editorId, 'is_published' => $published,
            ])->save();
        });
    }

    public static function acceptSourceUpdate(Skill $skill, int $editorId): void
    {
        DB::transaction(function () use ($skill, $editorId): void {
            $record = Skill::query()->lockForUpdate()->findOrFail($skill->id);
            $candidate = $record->pending_source_update;
            if ($candidate === null) {
                throw ValidationException::withMessages(['source' => 'No pending source update.']);
            }
            $published = $record->is_published;
            $record->fill(collect($candidate)->only(['source_url', 'source_commit', 'source_markdown'])->all());
            $record->forceFill(['pending_source_update' => null])->save();
            $record->forceFill(['verified_at' => today(), 'approved_by' => $editorId, 'is_published' => $published])->save();
            DB::table('skill_discovered_sources')->where('skill_id', $record->id)
                ->where('identity_hash', $record->source_identity_hash)->update([
                    'content_hash' => $record->source_content_hash, 'source_url' => $record->source_url,
                    'source_commit' => $record->source_commit, 'updated_at' => now(),
                ]);
        });
    }
}
