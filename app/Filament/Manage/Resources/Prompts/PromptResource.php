<?php

namespace App\Filament\Manage\Resources\Prompts;

use App\Filament\Manage\Resources\Prompts\Pages\ManagePrompts;
use App\Models\Prompt;
use App\Services\PromptWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class PromptResource extends Resource
{
    protected static ?string $model = Prompt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Prompts';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('prompt_source_id')->relationship('source', 'name')->required()->searchable()->preload(),
            TextInput::make('external_id')->required()->maxLength(160),
            TextInput::make('source_url')->label('Source URL')->url()->rules(['url:https'])->required()->maxLength(2048),
            TextInput::make('title')->required()->maxLength(160),
            TextInput::make('slug')->required()->maxLength(200)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
            Select::make('category')->options(Prompt::CATEGORIES)->required(),
            TextInput::make('language')->required()->default('en')->regex('/^[a-z]{2,3}(?:-[A-Z]{2})?$/')->helperText('Language code, for example en or tr.'),
            TagsInput::make('compatible_tools')->label('Compatible tools')->nestedRecursiveRules(['string', 'max:100'])->rules(['array', 'max:10']),
            Textarea::make('summary')->required()->maxLength(2000)->columnSpanFull(),
            Textarea::make('template')->required()->minLength(20)->maxLength(50000)->rows(10)->columnSpanFull()->helperText('Use {{name}} for variables. Content edits reset reviews and publication.'),
            Repeater::make('variables')->schema([
                TextInput::make('name')->required()->regex('/^[a-z][a-z0-9_]{0,49}$/')->helperText('Must match a {{name}} placeholder in the template.'),
                TextInput::make('label')->required()->maxLength(100),
                Textarea::make('default')->maxLength(2000),
                Toggle::make('required')->default(true),
            ])->maxItems(30)->columnSpanFull(),
            Textarea::make('sample_input')->maxLength(10000)->columnSpanFull(),
            Textarea::make('sample_output')->maxLength(50000)->columnSpanFull()->helperText('An example alone does not mean the prompt was execution-tested.'),
            TextEntry::make('quality_status')->label('Quality status'),
            TextEntry::make('risk_status')->label('Risk status'),
            TextEntry::make('quality_report')->state(fn (?Prompt $record): string => json_encode($record?->quality_report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')->columnSpanFull(),
            TextEntry::make('risk_report')->state(fn (?Prompt $record): string => json_encode($record?->risk_report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '')->columnSpanFull(),
            Toggle::make('is_published')->label('Published')->helperText('Requires passed quality, low or medium risk, approved source and editor permission.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->searchable(), TextColumn::make('category')->badge(),
            TextColumn::make('language'), TextColumn::make('quality_status')->badge(), TextColumn::make('risk_status')->badge(),
            TextColumn::make('is_published')->label('Published')->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'No'),
            TextColumn::make('publication_check')->label('Publication check')
                ->state(fn (Prompt $record): string => implode(' ', $record->publicationBlockers()) ?: 'Ready to publish')
                ->wrap()->toggleable(),
            TextColumn::make('revision'), TextColumn::make('updated_at')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('category')->options(Prompt::CATEGORIES),
            SelectFilter::make('quality_status')->options(['pending' => 'Pending', 'passed' => 'Passed', 'rejected' => 'Rejected']),
            SelectFilter::make('risk_status')->options(['pending' => 'Pending', 'low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'blocked' => 'Blocked']),
            TernaryFilter::make('is_published'),
        ])->recordActions([
            EditAction::make(),
            Action::make('queueReview')->label('Queue review')->visible(fn (Prompt $record): bool => auth()->user()->can('update', $record))
                ->action(function (Prompt $record): void {
                    app(PromptWorkflow::class)->queueReview($record);
                    Notification::make()->title('Review queued or already scheduled')->success()->send();
                }),
        ])->toolbarActions([
            BulkActionGroup::make([
                BulkAction::make('publish')
                    ->label('Publish')
                    ->authorizeIndividualRecords('update')
                    ->requiresConfirmation()
                    ->modalDescription('Publish selected prompts that have passed quality review, have low or medium risk and an approved source. Ineligible prompts will be skipped.')
                    ->action(function (Collection $records, BulkAction $action): void {
                        foreach ($records as $prompt) {
                            try {
                                if (! $prompt->update(['is_published' => true])) {
                                    $action->reportBulkProcessingFailure();
                                }
                            } catch (ValidationException $exception) {
                                $reason = $exception->validator->errors()->first();
                                $action->reportBulkProcessingFailure($reason, fn (int $count): string => "{$count} skipped. {$reason}");
                            }
                        }
                    })
                    ->successNotificationTitle('Prompts published')
                    ->failureNotificationTitle(fn (int $successCount, int $failureCount): string => "{$successCount} published, {$failureCount} skipped")
                    ->missingBulkAuthorizationFailureNotificationMessage(fn (int $failureCount): string => "{$failureCount} skipped due to permissions.")
                    ->missingBulkProcessingFailureNotificationMessage(fn (int $failureCount): string => "{$failureCount} could not be saved.")
                    ->deselectRecordsAfterCompletion(),
            ]),
        ])->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManagePrompts::route('/')];
    }
}
