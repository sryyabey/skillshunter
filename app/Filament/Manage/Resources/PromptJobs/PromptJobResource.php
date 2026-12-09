<?php

namespace App\Filament\Manage\Resources\PromptJobs;

use App\Filament\Manage\Resources\PromptJobs\Pages\ManagePromptJobs;
use App\Models\PromptJob;
use App\Services\PromptWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PromptJobResource extends Resource
{
    protected static ?string $model = PromptJob::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Prompts';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('run_id'), TextEntry::make('stage'), TextEntry::make('status'), TextEntry::make('attempts'),
            TextEntry::make('source.name'), TextEntry::make('prompt.title'), TextEntry::make('prompt_revision'),
            TextEntry::make('lease_until')->dateTime(), TextEntry::make('error')->columnSpanFull(),
            TextEntry::make('result')->state(fn (PromptJob $record): string => json_encode($record->result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('run_id')->searchable()->copyable(), TextColumn::make('stage')->badge(),
            TextColumn::make('source.name'), TextColumn::make('prompt.title')->limit(40),
            TextColumn::make('status')->badge(), TextColumn::make('attempts'), TextColumn::make('created_at')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('stage')->options(['discovery' => 'Discovery', 'quality' => 'Quality', 'risk' => 'Risk']),
            SelectFilter::make('status')->options(['queued' => 'Queued', 'running' => 'Running', 'completed' => 'Completed', 'failed' => 'Failed', 'cancelled' => 'Cancelled']),
        ])->recordActions([
            ViewAction::make(),
            Action::make('retry')->label('Retry failed job')->requiresConfirmation()
                ->visible(fn (PromptJob $record): bool => $record->status === 'failed' && auth()->user()->can('update', $record))
                ->action(function (PromptJob $record): void {
                    app(PromptWorkflow::class)->retry($record);
                    Notification::make()->title('Job queued again')->success()->send();
                }),
        ])->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManagePromptJobs::route('/')];
    }
}
