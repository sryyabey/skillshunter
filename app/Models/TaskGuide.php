<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class TaskGuide extends Model
{
    use HasFactory;

    protected $fillable = ['slug', 'title', 'summary', 'audience', 'sample_input', 'baseline_prompt', 'baseline_trial', 'checklist', 'recommendations', 'is_published'];

    protected function casts(): array
    {
        return ['checklist' => 'array', 'recommendations' => 'array', 'baseline_trial' => 'array', 'is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (TaskGuide $guide): void {
            if ($guide->exists && $guide->isDirty(['sample_input', 'baseline_prompt']) && ! $guide->isDirty('baseline_trial')) {
                $guide->baseline_trial = null;
            }
            $trial = array_filter($guide->baseline_trial ?? [], fn (mixed $value): bool => filled($value));
            if ($trial !== []) {
                foreach (['model', 'output', 'method', 'tested_at'] as $field) {
                    if (blank($trial[$field] ?? null)) {
                        throw ValidationException::withMessages(['baseline_trial.'.$field => 'Complete every baseline trial field or leave all of them empty.']);
                    }
                }
            }
            if ($guide->is_published && $guide->publicationBlockers() !== []) {
                throw ValidationException::withMessages(['is_published' => implode(' ', $guide->publicationBlockers())]);
            }
        });
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function publicationBlockers(): array
    {
        $blockers = [];
        foreach (['title', 'summary', 'audience', 'sample_input', 'baseline_prompt', 'checklist'] as $field) {
            if (blank($this->{$field})) {
                $blockers[] = ucfirst($field).' is required.';
            }
        }
        $options = $this->recommendations ?? [];
        if (count($options) < 1 || count($options) > 3) {
            $blockers[] = 'Choose between one and three catalog recommendations.';
        }
        $identities = [];
        foreach ($options as $option) {
            $identity = ($option['kind'] ?? '').':'.($option['slug'] ?? '');
            if (in_array($identity, $identities, true) || ! self::resolveRecommendation($option)) {
                $blockers[] = 'Recommendations must be distinct, published catalog entries.';
            }
            $identities[] = $identity;
            if (blank($option['reason'] ?? null) || blank($option['best_for'] ?? null)
                || blank($option['limitations'] ?? null) || blank($option['steps'] ?? null)
                || blank($option['tool'] ?? null)) {
                $blockers[] = 'Each recommendation needs a reason, use case, limitations, tool and usage steps.';
            }
        }

        return array_unique($blockers);
    }

    public static function resolveRecommendation(array $option): Skill|Prompt|null
    {
        $model = match ($option['kind'] ?? null) {
            'skill' => Skill::class,
            'prompt' => Prompt::class,
            default => null,
        };

        return $model ? $model::published()->where('slug', $option['slug'] ?? '')->first() : null;
    }

    public function choices(): Collection
    {
        return collect($this->recommendations ?? [])->map(function (array $option): ?array {
            $record = self::resolveRecommendation($option);
            if (! $record) {
                return null;
            }
            $trials = TodayReview::forRecord($record)->get();
            $trial = $trials->first(fn (TodayReview $trial): bool => $trial->matchesSource($record)
                && trim(str_replace("\r\n", "\n", $trial->test_input)) === trim(str_replace("\r\n", "\n", $this->sample_input)));

            return array_merge($option, ['record' => $record, 'trial' => $trial]);
        })->filter()->values();
    }
}
