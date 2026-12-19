<?php

namespace App\Filament\Manage\Resources\TodayReviews;

use App\Filament\Manage\Resources\TodayReviews\Pages\ManageTodayReviews;
use App\Models\TodayReview;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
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
        ])->recordActions([
            EditAction::make()->visible(fn (TodayReview $record): bool => ! $record->is_published && self::canEditReview($record)),
            Action::make('publish')->requiresConfirmation()->visible(fn (TodayReview $record): bool => ! $record->is_published && self::canEditReview($record))
                ->action(function (TodayReview $record): void {
                    $source = $record->skill ?? $record->prompt;
                    $eligible = $record->kind === 'skill' ? $record->skill()->published()->exists() : $record->prompt()->published()->exists();
                    if (! $eligible || ! $source || ! hash_equals($record->source_fingerprint, TodayReview::fingerprint($source))) {
                        Notification::make()->danger()->title('Source changed or is no longer published. A new test is required.')->send();

                        return;
                    }
                    $record->update(['is_published' => true, 'published_by' => Auth::id(), 'published_at' => now()]);
                }),
            Action::make('unpublish')->requiresConfirmation()->visible(fn (TodayReview $record): bool => $record->is_published && self::canEditReview($record))
                ->action(fn (TodayReview $record) => $record->update(['is_published' => false, 'published_by' => null, 'published_at' => null])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTodayReviews::route('/')];
    }
}
