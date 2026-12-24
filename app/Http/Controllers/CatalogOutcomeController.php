<?php

namespace App\Http\Controllers;

use App\Models\CatalogOutcome;
use App\Models\Prompt;
use App\Models\Skill;
use App\Models\TodayReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatalogOutcomeController extends Controller
{
    public function store(Request $request, string $kind, string $slug): RedirectResponse
    {
        $record = match ($kind) {
            'skill' => Skill::published()->where('slug', $slug)->firstOrFail(),
            'prompt' => Prompt::published()->where('slug', $slug)->firstOrFail(),
            default => abort(404),
        };
        $data = $request->validate([
            'tool' => ['required', Rule::in(CatalogOutcome::TOOLS)],
            'outcome' => ['required', Rule::in(array_keys(CatalogOutcome::OUTCOMES))],
        ]);
        CatalogOutcome::upsert([[
            'kind' => $kind, 'record_id' => $record->id,
            'visitor' => hash('sha256', $request->session()->token()), 'tool' => $data['tool'],
            'source_fingerprint' => TodayReview::fingerprint($record), 'outcome' => $data['outcome'],
            'created_at' => now(), 'updated_at' => now(),
        ]], ['kind', 'record_id', 'visitor', 'tool'], ['source_fingerprint', 'outcome', 'updated_at']);

        return redirect()->to(($kind === 'skill' ? route('detail', $slug) : route('prompts.show', $slug)).'#usage-feedback')
            ->with('outcomeStatus', 'Thanks. Your result has been recorded.')
            ->with('catalogOutcome', ['kind' => $kind, 'record_id' => $record->id] + $data);
    }
}
