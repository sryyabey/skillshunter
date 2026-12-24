<?php

namespace App\Filament\Manage\Resources\TaskGuides\Pages;

use App\Filament\Manage\Resources\TaskGuides\TaskGuideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTaskGuides extends ManageRecords
{
    protected static string $resource = TaskGuideResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
