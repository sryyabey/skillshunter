<?php

namespace App\Jobs;

use App\Mail\SuggestionPublished;
use App\Models\SkillSuggestion;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class NotifySuggestionPublished implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $suggestionId) {}

    public function handle(): void
    {
        DB::transaction(function (): void {
            $suggestion = SkillSuggestion::whereKey($this->suggestionId)->lockForUpdate()->first();
            if (! $suggestion || $suggestion->review_status !== 'linked' || ! $suggestion->notification_email
                || $suggestion->publication_notified_at || ! $suggestion->skill?->is_published) {
                return;
            }

            Mail::to($suggestion->notification_email)->send(new SuggestionPublished($suggestion->skill->title, $suggestion->skill->slug));
            $suggestion->forceFill(['publication_notified_at' => now()])->save();
        });
    }
}
