<?php

namespace App\Filament\Pages;

use App\Models\Member\Member;
use App\Models\User;
use App\Notifications\TestWebPushNotification;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Throwable;

class UserDetails extends Page
{
    protected static ?string $slug = 'users/{user}/details';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Benutzerdetails';

    protected string $view = 'filament.pages.user-details';

    #[Locked]
    public User $user;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->can('users.manage')
            && $user->can('users.view');
    }

    public function mount(User $user): void
    {
        abort_unless(static::canAccess(), 403);

        $this->user = $user->load([
            'roles.permissions',
            'permissions',
            'member',
            'checkinToken',
        ]);
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function updateAccessAction(): Action
    {
        return Action::make('updateAccess')
            ->label('Rollen und Berechtigungen')
            ->icon('heroicon-o-key')
            ->schema([
                CheckboxList::make('roles')
                    ->label('Rollen')
                    ->options(fn (): array => Role::query()->orderBy('name')->pluck('name', 'name')->all())
                    ->disableOptionWhen(fn (string $value): bool => match ($value) {
                        'admin' => ! auth()->user()->hasRole('admin'),
                        'manager' => ! auth()->user()->hasRole(['manager', 'admin']),
                        default => false,
                    })
                    ->columns(2)
                    ->searchable(),
                CheckboxList::make('permissions')
                    ->label('Zusätzliche direkte Berechtigungen')
                    ->options(fn (): array => Permission::query()->orderBy('name')->pluck('name', 'name')->all())
                    ->columns(2)
                    ->searchable(),
            ])
            ->fillForm(fn (): array => [
                'roles' => $this->user->getRoleNames()->all(),
                'permissions' => $this->user->getDirectPermissions()->pluck('name')->all(),
            ])
            ->action(function (array $data): void {
                $actor = auth()->user();
                abort_unless($actor?->can('users.manage') && $actor->can('users.view'), 403);

                $protectedRoles = [];
                if (! $actor->hasRole('admin')) {
                    $protectedRoles[] = 'admin';
                }
                if (! $actor->hasRole(['manager', 'admin'])) {
                    $protectedRoles[] = 'manager';
                }

                $existingProtectedRoles = $this->user->getRoleNames()
                    ->intersect($protectedRoles)
                    ->all();
                $submittedRoles = Role::query()
                    ->whereIn('name', $data['roles'] ?? [])
                    ->pluck('name')
                    ->all();
                $roles = array_values(array_unique([
                    ...array_diff($submittedRoles, $protectedRoles),
                    ...$existingProtectedRoles,
                ]));

                $permissions = Permission::query()
                    ->whereIn('name', $data['permissions'] ?? [])
                    ->pluck('name')
                    ->all();

                DB::transaction(function () use ($roles, $permissions): void {
                    $this->user->syncRoles($roles);
                    $this->user->syncPermissions($permissions);
                });

                $this->user->load('roles.permissions', 'permissions');

                Notification::make()
                    ->title('Änderungen gespeichert')
                    ->success()
                    ->send();
            });
    }

    public function assignMemberAction(): Action
    {
        return Action::make('assignMember')
            ->label('Mitglied zuordnen')
            ->icon('heroicon-o-link')
            ->schema([
                Select::make('member_id')
                    ->label('Mitglied')
                    ->options(fn (): array => $this->availableMembers())
                    ->required()
                    ->searchable(),
            ])
            ->visible(fn (): bool => ! $this->user->member()->exists())
            ->action(function (array $data): void {
                DB::transaction(function () use ($data): void {
                    $user = User::query()->whereKey($this->user->getKey())->lockForUpdate()->firstOrFail();
                    abort_if($user->member()->exists(), 409);

                    $member = Member::query()
                        ->whereNull('user_id')
                        ->whereKey($data['member_id'])
                        ->lockForUpdate()
                        ->firstOrFail();

                    $member->update(['user_id' => $user->getKey()]);
                });

                $this->user->load('member');
                Notification::make()->title('Mitglied wurde zugeordnet')->success()->send();
            });
    }

    public function unassignMemberAction(): Action
    {
        return Action::make('unassignMember')
            ->label('Mitgliedszuordnung aufheben')
            ->icon('heroicon-o-link-slash')
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (): bool => $this->user->member()->exists())
            ->action(function (): void {
                $member = Member::query()
                    ->where('user_id', $this->user->getKey())
                    ->firstOrFail();
                $member->update(['user_id' => null]);
                $this->user->load('member');

                Notification::make()->title('Mitgliedszuordnung aufgehoben')->success()->send();
            });
    }

    public function rotateCheckinTokenAction(): Action
    {
        return Action::make('rotateCheckinToken')
            ->label('Token rotieren')
            ->icon('heroicon-o-arrow-path')
            ->requiresConfirmation()
            ->modalDescription('Der bisherige Token wird widerrufen und ein neuer erstellt.')
            ->action(function (): void {
                $this->user->issueCheckinToken(revokePrevious: true);
                $this->user->load('checkinToken');

                Notification::make()->title('Neuer Check-in-Token erstellt')->success()->send();
            });
    }

    public function loyaltyTransactionsAction(): Action
    {
        return Action::make('loyaltyTransactions')
            ->label('Treuepunkteübersicht')
            ->icon('heroicon-o-information-circle')
            ->color('gray')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Schließen')
            ->modalContent(fn () => view('filament.pages.user-loyalty-transactions', [
                'user' => $this->user->load('loyaltyAccount'),
                'transactions' => $this->user->loyaltyAccount
                    ? $this->user->loyaltyAccount->transactions()->orderByDesc('created_at')->get()
                    : collect(),
            ]));
    }

    public function refreshWalletBalancesAction(): Action
    {
        return Action::make('refreshWalletBalances')
            ->label('Salden abgleichen')
            ->icon('heroicon-o-arrow-path')
            ->requiresConfirmation()
            ->modalDescription('Salden der Wallets mit den bestätigten Transaktionen abgleichen?')
            ->visible(fn (): bool => $this->user->account?->wallets()->exists() ?? false)
            ->action(function (): void {
                $wallets = $this->user->account?->wallets()->get();

                if (! $wallets || $wallets->isEmpty()) {
                    Notification::make()->title('Keine Wallets für diesen Benutzer gefunden')->warning()->send();

                    return;
                }

                $refreshed = 0;
                $failed = 0;

                foreach ($wallets as $wallet) {
                    try {
                        $wallet->refreshBalance();
                        $refreshed++;
                    } catch (Throwable $exception) {
                        report($exception);
                        $failed++;
                    }
                }

                $notification = Notification::make()
                    ->title("Wallet-Salden abgeglichen: {$refreshed} erfolgreich, {$failed} fehlgeschlagen");

                if ($failed > 0) {
                    $notification->warning();
                } else {
                    $notification->success();
                }

                $notification->send();
            });
    }

    public function sendTestPushAction(): Action
    {
        return Action::make('sendTestPush')
            ->label('Test-Push senden')
            ->icon('heroicon-o-bell')
            ->visible(fn (): bool => $this->user->pushSubscriptions()->exists())
            ->action(function (): void {
                $this->user->notify(new TestWebPushNotification);
                Notification::make()->title('Test-Push wurde gesendet')->success()->send();
            });
    }

    public function availableMembers(): array
    {
        $options = [];

        foreach (Member::query()
            ->whereNull('user_id')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get() as $member) {
            $birthDate = $member->getAttribute('birth_date');
            $label = "{$member->getAttribute('last_name')}, {$member->getAttribute('first_name')}";

            if ($birthDate) {
                $label .= ' ('.$birthDate->format('d.m.Y').')';
            }

            $options[$member->getKey()] = $label;
        }

        return $options;
    }

    public function getRecentTokens(): Collection
    {
        return $this->user->checkinTokens()->latest()->take(5)->get();
    }

    public function walletNames(): array
    {
        return $this->user->account?->wallets()->pluck('name')->all() ?? [];
    }
}
