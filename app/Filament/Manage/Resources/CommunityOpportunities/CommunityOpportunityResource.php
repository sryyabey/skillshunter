<?php

namespace App\Filament\Manage\Resources\CommunityOpportunities;

use App\Filament\Manage\Resources\CommunityOpportunities\Pages\ManageCommunityOpportunities;
use App\Models\CommunityOpportunity;
use App\Support\CommunityWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class CommunityOpportunityResource extends Resource
{
    protected static ?string $model = CommunityOpportunity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?string $navigationLabel = 'Outreach opportunities';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title'), TextInput::make('url'), TextInput::make('status'),
            Textarea::make('body')->rows(8)->columnSpanFull(),
            Textarea::make('source_rules')->formatStateUsing(fn (CommunityOpportunity $record): string => ($record->source->rules_url ?? '')."\n".($record->source->rules_summary ?? 'Rules unknown.'))->columnSpanFull(),
            Textarea::make('analysis_summary')->formatStateUsing(fn (CommunityOpportunity $record): string => json_encode($record->analysis, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))->rows(8)->columnSpanFull(),
            Textarea::make('draft_text')->rows(10)->columnSpanFull(),
            TextInput::make('model'), TextInput::make('matched_skill_id'),
            Textarea::make('error')->columnSpanFull(), Textarea::make('review_note')->columnSpanFull(),
            TextInput::make('shared_url'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('title')->searchable()->wrap()->limit(100),
            TextColumn::make('source.name')->searchable(), TextColumn::make('status')->badge(),
            TextColumn::make('analysis.relevance_score')->label('Relevance'),
            TextColumn::make('analysis.recommendation')->label('Recommendation')->badge(),
            TextColumn::make('posted_at')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('status')->options(array_combine(
                $statuses = ['queued', 'running', 'needs_review', 'ready', 'rejected', 'shared', 'failed'], $statuses)),
            SelectFilter::make('community_source_id')->relationship('source', 'name')->label('Source'),
        ])->recordActions([
            ViewAction::make(),
            Action::make('approve')->label('Edit & approve')->authorize('update')
                ->visible(fn (CommunityOpportunity $record): bool => $record->status === 'needs_review')
                ->fillForm(fn (CommunityOpportunity $record): array => ['draft_text' => $record->draft_text])
                ->schema([
                    Textarea::make('draft_text')->required()->maxLength(10000)->rows(12),
                    Textarea::make('review_note')->maxLength(5000)->helperText('For restricted communities, explain how the reply follows the rules.'),
                ])->action(fn (CommunityOpportunity $record, array $data) => CommunityWorkflow::review($record->id, 'ready', Auth::id(), $data)),
            Action::make('shared')->label('Mark shared')->authorize('update')
                ->visible(fn (CommunityOpportunity $record): bool => $record->status === 'ready')
                ->schema([TextInput::make('shared_url')->label('Published reply URL')->url()->rules(['url:https'])->required()->maxLength(2048)])
                ->action(fn (CommunityOpportunity $record, array $data) => CommunityWorkflow::review($record->id, 'shared', Auth::id(), $data)),
            Action::make('reject')->authorize('update')->color('danger')->requiresConfirmation()
                ->visible(fn (CommunityOpportunity $record): bool => ! in_array($record->status, ['shared', 'rejected'], true))
                ->action(fn (CommunityOpportunity $record) => CommunityWorkflow::review($record->id, 'rejected', Auth::id())),
            Action::make('review_again')->label('Return to review')->authorize('update')
                ->visible(fn (CommunityOpportunity $record): bool => $record->status === 'ready')
                ->action(fn (CommunityOpportunity $record) => CommunityWorkflow::review($record->id, 'needs_review', Auth::id())),
            Action::make('regenerate')->authorize('update')->requiresConfirmation()
                ->visible(fn (CommunityOpportunity $record): bool => in_array($record->status, ['failed', 'needs_review', 'ready'], true))
                ->action(fn (CommunityOpportunity $record) => CommunityWorkflow::review($record->id, 'queued', Auth::id())),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCommunityOpportunities::route('/')];
    }
}
