<?php

namespace App\Filament\Manage\Resources\RiskAiRuns;

use App\Filament\Manage\Resources\RiskAiResults\RiskAiResultResource;
use App\Filament\Manage\Resources\RiskAiRuns\Pages\ManageRiskAiRuns;
use App\Models\RiskAiRun;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class RiskAiRunResource extends Resource
{
    protected static ?string $model = RiskAiRun::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $navigationLabel = 'RiskAI runs';

    protected static ?string $modelLabel = 'RiskAI run';

    public static function table(Table $table): Table
    {
        return $table->poll('15s')->defaultSort('started_at', 'desc')->columns([
            TextColumn::make('id')->label('Run')->sortable(),
            TextColumn::make('status')->badge(),
            TextColumn::make('model'),
            TextColumn::make('progress')->state(fn (RiskAiRun $record): string => "{$record->completed} / {$record->total}")
                ->description(fn (RiskAiRun $record): string => $record->total ? round(100 * $record->completed / $record->total).'% completed' : 'Empty scope'),
            TextColumn::make('remaining')->sortable(),
            TextColumn::make('results_count')->counts('results')->label('Synced results'),
            TextColumn::make('current_slug')->label('Current skill')->limit(45)->tooltip(fn (RiskAiRun $record): ?string => $record->current_slug),
            TextColumn::make('states.flagged_for_review')->label('Flagged')->default(0),
            TextColumn::make('states.scan_incomplete')->label('Incomplete')->default(0),
            TextColumn::make('worker_updated_at')->label('Worker update')->since(),
            TextColumn::make('synced_at')->label('Last sync')->since(),
            TextColumn::make('started_at')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('status')->options(array_combine($statuses = ['running', 'waiting', 'completed', 'failed', 'stopped'], $statuses)),
        ])->recordActions([
            Action::make('results')->label('View results')->url(fn (RiskAiRun $record): string => RiskAiResultResource::getUrl(parameters: [
                'filters' => ['risk_ai_run_id' => ['value' => $record->id]],
            ])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRiskAiRuns::route('/')];
    }
}
