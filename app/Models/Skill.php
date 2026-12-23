<?php

namespace App\Models;

use App\Support\SkillSourceReference;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class Skill extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'title', 'slug', 'summary', 'editor_note', 'instructions', 'license',
        'version', 'verified_at', 'is_published', 'use_cases', 'limitations', 'compatibility',
        'setup_tip', 'sample_input', 'sample_output', 'source_url', 'source_markdown', 'source_commit',
        'seo_title', 'seo_description', 'seo_keywords',
    ];

    protected $hidden = ['ai_review_lease_hash'];

    #[Scope]
    protected function suggestedFirst(Builder $query): void
    {
        $query->orderByRaw("CASE WHEN EXISTS (SELECT 1 FROM skill_suggestions WHERE skill_suggestions.skill_id = skills.id AND skill_suggestions.review_status = 'linked') THEN 0 ELSE 1 END");
    }

    protected static function booted(): void
    {
        static::saving(function (Skill $skill): void {
            $skill->source_content_hash = filled($skill->source_markdown) ? SkillSourceReference::fingerprint($skill->source_markdown) : null;
            $reference = $skill->source_commit ? SkillSourceReference::parse($skill->source_url ?? '', $skill->source_commit) : null;
            $skill->source_identity_hash = $reference ? SkillSourceReference::identity($reference) : null;
            if ($skill->is_published && preg_match('/^ {0,3}#{1,6} Insert instructions below[.!]?[ \t]*$/mi', $skill->source_markdown ?? '')) {
                throw ValidationException::withMessages([
                    'is_published' => 'Replace the placeholder instructions before publishing.',
                ]);
            }

            $sourceChanged = $skill->exists && $skill->isDirty(['source_url', 'source_commit', 'source_markdown']);
            if ($sourceChanged) {
                $skill->pending_source_update = null;
                $skill->ai_review_rejected_at = null;
                $skill->ai_review_rejection_reason = null;
                $skill->ai_reviewed_at = null;
                $skill->ai_review_details = null;
                $skill->ai_review_lease_hash = null;
                $skill->ai_review_lease_until = null;
            }

            if ($skill->is_published && $skill->ai_review_rejected_at) {
                throw ValidationException::withMessages([
                    'is_published' => 'Resolve the rejected source before publishing this skill.',
                ]);
            }

            if ($skill->exists && $skill->is_published && ! $skill->getOriginal('is_published')
                && SkillSuggestion::where('skill_id', $skill->getKey())->where('review_status', 'linked')->exists()) {
                $risk = $skill->ai_reviewed_at ? RiskAiResult::where('skill_id', $skill->getKey())
                    ->where('source_commit', $skill->source_commit)
                    ->where('assessed_at', '>=', $skill->ai_reviewed_at)
                    ->orderByDesc('assessed_at')->orderByDesc('id')->first() : null;
                if (! $skill->ai_reviewed_at || ! $risk || $risk->status !== 'no_findings_after_rescan' || ! $risk->coverage_complete) {
                    throw ValidationException::withMessages([
                        'is_published' => 'Complete the ControllerAI and RiskAI reviews for this source before publishing the suggested skill.',
                    ]);
                }
            }

            if (! $skill->source_commit && ! $skill->getOriginal('source_commit')) {
                return;
            }
            if ($sourceChanged) {
                $skill->verified_at = null;
                $skill->approved_by = null;
                $skill->is_published = false;
            } elseif ($skill->isDirty('verified_at')) {
                $skill->approved_by = $skill->verified_at ? Auth::id() : null;
                if (! $skill->verified_at) {
                    $skill->is_published = false;
                }
            }

            if ($skill->source_commit && SkillSourceReference::parse($skill->source_url ?? '', $skill->source_commit) === null) {
                throw ValidationException::withMessages(['source_url' => 'Link to SKILL.md at the recorded source commit.']);
            }

            if ($skill->is_published && (! $skill->verified_at || ! $skill->approved_by
                || ! $skill->source_commit || blank($skill->source_markdown) || blank($skill->source_url))) {
                throw ValidationException::withMessages([
                    'is_published' => 'Approve the pinned SKILL.md as an editor before publishing.',
                ]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'verified_at' => 'date',
            'ai_reviewed_at' => 'datetime',
            'ai_review_rejected_at' => 'datetime',
            'ai_review_details' => 'array',
            'pending_source_update' => 'array',
            'ai_review_lease_until' => 'datetime',
            'is_published' => 'boolean',
            'use_cases' => 'array',
            'limitations' => 'array',
            'compatibility' => 'array',
            'seo_keywords' => 'array',
        ];
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    #[Scope]
    protected function catalogSearch(Builder $query, string $search, bool $allowPartial = false): void
    {
        preg_match_all('/[\p{L}\p{N}]+(?:[+#]+)?/u', mb_strtolower($search), $matches);
        $tokens = array_unique($matches[0]);
        $meaningful = array_diff($tokens, ['a', 'an', 'and', 'for', 'of', 'the', 'to', 've', 'için', 'ile']);
        $terms = array_slice($meaningful ?: $tokens, 0, 10);
        if ($terms === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $searchable = ['title', 'seo_keywords', 'seo_title', 'slug', 'summary', 'editor_note', 'use_cases'];
        $rank = [];
        $bindings = [];
        $termMatches = [];
        $termBindings = [];
        $phrase = '%'.implode('%', array_map(self::escapeSearchTerm(...), $terms)).'%';
        $rank[] = "CASE WHEN LOWER(title) LIKE ? ESCAPE '!' THEN 30 ELSE 0 END";
        $bindings[] = $phrase;

        foreach ($terms as $term) {
            $pattern = '%'.self::escapeSearchTerm($term).'%';
            $variants = array_map(fn (string $variant): string => '%'.self::escapeSearchTerm($variant).'%', self::searchVariants($term));

            $matchesTerm = [];
            $matchBindings = [];
            foreach ($variants as $variant) {
                foreach ($searchable as $field) {
                    $matchesTerm[] = "LOWER(skills.{$field}) LIKE ? ESCAPE '!'";
                    $matchBindings[] = $variant;
                }
                $matchesTerm[] = "EXISTS (SELECT 1 FROM categories WHERE categories.id = skills.category_id AND LOWER(categories.name) LIKE ? ESCAPE '!')";
                $matchBindings[] = $variant;
            }
            $termMatches[] = '('.implode(' OR ', $matchesTerm).')';
            array_push($termBindings, ...$matchBindings);

            foreach (['title' => 18, 'seo_keywords' => 12, 'seo_title' => 8, 'slug' => 5, 'summary' => 3, 'use_cases' => 2] as $field => $weight) {
                $rank[] = "CASE WHEN LOWER({$field}) LIKE ? ESCAPE '!' THEN {$weight} ELSE 0 END";
                $bindings[] = $pattern;
            }
        }

        $query->whereRaw('('.implode($allowPartial ? ' OR ' : ' AND ', $termMatches).')', $termBindings);

        if ($allowPartial) {
            $coverage = array_map(fn (string $match): string => "CASE WHEN {$match} THEN 1 ELSE 0 END", $termMatches);
            $query->orderByRaw('('.implode(' + ', $coverage).') DESC', $termBindings);
        }

        $query->orderByRaw('('.implode(' + ', $rank).') DESC', $bindings);
    }

    private static function escapeSearchTerm(string $term): string
    {
        return strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']);
    }

    private static function searchVariants(string $term): array
    {
        foreach ([
            ['excel', 'xlsx', 'spreadsheet', 'spreadsheets'],
            ['word', 'docx'],
            ['powerpoint', 'pptx', 'presentation', 'presentations', 'slides', 'sunum', 'slayt'],
            ['automation', 'otomasyon'],
            ['report', 'rapor'],
        ] as $group) {
            if (in_array($term, $group, true)) {
                return $group;
            }
        }

        return [$term];
    }

    public function publicInstructions(): ?string
    {
        return filled($this->source_url) ? $this->source_markdown : $this->instructions;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->approved();
    }

    public function latestReview(): HasOne
    {
        return $this->hasOne(Review::class)->ofMany(['created_at' => 'max', 'id' => 'max'],
            fn (Builder $query) => $query->approved()
        );
    }

    public function votes(): HasMany
    {
        return $this->hasMany(CatalogVote::class, 'skill_id');
    }
}
