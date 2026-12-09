<?php

namespace App\Filament\Manage\Resources\RiskAiResults;

use App\Filament\Manage\Resources\RiskAiResults\Pages\ManageRiskAiResults;
use App\Models\RiskAiResult;
use App\Models\RiskAiRun;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RiskAiResultResource extends Resource
{
    protected static ?string $model = RiskAiResult::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $navigationLabel = 'RiskAI results';

    protected static ?string $modelLabel = 'RiskAI result';

    public static function table(Table $table): Table
    {
        return $table->poll('15s')->defaultSort('assessed_at', 'desc')->columns([
            TextColumn::make('risk_ai_run_id')->label('Run')->sortable(),
            TextColumn::make('skill.title')->label('Skill')->placeholder('Listing unavailable')->searchable()->wrap()->limit(70),
            TextColumn::make('skill_slug')->label('Slug')->searchable()->limit(40)->toggleable()
                ->copyable()->copyMessage('Slug copied')
                ->tooltip(fn (RiskAiResult $record): string => $record->skill_slug),
            TextColumn::make('publication_status')->label('Publication')->badge()
                ->state(fn (RiskAiResult $record): string => $record->skill === null ? 'Listing unavailable' : ($record->skill->is_published ? 'Published' : 'Unpublished'))
                ->color(fn (string $state): string => match ($state) {
                    'Published' => 'success',
                    'Unpublished' => 'warning',
                    default => 'gray',
                }),
            TextColumn::make('status')->badge()->sortable(),
            TextColumn::make('risk_level')->badge(),
            TextColumn::make('findings_count')->label('Findings')->sortable(),
            TextColumn::make('model_review.status')->label('Model status')->placeholder('Not evaluated'),
            TextColumn::make('model_review.assessment')->label('Qwen assessment')->badge()->placeholder('—'),
            TextColumn::make('model_review.focus')->label('Focus')->placeholder('—'),
            TextColumn::make('attempts')->sortable(),
            TextColumn::make('assessed_at')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('publication_status')->label('Publication status')
                ->options(['published' => 'Published', 'unpublished' => 'Unpublished', 'missing' => 'Listing unavailable'])
                ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                    'published' => $query->whereHas('skill', fn (Builder $skill): Builder => $skill->where('is_published', true)),
                    'unpublished' => $query->whereHas('skill', fn (Builder $skill): Builder => $skill->where('is_published', false)),
                    'missing' => $query->whereDoesntHave('skill'),
                    default => $query,
                }),
            TernaryFilter::make('has_findings')->label('Findings')->trueLabel('Has findings')->falseLabel('No findings')
                ->queries(
                    true: fn (Builder $query): Builder => $query->where('findings_count', '>', 0),
                    false: fn (Builder $query): Builder => $query->where('findings_count', 0),
                ),
            TernaryFilter::make('coverage_complete')->label('Scan coverage')->trueLabel('Complete')->falseLabel('Incomplete or unknown')
                ->queries(
                    true: fn (Builder $query): Builder => $query->where('coverage_complete', true),
                    false: fn (Builder $query): Builder => $query->where(fn (Builder $query): Builder => $query->where('coverage_complete', false)->orWhereNull('coverage_complete')),
                ),
            SelectFilter::make('risk_ai_run_id')->relationship('run', 'id')->label('Run')
                ->default(fn (): ?int => RiskAiRun::orderByDesc('started_at')->orderByDesc('id')->value('id')),
            SelectFilter::make('status')->options(array_combine($statuses = ['pending', 'retry', 'flagged_for_review', 'scan_incomplete', 'no_findings_after_rescan', 'removed', 'needs_attention'], $statuses)),
            SelectFilter::make('risk_level')->options(['high' => 'High', 'review_required' => 'Review required', 'no_findings' => 'No findings']),
            SelectFilter::make('model_status')->options(['reviewed' => 'Reviewed', 'unavailable' => 'Unavailable'])
                ->query(fn ($query, array $data) => $query->when($data['value'], fn ($query, string $value) => $query->where('model_review->status', $value))),
        ])->recordActions([
            Action::make('details')->label('View assessment')->authorize('view')
                ->modalHeading('RiskAI advisory assessment')->modalWidth(Width::FiveExtraLarge)->modalSubmitAction(false)
                ->schema([
                    TextEntry::make('skill_slug')->label('Skill')->copyable()->copyMessage('Slug copied'),
                    TextEntry::make('status'),
                    TextEntry::make('scope_note')->state('Advisory report only. Pending rows show the initial static scan; completed rows show the RiskAI rescan. Publication is unchanged.')->columnSpanFull(),
                    TextEntry::make('model_review.model')->label('Model')->placeholder('Not evaluated'),
                    TextEntry::make('model_review.status')->label('Model status')->placeholder('Not evaluated'),
                    TextEntry::make('model_review.assessment')->label('Model assessment')->placeholder('Unavailable'),
                    TextEntry::make('model_review.focus')->label('Focus')->placeholder('—'),
                    TextEntry::make('coverage_complete')->label('Scan coverage')->formatStateUsing(fn (?bool $state): string => $state ? 'Complete within scan limits' : 'Incomplete'),
                    TextEntry::make('coverage_issues')->label('Coverage issues')->listWithLineBreaks()->placeholder('None recorded'),
                    TextEntry::make('issue')->placeholder('None recorded'),
                    TextEntry::make('findings_count')->label('Total findings (first 200 displayed)'),
                    RepeatableEntry::make('findings')->schema([
                        TextEntry::make('code'), TextEntry::make('path'), TextEntry::make('line'), TextEntry::make('severity'),
                    ])->columns(4)->columnSpanFull(),
                    TextEntry::make('source_url')->label('Recorded source')->columnSpanFull()
                        ->url(fn (?string $state): ?string => filter_var($state, FILTER_VALIDATE_URL) && str_starts_with($state, 'https://') ? $state : null),
                    TextEntry::make('source_commit')->label('Recorded commit')->columnSpanFull(),
                ]),
            Action::make('listing')->label('Catalog listing')
                ->visible(fn (RiskAiResult $record): bool => (bool) $record->skill?->is_published)
                ->url(fn (RiskAiResult $record): string => route('detail', $record->skill->slug)),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRiskAiResults::route('/')];
    }
}
