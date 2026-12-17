<?php

namespace App\Filament\Pages;

use App\Models\Member\Member;
use App\Services\Member\MemberImportService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MemberManagement extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'members';

    protected static ?string $navigationLabel = 'Mitglieder';

    protected static ?string $title = 'Mitglieder';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.member-management';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->can('members.manage') && $user->can('members.view');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')
                ->label('Einstellungen')
                ->icon('heroicon-o-cog-6-tooth')
                ->url(MemberSettings::getUrl()),

            Action::make('fileImport')
                ->label('Mitglieder aus Datei importieren')
                ->icon('heroicon-o-arrow-up-tray')
                ->visible(fn (): bool => MemberFileImportPage::canAccess())
                ->url(MemberFileImportPage::getUrl()),

        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Member::query())
            ->headerActions([Action::make('import')
                ->label('Aus Vereinssoftware importieren')
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (): bool => auth()->user()?->can('members.update') ?? false)
                ->requiresConfirmation()
                ->modalDescription('Der Import kann Mitglieder entfernen, die in der Vereinssoftware nicht mehr vorhanden sind.')
                ->action(function (): void {
                    abort_unless(static::canAccess() && auth()->user()->can('members.update'), 403);

                    $count = app(MemberImportService::class)->importData();

                    Notification::make()
                        ->title($count === 0 ? 'Keine Mitglieder neu importiert' : $count.' Mitglieder neu importiert')
                        ->success()
                        ->send();
                })])
            ->columns([
                TextColumn::make('first_name')
                    ->label('Name')
                    ->state(fn (Member $record): string => trim($record->first_name.' '.$record->last_name))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        foreach (preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $term) {
                            $query->where(fn (Builder $query): Builder => $query
                                ->where('first_name', 'like', '%'.$term.'%')
                                ->orWhere('last_name', 'like', '%'.$term.'%'));
                        }

                        return $query;
                    }),
                TextColumn::make('birth_date')
                    ->label('Geburtsdatum')
                    ->formatStateUsing(fn ($state): string => $state ? $state->format('d.m.Y').' ('.$state->age.')' : '-'),
                TextColumn::make('gender')
                    ->label('Geschlecht')
                    ->formatStateUsing(fn ($state): string => match ($state) {
                        'male' => 'männlich',
                        'female' => 'weiblich',
                        'diverse' => 'divers',
                        default => '-',
                    }),
                TextColumn::make('street')->label('Straße')->placeholder('-'),
                TextColumn::make('city')
                    ->label('Ort')
                    ->state(fn (Member $record): string => trim($record->zip_code.' '.$record->city)),
                TextColumn::make('left_at')->label('Ausgetreten am')->date('d.m.Y')->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Mitgliedsstatus')
                    ->options(['active' => 'Nur Aktive', 'exited' => 'Nur Ausgetretene'])
                    ->default('active')
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? 'active') {
                        'active' => $query->whereNull('left_at'),
                        'exited' => $query->whereNotNull('left_at'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('details')
                    ->label('Details')
                    ->url(fn (Member $record): string => MemberDetails::getUrl(['member' => $record])),

            ])
            ->defaultSort('last_name')
            ->paginationPageOptions([12, 24, 48])
            ->defaultPaginationPageOption(12)
            ->enforcePaginationPageOptions();
    }
}
