<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityOpportunity extends Model
{
    use HasFactory;

    protected $fillable = ['community_source_id', 'url', 'url_hash', 'title', 'body', 'posted_at', 'fetched_at'];

    protected $hidden = ['lease_hash', 'context_hash', 'lease_until', 'review_context_hash'];

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime', 'fetched_at' => 'datetime', 'available_at' => 'datetime',
            'lease_until' => 'datetime', 'analysis' => 'array', 'reviewed_at' => 'datetime', 'shared_at' => 'datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(CommunitySource::class, 'community_source_id');
    }

    public function matchedSkill(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'matched_skill_id');
    }
}
