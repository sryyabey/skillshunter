<?php

namespace App\Filament\Manage\Resources\RiskAiResults\Pages;

use App\Filament\Manage\Resources\RiskAiResults\RiskAiResultResource;
use Filament\Resources\Pages\ManageRecords;

class ManageRiskAiResults extends ManageRecords
{
    protected static string $resource = RiskAiResultResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
