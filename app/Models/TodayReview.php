<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TodayReview extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['review_date' => 'date', 'published_at' => 'datetime', 'is_published' => 'boolean'];
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function prompt(): BelongsTo
    {
        return $this->belongsTo(Prompt::class);
    }

    public static function fingerprint(Skill|Prompt $record): string
    {
        return hash('sha256', json_encode($record instanceof Skill
            ? [$record->title, $record->source_markdown, $record->instructions, $record->source_commit]
            : [$record->title, $record->template, $record->variables, $record->revision], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function matchesSource(Skill|Prompt $record): bool
    {
        return hash_equals($this->source_fingerprint, self::fingerprint($record));
    }

    public static function forRecord(Skill|Prompt $record): Builder
    {
        return self::query()->visible()->where('kind', $record instanceof Skill ? 'skill' : 'prompt')
            ->where($record instanceof Skill ? 'skill_id' : 'prompt_id', $record->id)
            ->orderByDesc('review_date')->orderByDesc('id');
    }

    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_published', true)->whereDate('review_date', '<=', now('Europe/Istanbul')->toDateString())
            ->where(function (Builder $q): void {
                $q->whereHas('skill', fn (Builder $s) => $s->published())
                    ->orWhereHas('prompt', fn (Builder $p) => $p->published());
            });
    }
}
