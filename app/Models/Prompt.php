<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class Prompt extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'games' => 'Games & small apps', 'spreadsheets' => 'Excel & data',
        'images' => 'Image generation & editing', 'writing' => 'Writing', 'productivity' => 'Productivity',
    ];

    public const CONTENT_FIELDS = ['prompt_source_id', 'external_id', 'source_url', 'title', 'category', 'language', 'summary', 'template', 'variables', 'compatible_tools', 'sample_input', 'sample_output'];

    protected $attributes = ['revision' => 1, 'quality_status' => 'pending', 'risk_status' => 'pending', 'is_published' => false];

    protected $fillable = ['prompt_source_id', 'external_id', 'source_url', 'title', 'slug', 'category', 'language', 'summary', 'template', 'variables', 'compatible_tools', 'sample_input', 'sample_output', 'is_published'];

    protected static function booted(): void
    {
        static::saving(function (Prompt $prompt): void {
            $prompt->variables = array_map(fn (array $variable): array => [
                'name' => $variable['name'], 'label' => $variable['label'],
                'default' => $variable['default'] ?? null, 'required' => (bool) ($variable['required'] ?? false),
            ], $prompt->variables ?? []);
            $prompt->compatible_tools = $prompt->compatible_tools ?? [];
            $names = array_column($prompt->variables ?? [], 'name');
            preg_match_all('/\{\{([a-z][a-z0-9_]{0,49})\}\}/', $prompt->template, $matches);
            $placeholders = array_unique($matches[1]);
            if (count($names) !== count(array_unique($names)) || array_diff($names, $placeholders) || array_diff($placeholders, $names)) {
                throw ValidationException::withMessages(['variables' => 'Variables must uniquely match the {{name}} placeholders.']);
            }
            $prompt->content_hash = self::fingerprint($prompt->template);
            $prompt->source_identity = hash('sha256', $prompt->prompt_source_id.':'.$prompt->external_id);
            if ($prompt->exists && $prompt->isDirty(self::CONTENT_FIELDS)) {
                $prompt->revision++;
                $prompt->forceFill([
                    'quality_status' => 'pending', 'quality_report' => null, 'quality_reviewed_at' => null,
                    'risk_status' => 'pending', 'risk_report' => null, 'risk_reviewed_at' => null,
                    'approved_by' => null, 'approved_at' => null, 'is_published' => false,
                ]);
            }
            if ($prompt->is_published) {
                $blockers = $prompt->publicationBlockers();
                if ($blockers !== []) {
                    throw ValidationException::withMessages(['is_published' => implode(' ', $blockers)]);
                }
                if (! $prompt->getOriginal('is_published')) {
                    if (! Auth::user()?->can('update', $prompt)) {
                        throw ValidationException::withMessages(['is_published' => 'An authorized editor must publish this prompt.']);
                    }
                    $prompt->approved_by = Auth::id();
                    $prompt->approved_at = now();
                }
            }
        });
    }

    /** @return list<string> */
    public function publicationBlockers(): array
    {
        $blockers = [];
        $source = PromptSource::find($this->prompt_source_id);
        if (! $source) {
            $blockers[] = 'Source is missing.';
        } else {
            if (! $source->is_enabled) {
                $blockers[] = 'Source is disabled.';
            }
            if (! $source->reuse_approved) {
                $blockers[] = 'Source content reuse is not approved.';
            }
            if ($source->is_enabled && $source->reuse_approved && ! $source->allowsUrl($this->source_url)) {
                $blockers[] = 'Prompt URL is outside the approved source URL.';
            }
        }
        if ($this->quality_status !== 'passed') {
            $blockers[] = "Quality review: {$this->quality_status}; passed required.";
        }
        if (! in_array($this->risk_status, ['low', 'medium'], true)) {
            $blockers[] = "Risk review: {$this->risk_status}; low or medium required.";
        }

        return $blockers;
    }

    public static function fingerprint(string $template): string
    {
        return hash('sha256', preg_replace('/\s+/u', ' ', trim(str_replace("\r\n", "\n", $template))));
    }

    protected function casts(): array
    {
        return [
            'variables' => 'array', 'compatible_tools' => 'array', 'quality_report' => 'array', 'risk_report' => 'array',
            'is_published' => 'boolean', 'quality_reviewed_at' => 'datetime', 'risk_reviewed_at' => 'datetime', 'approved_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->where('quality_status', 'passed')->whereIn('risk_status', ['low', 'medium'])
            ->whereNotNull('approved_by')->whereNotNull('approved_at')
            ->whereHas('source', fn (Builder $source) => $source->where('is_enabled', true)->where('reuse_approved', true));
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(PromptSource::class, 'prompt_source_id');
    }
}
