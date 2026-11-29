<?php

namespace App\Filament\Manage\Resources\CommunitySources;

use App\Filament\Manage\Resources\CommunitySources\Pages\ManageCommunitySources;
use App\Models\CommunitySource;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class CommunitySourceResource extends Resource
{
    protected static ?string $model = CommunitySource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?string $navigationLabel = 'Outreach sources';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(160),
            Select::make('platform')->options(['forum' => 'Forum', 'discourse' => 'Discourse', 'reddit' => 'Reddit', 'other' => 'Other'])->default('forum')->required(),
            TextInput::make('url')->label('Community URL')->url()->rules(['url:https'])->required()->maxLength(2048),
            TextInput::make('feed_url')->url()->rules(['nullable', 'url:https'])->maxLength(2048),
            TextInput::make('language')->default('en')->required()->maxLength(10),
            Textarea::make('topics')->maxLength(5000),
            Toggle::make('is_active')->default(false),
            Toggle::make('access_approved')->default(false)->helperText('Confirm that collection and AI processing are permitted. Reddit commercial data use requires written approval.'),
            Textarea::make('access_notes')->maxLength(5000),
            TextInput::make('rules_url')->url()->rules(['nullable', 'url:https'])->maxLength(2048),
            Textarea::make('rules_summary')->maxLength(10000),
            Select::make('promotion_policy')->options([
                'unknown' => 'Unknown — review required', 'allowed' => 'Allowed',
                'restricted' => 'Restricted — explain compliance on approval', 'prohibited' => 'Prohibited',
            ])->default('unknown')->required(),
            DateTimePicker::make('rules_checked_at')->maxDate(now()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            TextColumn::make('name')->searchable(), TextColumn::make('platform')->badge(),
            TextColumn::make('language'), IconColumn::make('is_active')->boolean(),
            IconColumn::make('access_approved')->boolean(), TextColumn::make('promotion_policy')->badge(),
            TextColumn::make('rules_checked_at')->dateTime(),
        ])->filters([TernaryFilter::make('is_active')])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCommunitySources::route('/')];
    }
}
