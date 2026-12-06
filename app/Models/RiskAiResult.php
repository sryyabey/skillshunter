<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskAiResult extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['coverage_complete' => 'boolean', 'coverage_issues' => 'array', 'findings' => 'array',
            'model_review' => 'array', 'assessed_at' => 'datetime'];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(RiskAiRun::class, 'risk_ai_run_id');
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}
