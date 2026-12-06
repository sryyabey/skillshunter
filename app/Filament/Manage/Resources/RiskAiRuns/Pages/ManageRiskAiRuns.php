<?php

namespace App\Filament\Manage\Resources\RiskAiRuns\Pages;

use App\Filament\Manage\Resources\RiskAiRuns\RiskAiRunResource;
use App\Filament\Manage\Widgets\RiskAiOverview;
use Filament\Resources\Pages\ManageRecords;

class ManageRiskAiRuns extends ManageRecords
{
    protected static string $resource = RiskAiRunResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [RiskAiOverview::class];
    }
}
