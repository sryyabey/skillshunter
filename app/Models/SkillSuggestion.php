<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkillSuggestion extends Model
{
    use HasFactory;

    protected $fillable = ['author', 'title', 'body', 'github_url', 'notification_email'];

    protected $hidden = ['review_lease', 'notification_email'];

    protected function casts(): array
    {
        return ['review_lease_until' => 'datetime', 'publication_notified_at' => 'datetime'];
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function reviewOutcome(): string
    {
        if ($this->review_status !== 'linked') {
            return $this->review_status;
        }
        $skill = $this->skill;
        if (! $skill) {
            return 'missing';
        }
        if ($skill->is_published) {
            return 'published';
        }
        if ($skill->ai_review_rejected_at) {
            return 'rejected';
        }
        if (! $skill->ai_reviewed_at) {
            return 'controller_review';
        }
        $risk = RiskAiResult::where('skill_id', $skill->id)->where('source_commit', $skill->source_commit)
            ->where('assessed_at', '>=', $skill->ai_reviewed_at)->orderByDesc('assessed_at')->orderByDesc('id')->first();
        if (! $risk || in_array($risk->status, ['pending', 'retry'], true)) {
            return 'risk_review';
        }

        return $risk->status === 'no_findings_after_rescan' && $risk->coverage_complete ? 'ready' : 'needs_review';
    }
}
