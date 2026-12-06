<?php

namespace App\Filament\Manage\Widgets;

use App\Filament\Manage\Resources\Skills\SkillResource;
use App\Models\RiskAiRun;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RiskAiOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Latest RiskAI run';

    protected ?string $pollingInterval = '15s';

    public static function canView(): bool
    {
        return SkillResource::canViewAny();
    }

    protected function getStats(): array
    {
        $run = RiskAiRun::orderByDesc('started_at')->orderByDesc('id')->first();
        if (! $run) {
            return [Stat::make('RiskAI', 'Awaiting first sync')->description('Reports are advisory; catalog publication is unchanged.')];
        }

        return [
            Stat::make('Progress', "{$run->completed} / {$run->total}")->description("{$run->remaining} remaining · {$run->model}"),
            Stat::make('Worker', $run->status)->description($run->current_slug ?? 'No current skill'),
            Stat::make('Last sync', $run->synced_at->diffForHumans())
                ->description('Worker update: '.($run->worker_updated_at?->diffForHumans() ?? 'Unknown')),
        ];
    }
}
