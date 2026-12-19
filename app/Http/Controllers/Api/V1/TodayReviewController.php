<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Prompt;
use App\Models\Skill;
use App\Models\TodayReview;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TodayReviewController extends Controller
{
    public function candidates(Request $request): JsonResponse
    {
        $date = now('Europe/Istanbul')->toDateString();
        $skills = Skill::published()->whereNotIn('id', TodayReview::whereDate('review_date', $date)->whereNotNull('skill_id')->select('skill_id'))
            ->inRandomOrder()->limit(20)->get()->map(fn (Skill $skill) => [
                'id' => $skill->id, 'title' => $skill->title, 'slug' => $skill->slug,
                'instructions' => $skill->source_markdown ?: $skill->instructions, 'source_url' => $skill->source_url,
                'fingerprint' => TodayReview::fingerprint($skill),
            ]);
        $prompts = Prompt::published()->whereNotIn('id', TodayReview::whereDate('review_date', $date)->whereNotNull('prompt_id')->select('prompt_id'))
            ->inRandomOrder()->limit(20)->get()->map(fn (Prompt $prompt) => [
                'id' => $prompt->id, 'title' => $prompt->title, 'slug' => $prompt->slug,
                'template' => $prompt->template, 'variables' => $prompt->variables, 'compatible_tools' => $prompt->compatible_tools,
                'fingerprint' => TodayReview::fingerprint($prompt),
            ]);

        return response()->json(['date' => $date, 'skills' => $skills, 'prompts' => $prompts]);
    }

    public function index(): JsonResponse
    {
        return response()->json(['date' => now('Europe/Istanbul')->toDateString(), 'data' => TodayReview::whereDate('review_date', now('Europe/Istanbul')->toDateString())->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['skill', 'prompt'])], 'slot' => ['required', 'integer', 'between:1,2'],
            'record_id' => ['required', 'integer', 'min:1'], 'fingerprint' => ['required', 'string', 'size:64'],
            'title' => ['required', 'string', 'max:255'], 'summary' => ['required', 'string', 'max:2000'],
            'article' => ['required', 'string', 'min:500', 'max:30000'], 'test_input' => ['required', 'string', 'max:30000'],
            'test_output' => ['required', 'string', 'max:50000'], 'test_method' => ['required', 'string', 'max:3000'],
            'model' => ['required', 'string', 'max:255'],
        ]);
        $date = now('Europe/Istanbul')->toDateString();
        try {
            $review = DB::transaction(function () use ($data, $date): TodayReview {
                $record = $data['kind'] === 'skill' ? Skill::published()->lockForUpdate()->findOrFail($data['record_id']) : Prompt::published()->lockForUpdate()->findOrFail($data['record_id']);
                abort_unless(hash_equals(TodayReview::fingerprint($record), $data['fingerprint']), 409, 'Source changed; repeat the test.');
                abort_if(TodayReview::whereDate('review_date', $date)->where('kind', $data['kind'])->where(function ($query) use ($data): void {
                    $query->where('slot', $data['slot'])->orWhere($data['kind'].'_id', $data['record_id']);
                })->exists(), 409, 'This slot or item already has a review today.');

                return TodayReview::create([
                    'review_date' => $date, 'kind' => $data['kind'], 'slot' => $data['slot'],
                    $data['kind'].'_id' => $record->id, 'source_fingerprint' => $data['fingerprint'],
                    'title' => $data['title'], 'summary' => $data['summary'], 'article' => $data['article'],
                    'test_input' => $data['test_input'], 'test_output' => $data['test_output'],
                    'test_method' => $data['test_method'], 'model' => $data['model'], 'is_published' => false,
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            abort(409, 'This slot or item already has a review today.');
        }

        return response()->json(['data' => $review], 201);
    }
}
