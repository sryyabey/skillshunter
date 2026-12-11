<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromptSource extends Model
{
    protected $fillable = ['name', 'url', 'license', 'license_notes', 'is_enabled', 'reuse_approved'];

    protected static function booted(): void
    {
        static::updated(function (PromptSource $source): void {
            if ($source->wasChanged(['url', 'license', 'reuse_approved', 'is_enabled'])) {
                $source->prompts()->update(['is_published' => false, 'approved_by' => null, 'approved_at' => null]);
            }
        });
    }

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'reuse_approved' => 'boolean'];
    }

    public function prompts(): HasMany
    {
        return $this->hasMany(Prompt::class);
    }

    #[Scope]
    protected function supported(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            foreach (config('prompts.source_adapters') as $url => $license) {
                $query->orWhere(fn (Builder $source) => $source->where('url', $url)->where('license', $license));
            }
        });
    }

    public function allowsUrl(string $url): bool
    {
        $base = rtrim($this->url, '/');

        return $this->is_enabled && $this->reuse_approved
            && str_starts_with($base, 'https://')
            && ($url === $base || str_starts_with($url, $base.'/'));
    }
}
