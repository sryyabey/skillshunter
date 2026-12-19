<?php

namespace App\Filament\Manage\Resources\TodayReviews;

use App\Filament\Manage\Resources\TodayReviews\Pages\ManageTodayReviews;
use App\Models\TodayReview;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class TodayReviewResource extends Resource
{
    protected static ?string $model = TodayReview::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $navigationLabel = 'TodayAI';

    public static function canViewAny(): bool
    {
        return (bool) (Auth::user()?->can('ViewAny:Skill') || Auth::user()?->can('ViewAny:Prompt'));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    private static function canEditReview(TodayReview $record): bool
    {
        $source = $record->skill ?? $record->prompt;

        return $source && (bool) Auth::user()?->can('update', $source);
    }

    private static function publishReview(TodayReview $record): ?string
    {
        if (! self::canEditReview($record)) {
            return 'Insufficient permission to update the source.';
        }
        if ($record->is_published) {
            return 'Already published.';
        }
        $source = $record->skill ?? $record->prompt;
        $eligible = $record->kind === 'skill' ? $record->skill()->published()->exists() : $record->prompt()->published()->exists();
        if (! $eligible || ! $source || ! hash_equals($record->source_fingerprint, TodayReview::fingerprint($source))) {
            return 'Source changed or is no longer published. A new test is required.';
        }
        $record->update(['is_published' => true, 'published_by' => Auth::id(), 'published_at' => $record->published_at ?? now()]);

        return null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(255),
            Textarea::make('summary')->required()->maxLength(2000)->columnSpanFull(),
            Textarea::make('article')->required()->maxLength(30000)->rows(18)->columnSpanFull(),
            Textarea::make('test_method')->disabled()->columnSpanFull(),
            Textarea::make('test_input')->disabled()->rows(8)->columnSpanFull(),
            Textarea::make('test_output')->disabled()->rows(12)->columnSpanFull(),
            TextInput::make('model')->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('review_date', 'desc')->columns([
            TextColumn::make('review_date')->date()->sortable(), TextColumn::make('kind')->badge(),
            TextColumn::make('title')->searchable()->wrap(), TextColumn::make('model'),
            TextColumn::make('is_published')->label('Status')->formatStateUsing(fn (bool $state): string => $state ? 'Published' : 'Draft'),
        ])->filters([
            SelectFilter::make('kind')->label('Type')->options(['skill' => 'Skill', 'prompt' => 'Prompt']),
            TernaryFilter::make('is_published')->label('Publication status')->trueLabel('Published')->falseLabel('Draft'),
            Filter::make('review_date')->schema([
                DatePicker::make('from')->label('From date'),
                DatePicker::make('until')->label('Until date'),
            ])->query(fn (Builder $query, array $data): Builder => $query
                ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('review_date', '>=', $date))
                ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('review_date', '<=', $date))),
        ])->recordActions([
            EditAction::make()->visible(fn (TodayReview $record): bool => ! $record->is_published && self::canEditReview($record)),
            Action::make('publish')->requiresConfirmation()->visible(fn (TodayReview $record): bool => ! $record->is_published && self::canEditReview($record))
                ->action(function (TodayReview $record): void {
                    if ($reason = self::publishReview($record)) {
                        Notification::make()->danger()->title($reason)->send();
                    }
                }),
            Action::make('unpublish')->requiresConfirmation()->visible(fn (TodayReview $record): bool => $record->is_published && self::canEditReview($record))
                ->action(fn (TodayReview $record) => $record->update(['is_published' => false, 'published_by' => null])),
        ])->toolbarActions([
            BulkActionGroup::make([
                BulkAction::make('publish')
                    ->label('Publish selected')
                    ->requiresConfirmation()
                    ->modalDescription('Publish eligible drafts. Published items, changed sources and records without permission will be skipped.')
                    ->action(function (Collection $records, BulkAction $action): void {
                        foreach ($records as $record) {
                            if ($reason = self::publishReview($record)) {
                                $action->reportBulkProcessingFailure($reason, fn (int $count): string => "{$count} skipped. {$reason}");
                            }
                        }
                    })
                    ->successNotificationTitle('Reviews published')
                    ->failureNotificationTitle(fn (int $successCount, int $failureCount): string => "{$successCount} published, {$failureCount} skipped")
                    ->deselectRecordsAfterCompletion(),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTodayReviews::route('/')];
    }
}
