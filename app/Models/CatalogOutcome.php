<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatalogOutcome extends Model
{
    public const TOOLS = ['ChatGPT', 'Claude', 'Claude Code', 'Codex', 'Gemini', 'Other'];

    public const OUTCOMES = ['worked' => 'Worked', 'partly' => 'Partly worked', 'failed' => 'Did not work'];

    protected $fillable = ['kind', 'record_id', 'source_fingerprint', 'visitor', 'tool', 'outcome'];

    public static function summaryFor(Skill|Prompt $record): array
    {
        $counts = self::query()->where('kind', $record instanceof Skill ? 'skill' : 'prompt')
            ->where('record_id', $record->id)->where('source_fingerprint', TodayReview::fingerprint($record))
            ->selectRaw('outcome, COUNT(*) AS total')->groupBy('outcome')->pluck('total', 'outcome');

        return collect(self::OUTCOMES)->map(fn (string $label, string $key): array => [
            'label' => $label, 'total' => (int) ($counts[$key] ?? 0),
        ])->all();
    }
}
