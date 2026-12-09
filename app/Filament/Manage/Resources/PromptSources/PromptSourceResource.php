<?php

namespace App\Filament\Manage\Resources\PromptSources;

use App\Filament\Manage\Resources\PromptSources\Pages\ManagePromptSources;
use App\Models\PromptSource;
use App\Services\PromptWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PromptSourceResource extends Resource
{
    protected static ?string $model = PromptSource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Prompts';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('url')->label('Source URL prefix')->url()->rules(['url:https'])->required()->maxLength(2048)
                ->helperText('Only this HTTPS URL and its child paths are accepted during discovery.'),
            TextInput::make('license')->required()->maxLength(100),
            Textarea::make('license_notes')->maxLength(10000)->columnSpanFull(),
            Toggle::make('reuse_approved')->label('Content reuse approved')->helperText('Enable after checking permission to republish prompt content.'),
            Toggle::make('is_enabled')->label('Enabled'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable(), TextColumn::make('license'),
            TextColumn::make('is_enabled')->label('Enabled')->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No'),
            TextColumn::make('reuse_approved')->formatStateUsing(fn (bool $state): string => $state ? 'Approved' : 'Not approved'),
        ])->recordActions([
            EditAction::make(),
            Action::make('discover')->label('Queue discovery')
                ->visible(fn (PromptSource $record): bool => $record->is_enabled && $record->reuse_approved && auth()->user()->can('update', $record))
                ->schema([
                    TextInput::make('topic')->maxLength(200),
                    TextInput::make('limit')->label('Maximum candidates')->integer()->minValue(1)->maxValue(100)->default(20)->required(),
                ])->action(function (PromptSource $record, array $data): void {
                    $job = app(PromptWorkflow::class)->queueDiscovery($record, $data['topic'] ?? null, (int) $data['limit']);
                    Notification::make()->title('Discovery queued')->body('Run: '.$job->run_id)->success()->send();
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePromptSources::route('/')];
    }
}
