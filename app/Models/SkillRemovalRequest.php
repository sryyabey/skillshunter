<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkillRemovalRequest extends Model
{
    protected $fillable = ['skill_id', 'skill_slug', 'skill_title', 'name', 'email', 'reason'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}
