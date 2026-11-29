<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunitySource extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'platform', 'url', 'feed_url', 'language', 'topics', 'is_active',
        'access_approved', 'access_notes', 'rules_url', 'rules_summary', 'promotion_policy', 'rules_checked_at',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'access_approved' => 'boolean', 'rules_checked_at' => 'datetime'];
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(CommunityOpportunity::class);
    }

    public function allowsDrafting(): bool
    {
        return $this->is_active && $this->access_approved && $this->promotion_policy !== 'prohibited';
    }

    public function allowsSharing(): bool
    {
        return $this->allowsDrafting() && in_array($this->promotion_policy, ['allowed', 'restricted'], true)
            && filled($this->rules_url) && filled($this->rules_summary)
            && $this->rules_checked_at?->between(now()->subDays(30), now());
    }
}
