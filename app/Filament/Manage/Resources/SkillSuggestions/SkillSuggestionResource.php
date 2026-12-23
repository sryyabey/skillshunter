<?php

namespace App\Filament\Manage\Resources\SkillSuggestions;

use App\Filament\Manage\Resources\Skills\SkillResource;
use App\Filament\Manage\Resources\SkillSuggestions\Pages\ManageSkillSuggestions;
use App\Models\SkillSuggestion;
use App\Support\GitHubSuggestionSource;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SkillSuggestionResource extends Resource
{
    protected static ?string $model = SkillSuggestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')->required()->maxLength(160),
                TextInput::make('author')->required()->maxLength(100),
                TextInput::make('notification_email')->label('Notification email')->email()->maxLength(255),
                TextInput::make('github_url')->label('GitHub repository, folder or SKILL.md URL')->url()->maxLength(2048)
                    ->regex(GitHubSuggestionSource::PATTERN)
                    ->disabled(fn (?SkillSuggestion $record): bool => $record !== null && ! in_array($record->review_status, ['new', 'failed'], true)),
                Textarea::make('body')->required()->maxLength(3000)->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('author')->searchable(),
                TextColumn::make('github_url')->label('Source')->limit(60)->url(fn (SkillSuggestion $record): ?string => $record->github_url)->openUrlInNewTab(),
                TextColumn::make('outcome')->label('Review status')->state(fn (SkillSuggestion $record): string => str_replace('_', ' ', $record->reviewOutcome()))->badge(),
                TextColumn::make('review_error')->label('Error')->wrap(),
                TextColumn::make('skill.title')->label('Skill')->url(fn (SkillSuggestion $record): ?string => $record->skill
                    ? ($record->skill->is_published ? route('detail', $record->skill->slug) : SkillResource::getUrl(parameters: ['tableSearch' => $record->skill->slug])) : null)->openUrlInNewTab(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('review')->label('Review')->authorize('update')
                    ->visible(fn (SkillSuggestion $record): bool => in_array($record->review_status, ['new', 'failed'], true))
                    ->schema([
                        TextInput::make('github_url')->label('GitHub repository, folder or SKILL.md URL')->required()->url()->maxLength(2048)
                            ->regex(GitHubSuggestionSource::PATTERN)
                            ->default(fn (SkillSuggestion $record): ?string => $record->github_url)
                            ->helperText('Enter a public GitHub repository, folder or SKILL.md link. For branch names containing slashes, use a commit permalink.'),
                    ])
                    ->action(function (SkillSuggestion $record, array $data): void {
                        SkillSuggestion::whereKey($record->id)->whereIn('review_status', ['new', 'failed'])
                            ->update(['github_url' => $data['github_url'], 'review_status' => 'queued', 'review_error' => null, 'skill_id' => null]);
                    })->successNotificationTitle('Queued for FinderAI'),
                Action::make('publish')->label('Publish')->authorize('update')
                    ->visible(fn (SkillSuggestion $record): bool => $record->reviewOutcome() === 'ready')
                    ->requiresConfirmation()
                    ->action(function (SkillSuggestion $record): void {
                        $record->refresh();
                        if ($record->reviewOutcome() !== 'ready' || ! SkillResource::canEdit($record->skill)) {
                            Notification::make()->danger()->title('The skill is not ready or you cannot publish it')->send();

                            return;
                        }
                        $record->skill->forceFill(['verified_at' => today(), 'approved_by' => Filament::auth()->id(), 'is_published' => true])->save();
                        Notification::make()->success()->title('Skill published')->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSkillSuggestions::route('/'),
        ];
    }
}
