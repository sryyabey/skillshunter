<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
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
            foreach ($guide->recommendations ?? [] as $index => $option) {
                if (array_filter($option['trial'] ?? [], fn (mixed $value): bool => filled($value)) === []) {
                    continue;
                }
                $path = 'recommendations.'.$index.'.trial.';
                Validator::make(['recommendations' => $guide->recommendations], [
                    $path.'model' => ['required', 'string', 'max:255'],
                    $path.'summary' => ['required', 'string', 'max:2000'],
                    $path.'output' => ['required', 'string', 'max:30000'],
                    $path.'method' => ['required', 'string', 'max:5000'],
                    $path.'tested_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Europe/Istanbul')->toDateString()],
                    $path.'source_sha256' => ['required', 'regex:/^[a-f0-9]{64}$/'],
                    $path.'input_sha256' => ['required', 'regex:/^[a-f0-9]{64}$/'],
                    $path.'outcome' => ['required', 'in:completed,needs_input'],
                ])->validate();
            }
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

    public static function instructionHash(Skill|Prompt $record): string
    {
        return hash('sha256', str_replace("\r\n", "\n", (string) ($record instanceof Skill ? $record->publicInstructions() : $record->template)));
    }

    public static function inputHash(string $input): string
    {
        return hash('sha256', trim(str_replace("\r\n", "\n", $input)));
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

            $recorded = filled($option['trial']['output'] ?? null) ? $option['trial'] : null;

            return array_merge($option, [
                'record' => $record, 'trial' => $trial, 'recorded_trial' => $recorded,
                'recorded_trial_current' => $recorded
                    && hash_equals($recorded['source_sha256'], self::instructionHash($record))
                    && hash_equals($recorded['input_sha256'], self::inputHash($this->sample_input)),
            ]);
        })->filter()->values();
    }
}
