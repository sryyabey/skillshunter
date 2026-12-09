<?php

namespace App\Filament\Manage\Resources\PromptSources\Pages;

use App\Filament\Manage\Resources\PromptSources\PromptSourceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePromptSources extends ManageRecords
{
    protected static string $resource = PromptSourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
