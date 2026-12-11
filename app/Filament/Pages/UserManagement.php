<?php

namespace App\Filament\Pages;

use App\Models\Member\Member;
use App\Models\User;
use App\Services\User\UserService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

class UserManagement extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'users';

    protected static ?string $navigationLabel = 'Userverwaltung';

    protected static ?string $title = 'Userverwaltung';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.user-management';

    #[Url]
    public string $activeTab = 'users';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->can('users.manage')
            && ($user->can('users.view') || $user->can('users.view.requested_membership'));
    }

    public function mount(): void
    {
        if (! $this->canViewUsers()) {
            $this->activeTab = 'requests';
        }

        $this->authorizeActiveTab();
    }

    public function hydrate(): void
    {
        $this->authorizeActiveTab();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $this->authorizeActiveTab();

                return $this->activeTab === 'requests'
                    ? app(UserService::class)->memberRequestsQuery()
                    : User::query()->with('roles')->withExists('member');
            })
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('E-Mail')
                    ->searchable(),
                TextColumn::make('member_requested')
                    ->label('Anfrage')
                    ->formatStateUsing(fn (): string => 'Mitgliedschaft')
                    ->badge()
                    ->color('warning')
                    ->visible(fn (): bool => $this->activeTab === 'requests'),
                TextColumn::make('member_status')
                    ->label('Mitgliedschaft')
                    ->state(fn (User $record): string => $record->getAttribute('member_exists') ? 'Vereinsmitglied' : 'Kein Mitglied')
                    ->badge()
                    ->visible(fn (): bool => $this->activeTab === 'users'),
                TextColumn::make('roles.name')
                    ->label('Rollen')
                    ->badge()
                    ->visible(fn (): bool => $this->activeTab === 'users'),
            ])
            ->recordActions([
                Action::make('details')
                    ->label('Details')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (User $record): string => UserDetails::getUrl(['user' => $record]))
                    ->visible(fn (): bool => $this->activeTab === 'users'),
                Action::make('assignMember')
                    ->label('Mitglied zuweisen')
                    ->icon('heroicon-o-link')
                    ->color('success')
                    ->schema([
                        Select::make('member_id')
                            ->label('Mitglied')
                            ->options(function (): array {
                                $options = [];

                                foreach (Member::query()
                                    ->whereNull('user_id')
                                    ->orderBy('last_name')
                                    ->orderBy('first_name')
                                    ->get() as $member) {
                                    $label = "{$member->getAttribute('last_name')}, {$member->getAttribute('first_name')}";
                                    $birthDate = $member->getAttribute('birth_date');

                                    if ($birthDate) {
                                        $label .= ' ('.Carbon::parse($birthDate)->format('d.m.Y').')';
                                    }

                                    $options[$member->getKey()] = $label;
                                }

                                return $options;
                            })
                            ->required(),
                    ])
                    ->action(function (User $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $requestingUser = User::query()
                                ->whereKey($record->getKey())
                                ->where('member_requested', true)
                                ->whereDoesntHave('member')
                                ->lockForUpdate()
                                ->firstOrFail();

                            $member = Member::query()
                                ->whereNull('user_id')
                                ->whereKey($data['member_id'])
                                ->lockForUpdate()
                                ->firstOrFail();

                            $member->update(['user_id' => $requestingUser->getKey()]);
                            $requestingUser->update(['member_requested' => false]);
                        });

                        Notification::make()
                            ->title('Mitglied wurde zugewiesen')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (): bool => $this->activeTab === 'requests'),
                Action::make('rejectMemberRequest')
                    ->label('Ablehnen')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        abort_unless(
                            $record->getAttribute('member_requested') && ! $record->member()->exists(),
                            404,
                        );

                        app(UserService::class)->disapproveMember($record->getKey());

                        Notification::make()
                            ->title('Mitgliedsanfrage abgelehnt')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (): bool => $this->activeTab === 'requests'),
            ])
            ->defaultSort('name')
            ->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->enforcePaginationPageOptions();
    }

    public function setActiveTab(string $tab): void
    {
        abort_unless(\in_array($tab, ['users', 'requests'], true), 404);

        $this->activeTab = $tab;
        $this->authorizeActiveTab();
        $this->resetTable();
    }

    public function memberRequestCount(): int
    {
        return app(UserService::class)->memberRequestsQuery()->count();
    }

    private function canViewUsers(): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->can('users.manage')
            && $user->can('users.view');
    }

    private function canReviewRequests(): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->can('users.manage')
            && $user->can('users.view.requested_membership');
    }

    private function authorizeActiveTab(): void
    {
        abort_unless(
            $this->activeTab === 'users' && $this->canViewUsers()
            || $this->activeTab === 'requests' && $this->canReviewRequests(),
            403,
        );
    }
}
