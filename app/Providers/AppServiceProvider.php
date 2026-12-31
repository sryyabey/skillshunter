<?php

namespace App\Providers;

use App\Jobs\NotifySuggestionPublished;
use App\Jobs\SubmitIndexNowUrls;
use App\Models\Skill;
use App\Models\SkillSuggestion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['today.index', 'prompts.index'], function (\Illuminate\View\View $view): void {
            if (Cache::has('skill-worker-status:controller')) {
                $message = 'Checking a skill’s instructions and examples against its source.';
            } elseif (Cache::has('skill-worker-status:finder')) {
                $message = 'Discovering and cataloging skills from public repositories.';
            } else {
                $reviewed = Skill::query()->whereNotNull('ai_reviewed_at')->latest('ai_reviewed_at')->first(['ai_reviewed_at'])?->ai_reviewed_at;
                $message = $reviewed
                    ? 'Latest source review completed '.$reviewed->locale('en')->diffForHumans().'.'
                    : 'Browse original skill instructions and follow the links to their sources.';
            }
            $view->with(['catalogStatusMessage' => $message, 'publishedCount' => Skill::published()->count()]);
        });
        Skill::saved(function (Skill $skill): void {
            if ($skill->is_published && $skill->wasChanged('is_published')) {
                SkillSuggestion::where('skill_id', $skill->id)->where('review_status', 'linked')
                    ->whereNotNull('notification_email')->whereNull('publication_notified_at')
                    ->pluck('id')->each(fn ($id) => $this->notifySuggestionAfterCommit($id));
            }
        });
        SkillSuggestion::saved(function (SkillSuggestion $suggestion): void {
            if ($suggestion->wasChanged(['skill_id', 'review_status']) && $suggestion->review_status === 'linked'
                && $suggestion->notification_email && ! $suggestion->publication_notified_at && $suggestion->skill?->is_published) {
                $this->notifySuggestionAfterCommit($suggestion->id);
            }
        });
        Skill::saved(function (Skill $skill): void {
            if (! $skill->is_published && ! $skill->getOriginal('is_published')) {
                return;
            }
            if ($skill->getRawOriginal('id') !== null && ! $skill->wasChanged([
                'is_published', 'slug', 'category_id', 'title', 'summary', 'editor_note',
                'instructions', 'source_url', 'source_markdown', 'source_commit', 'license',
                'version', 'verified_at', 'use_cases', 'limitations', 'compatibility',
                'setup_tip', 'sample_input', 'sample_output', 'seo_title', 'seo_description', 'seo_keywords',
            ])) {
                return;
            }
            $slugs = [$skill->slug];
            if ($skill->wasChanged('slug') && $skill->getOriginal('is_published')) {
                $slugs[] = $skill->getOriginal('slug');
            }
            $this->submitIndexNowAfterCommit($slugs);
        });
        Skill::deleted(function (Skill $skill): void {
            if ($skill->is_published) {
                $this->submitIndexNowAfterCommit([$skill->slug]);
            }
        });
    }

    private function notifySuggestionAfterCommit(int $id): void
    {
        DB::afterCommit(function () use ($id): void {
            try {
                NotifySuggestionPublished::dispatch($id);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }

    /** @param list<string> $slugs */
    private function submitIndexNowAfterCommit(array $slugs): void
    {
        if (! config('indexnow.enabled')) {
            return;
        }
        DB::afterCommit(function () use ($slugs): void {
            try {
                $connection = config('indexnow.connection');
                if (! in_array(config('queue.connections.'.$connection.'.driver'), ['database', 'redis', 'sqs', 'beanstalkd'], true)) {
                    throw new \RuntimeException('IndexNow requires a persistent asynchronous queue connection.');
                }
                SubmitIndexNowUrls::dispatch(array_values(array_unique($slugs)))->onConnection($connection);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
