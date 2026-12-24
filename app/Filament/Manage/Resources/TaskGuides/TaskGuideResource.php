<?php

namespace App\Filament\Manage\Resources\TaskGuides;

use App\Filament\Manage\Resources\TaskGuides\Pages\ManageTaskGuides;
use App\Models\Prompt;
use App\Models\Skill;
use App\Models\TaskGuide;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TaskGuideResource extends Resource
{
    protected static ?string $model = TaskGuide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    public static function canViewAny(): bool
    {
        return (bool) (auth()->user()?->can('ViewAny:Skill') || auth()->user()?->can('ViewAny:Prompt'));
    }

    public static function canCreate(): bool
    {
        return (bool) (auth()->user()?->can('Update:Skill') && auth()->user()?->can('Update:Prompt'));
    }

    public static function canEdit(Model $record): bool
    {
        return self::canCreate();
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(255),
            TextInput::make('slug')->required()->maxLength(200)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
            Textarea::make('summary')->required()->maxLength(2000)->columnSpanFull(),
            Textarea::make('audience')->required()->maxLength(2000)->columnSpanFull(),
            Textarea::make('sample_input')->required()->maxLength(10000)->rows(6)->columnSpanFull()->helperText('Use exactly this input in TodayAI trials for comparable results.'),
            Textarea::make('baseline_prompt')->required()->maxLength(10000)->rows(5)->columnSpanFull()->helperText('Instructions for a no-install starting point. The visitor input is appended in the browser. Do not claim this baseline was tested unless evidence is published.'),
            TextInput::make('baseline_trial.model')->label('Baseline trial: model')->maxLength(255),
            DatePicker::make('baseline_trial.tested_at')->label('Baseline trial: date')->maxDate(now()),
            Textarea::make('baseline_trial.method')->label('Baseline trial: method')->maxLength(3000)->columnSpanFull(),
            Textarea::make('baseline_trial.output')->label('Baseline trial: observed output')->maxLength(30000)->rows(6)->columnSpanFull()->helperText('Optional. Fill all four trial fields only after running the baseline with the shared sample input. Changing the input or prompt clears unchanged baseline evidence.'),
            TagsInput::make('checklist')->required()->nestedRecursiveRules(['string', 'max:1000'])->rules(['array', 'max:20'])->columnSpanFull(),
            Repeater::make('recommendations')->schema([
                Select::make('kind')->options(['skill' => 'Skill', 'prompt' => 'Prompt'])->required()->live(),
                Select::make('slug')->label('Published catalog entry')->required()->searchable()
                    ->getSearchResultsUsing(function (string $search, Get $get): array {
                        $model = $get('kind') === 'prompt' ? Prompt::class : Skill::class;
                        $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

                        return $model::published()->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])->limit(30)->pluck('title', 'slug')->all();
                    })
                    ->getOptionLabelUsing(fn (?string $value, Get $get): ?string => TaskGuide::resolveRecommendation(['kind' => $get('kind'), 'slug' => $value])?->title),
                TextInput::make('tool')->label('Tool these steps apply to')->required()->maxLength(100),
                Textarea::make('reason')->label('Why recommend this entry?')->required()->maxLength(2000),
                Textarea::make('best_for')->label('Choose it when')->required()->maxLength(2000),
                Textarea::make('limitations')->label('Limits, dependencies and unsuitable uses')->required()->maxLength(3000),
                Textarea::make('steps')->required()->rows(4)->maxLength(5000)->helperText('One step per line. Verify against the source and target tool. Include companion files or services when required.'),
                TextInput::make('trial.model')->label('Text-only trial: model')->maxLength(255),
                DatePicker::make('trial.tested_at')->label('Text-only trial: date')->maxDate(now()),
                Select::make('trial.outcome')->label('Text-only trial: outcome')->options(['completed' => 'Produced a response', 'needs_input' => 'Needs more input']),
                Textarea::make('trial.summary')->label('Text-only trial: findings')->maxLength(2000),
                Textarea::make('trial.output')->label('Text-only trial: observed response')->maxLength(30000)->rows(6),
                Textarea::make('trial.method')->label('Text-only trial: method and limitations')->maxLength(5000),
                TextInput::make('trial.source_sha256')->label('Tested instructions SHA-256')->maxLength(64)->helperText('Bind the actual tested instructions, not a newer version. Required when recording a trial.'),
                TextInput::make('trial.input_sha256')->label('Tested shared input SHA-256')->maxLength(64)->helperText('Hash the shared example with CRLF converted to LF and outer whitespace trimmed. Changing the example marks this trial as historical.'),
            ])->maxItems(3)->defaultItems(0)->columnSpanFull(),
            Toggle::make('is_published')->label('Publish guide')->helperText('Requires complete content and 1–3 distinct published recommendations. Trials appear only for matching source versions and the same input; no automatic winner is claimed.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->searchable(),
            TextColumn::make('is_published')->label('Published')->formatStateUsing(fn (bool $state): string => $state ? 'Yes' : 'Draft'),
            TextColumn::make('updated_at')->dateTime()->sortable(),
        ])->filters([TernaryFilter::make('is_published')])->recordActions([EditAction::make()])->defaultSort('updated_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageTaskGuides::route('/')];
    }
}
