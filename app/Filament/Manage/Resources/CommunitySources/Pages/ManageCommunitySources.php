<?php

namespace App\Filament\Manage\Resources\CommunitySources\Pages;

use App\Filament\Manage\Resources\CommunitySources\CommunitySourceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCommunitySources extends ManageRecords
{
    protected static string $resource = CommunitySourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
