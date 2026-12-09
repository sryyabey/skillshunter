<?php

namespace App\Filament\Manage\Resources\PromptJobs\Pages;

use App\Filament\Manage\Resources\PromptJobs\PromptJobResource;
use Filament\Resources\Pages\ManageRecords;

class ManagePromptJobs extends ManageRecords
{
    protected static string $resource = PromptJobResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
