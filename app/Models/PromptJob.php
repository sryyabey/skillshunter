<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromptJob extends Model
{
    protected $fillable = ['run_id', 'stage', 'prompt_source_id', 'prompt_id', 'prompt_revision', 'topic', 'result_limit'];

    protected $hidden = ['lease_hash'];

    protected function casts(): array
    {
        return ['lease_until' => 'datetime', 'available_at' => 'datetime', 'result' => 'array'];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(PromptSource::class, 'prompt_source_id');
    }

    public function prompt(): BelongsTo
    {
        return $this->belongsTo(Prompt::class);
    }
}
