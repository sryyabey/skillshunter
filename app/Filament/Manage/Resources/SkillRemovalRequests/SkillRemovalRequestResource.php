<?php

namespace App\Filament\Manage\Resources\SkillRemovalRequests;

use App\Filament\Manage\Resources\SkillRemovalRequests\Pages\ManageSkillRemovalRequests;
use App\Models\Skill;
use App\Models\SkillRemovalRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class SkillRemovalRequestResource extends Resource
{
    protected static ?string $model = SkillRemovalRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?string $navigationLabel = 'Skill removal requests';

    public static function canViewAny(): bool
    {
        return (bool) Filament::auth()->user()?->can('ViewAny:SkillSuggestion');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('skill_title')->label('Skill')->searchable()->wrap(),
            TextColumn::make('skill_slug')->searchable()->copyable(),
            TextColumn::make('skill.source_url')->label('Source URL')->wrap()->copyable(),
            TextColumn::make('name')->searchable(),
            TextColumn::make('email')->searchable()->copyable(),
            TextColumn::make('reason')->wrap(),
            TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                'approved' => 'danger', 'rejected' => 'gray', default => 'warning',
            }),
            TextColumn::make('created_at')->dateTime()->sortable(),
            TextColumn::make('reviewed_at')->dateTime()->placeholder('—'),
            TextColumn::make('reviewed_by')->label('Reviewer ID')->placeholder('—'),
        ])->filters([
            SelectFilter::make('status')->options([
                'pending' => 'Pending',
                'approved' => 'Approved',
                'rejected' => 'Rejected',
            ]),
        ])->recordActions([
            Action::make('approve')->label('Approve and unpublish')->color('danger')->requiresConfirmation()
                ->modalDescription('Verify the requester’s relationship to the source before approving. This unpublishes the skill but does not prevent it from being published again.')
                ->visible(fn (SkillRemovalRequest $record): bool => $record->status === 'pending')
                ->authorize(fn (SkillRemovalRequest $record): bool => (bool) Filament::auth()->user()?->can('Update:SkillSuggestion') && $record->skill !== null && Filament::auth()->user()->can('update', $record->skill))
                ->action(function (SkillRemovalRequest $record): void {
                    $approved = DB::transaction(function () use ($record): bool {
                        $request = SkillRemovalRequest::query()->lockForUpdate()->findOrFail($record->id);
                        if ($request->status !== 'pending' || ! $request->skill_id) {
                            return false;
                        }
                        $skill = Skill::query()->lockForUpdate()->find($request->skill_id);
                        if (! $skill || ! Filament::auth()->user()->can('update', $skill)) {
                            return false;
                        }
                        $skill->forceFill(['is_published' => false])->save();
                        $request->forceFill(['status' => 'approved', 'reviewed_by' => Filament::auth()->id(), 'reviewed_at' => now()])->save();

                        return true;
                    });
                    Notification::make()->title($approved ? 'Skill unpublished' : 'Request could not be approved')->color($approved ? 'success' : 'danger')->send();
                }),
            Action::make('reject')->label('Reject')->requiresConfirmation()
                ->visible(fn (SkillRemovalRequest $record): bool => $record->status === 'pending')
                ->authorize(fn (): bool => (bool) Filament::auth()->user()?->can('Update:SkillSuggestion'))
                ->action(fn (SkillRemovalRequest $record) => SkillRemovalRequest::whereKey($record->id)->where('status', 'pending')->update(['status' => 'rejected', 'reviewed_by' => Filament::auth()->id(), 'reviewed_at' => now()])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSkillRemovalRequests::route('/')];
    }
}
