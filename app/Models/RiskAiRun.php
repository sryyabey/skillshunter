<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskAiRun extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['states' => 'array', 'started_at' => 'datetime', 'worker_updated_at' => 'datetime',
            'observed_at' => 'datetime', 'synced_at' => 'datetime'];
    }

    public function results(): HasMany
    {
        return $this->hasMany(RiskAiResult::class);
    }
}
