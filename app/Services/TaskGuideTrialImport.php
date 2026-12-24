<?php

namespace App\Services;

use App\Models\TaskGuide;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class TaskGuideTrialImport
{
    public function import(array $data, bool $publish = false): TaskGuide
    {
        Validator::make($data, [
            'slug' => ['required', 'string'],
            'sample_input' => ['required', 'string'],
            'baseline_prompt' => ['required', 'string'],
            'summary' => ['required', 'string', 'max:2000'],
            'baseline_trial' => ['required', 'array'],
            'recommendations' => ['required', 'array', 'size:3'],
            'recommendations.*.kind' => ['required', 'in:skill,prompt'],
            'recommendations.*.slug' => ['required', 'string'],
            'recommendations.*.trial' => ['required', 'array'],
            'recommendations.*.trial.source_sha256' => ['required', 'regex:/^[a-f0-9]{64}$/'],
            'recommendations.*.trial.input_sha256' => ['required', 'regex:/^[a-f0-9]{64}$/'],
        ])->validate();
        if (collect($data['recommendations'])->where('kind', 'skill')->count() !== 2) {
            throw new RuntimeException('The pilot comparison requires one prompt and two skills.');
        }

        return DB::transaction(function () use ($data, $publish): TaskGuide {
            $guide = TaskGuide::where('slug', $data['slug'])->lockForUpdate()->first();
            if (! $guide) {
                throw new RuntimeException('Create the pilot draft first with TaskGuidePilotSeeder.');
            }
            if (! hash_equals(TaskGuide::inputHash($data['sample_input']), TaskGuide::inputHash($guide->sample_input))
                || ! hash_equals(TaskGuide::inputHash($data['baseline_prompt']), TaskGuide::inputHash($guide->baseline_prompt))) {
                throw new RuntimeException('The pilot input or baseline prompt has changed. Existing content was left untouched; repeat the comparison.');
            }
            if (filled($guide->recommendations) && $guide->recommendations != $data['recommendations']) {
                throw new RuntimeException('The guide already contains different recommendations or results. Existing editorial work was left untouched.');
            }
            if (filled($guide->baseline_trial['output'] ?? null)
                && TaskGuide::inputHash($guide->baseline_trial['output']) !== TaskGuide::inputHash($data['baseline_trial']['output'] ?? '')) {
                throw new RuntimeException('The guide already contains different baseline evidence. Existing evidence was left untouched.');
            }
            foreach ($data['recommendations'] as $option) {
                $record = TaskGuide::resolveRecommendation($option);
                if (! $record) {
                    throw new RuntimeException('Missing or unpublished catalog entry: '.$option['slug']);
                }
                if (! hash_equals($option['trial']['source_sha256'], TaskGuide::instructionHash($record))) {
                    throw new RuntimeException('The tested instructions differ from the catalog: '.$option['slug'].'. Repeat the trial before importing.');
                }
                if (! hash_equals($option['trial']['input_sha256'], TaskGuide::inputHash($guide->sample_input))) {
                    throw new RuntimeException('The recorded input does not match the shared example. No results were imported.');
                }
            }
            $guide->fill([
                'summary' => $data['summary'],
                'baseline_trial' => filled($guide->baseline_trial['output'] ?? null) ? $guide->baseline_trial : $data['baseline_trial'],
                'recommendations' => $data['recommendations'],
                'is_published' => $publish || $guide->is_published,
            ]);
            if ($blockers = $guide->publicationBlockers()) {
                throw new RuntimeException(implode(' ', $blockers));
            }
            $guide->save();

            return $guide;
        });
    }
}
