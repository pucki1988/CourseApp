<?php

namespace App\Filament\Pages;

use App\Filament\Tables\CoachBillingTable;
use App\Filament\Tables\CourseSlotTable;
use App\Models\Accounting\Account;
use App\Models\CheckinToken;
use App\Models\Coach\Coach;
use App\Models\Course\Course;
use App\Models\Course\CourseBooking;
use App\Models\Course\CourseBookingSlot;
use App\Models\Course\CourseSlot;
use App\Models\Course\EquipmentItem;
use App\Models\Course\SportType;
use App\Models\Member\Card;
use App\Models\User;
use App\Services\Course\CourseBookingSlotService;
use App\Services\Course\CourseService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

class CourseManagement extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'courses';

    protected static ?string $navigationLabel = 'Kursverwaltung';

    protected static ?string $title = 'Kursverwaltung';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?int $navigationSort = 30;

    protected string $view = 'filament.pages.course-management';

    #[Locked]
    public string $activeTab = 'courses';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->can('courses.manage') || $user->coach()->exists());
    }

    public function canManageCourses(): bool
    {
        return auth()->user()?->can('courses.manage') ?? false;
    }

    public function canViewBookings(): bool
    {
        return $this->canManageCourses() || Gate::allows('viewAny', CourseBooking::class);
    }

    public function canViewCoachBillings(): bool
    {
        return static::canAccess();
    }

    public function scopeAccessibleCourses(Builder $query): Builder
    {
        if ($this->canManageCourses()) {
            return $query;
        }

        return $query->whereHas('coach', fn (Builder $coach): Builder => $coach->where('user_id', auth()->id()));
    }

    public function canAccessSlot(CourseSlot $slot): bool
    {
        return static::canAccess() && ($this->canManageCourses()
            || Course::query()
                ->whereKey($slot->course_id)
                ->whereHas('coach', fn (Builder $coach): Builder => $coach->where('user_id', auth()->id()))
                ->exists());
    }

    private function checkInSlotContext(string $actionName): CourseSlot
    {
        abort_unless(static::canAccess() && $this->activeTab === 'slots', 403);
        $action = $this->getMountedAction();
        abort_unless($action !== null && $action->getName() === $actionName, 403);
        $slot = $action->getRecord();
        abort_unless($slot instanceof CourseSlot && $this->canAccessSlot($slot), 403);
        Gate::authorize('checkin', $slot);

        return $slot;
    }

    public function checkInBookingSlot(int $bookingSlotId): void
    {
        $slot = $this->checkInSlotContext('slotDetails');
        $bookingSlot = $slot->bookingSlots()->with('booking')->findOrFail($bookingSlotId);
        $this->performCheckIn($slot, $bookingSlot);
    }

    public function scanCheckIn(string $value): void
    {
        $slot = $this->checkInSlotContext('slotCheckIn');
        $token = CheckinToken::query()
            ->active()
            ->where('token', trim($value))
            ->whereIn('tokenable_type', [User::class, Card::class])
            ->first();

        if (! $token) {
            $this->checkInError('QR-Code ungültig oder Token nicht aktiv.');

            return;
        }

        $userId = $token->tokenable_id;
        if ($token->tokenable_type === Card::class) {
            $card = Card::query()->with('member')->find($token->tokenable_id);
            if (! $card || ! $card->active || $card->revoked_at !== null || ! $card->member?->user_id) {
                $this->checkInError('Karte ist gesperrt oder keinem Benutzer zugeordnet.');

                return;
            }
            $userId = $card->member->user_id;
        }

        $bookingSlot = $slot->bookingSlots()
            ->with('booking')
            ->whereHas('booking', fn (Builder $query): Builder => $query
                ->where('user_id', $userId)
                ->whereIn('status', ['paid', 'partially_refunded']))
            ->where('status', 'booked')
            ->orderByRaw('checked_in_at IS NOT NULL')
            ->first();

        if (! $bookingSlot) {
            $this->checkInError('Keine gültige Buchung für diesen Termin.');

            return;
        }

        $this->performCheckIn($slot, $bookingSlot);
    }

    private function performCheckIn(CourseSlot $slot, CourseBookingSlot $bookingSlot): void
    {
        $slot->refresh();
        $bookingSlot->refresh()->load('booking');
        if ($slot->status !== 'active'
            || $bookingSlot->status !== 'booked'
            || ! \in_array($bookingSlot->booking->status, ['paid', 'partially_refunded'], true)) {
            $this->checkInError('Der Termin oder die Buchung ist nicht aktiv oder nicht bezahlt.');

            return;
        }

        if ($bookingSlot->checked_in_at !== null) {
            $this->checkInError('Teilnehmer wurde bereits eingecheckt.');

            return;
        }

        app(CourseBookingSlotService::class)->checkIn($bookingSlot);

        Notification::make()->title('Check-in erfolgreich')->success()->send();
    }

    private function checkInError(string $message): void
    {
        Notification::make()->title('Check-in nicht möglich')->body($message)->danger()->send();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        if (request()->query('activeTab') === 'coach-billings') {
            abort_unless($this->canViewCoachBillings(), 403);
            $this->activeTab = 'coach-billings';

            return;
        }

        if (! $this->canManageCourses() || in_array($this->defaultTableAction, ['slotCheckIn', 'slotDetails'], true)) {
            $this->activeTab = 'slots';
        }
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(in_array($this->activeTab, ['courses', 'slots', 'bookings', 'coach-billings'], true), 403);
        abort_unless($this->activeTab !== 'bookings' || $this->canViewBookings(), 403);
        abort_unless($this->activeTab !== 'coach-billings' || $this->canViewCoachBillings(), 403);
    }

    public function setActiveTab(string $tab): void
    {
        abort_unless(in_array($tab, ['courses', 'slots', 'bookings', 'coach-billings'], true), 404);
        abort_unless(static::canAccess(), 403);
        abort_unless($tab !== 'bookings' || $this->canViewBookings(), 403);
        abort_unless($tab !== 'coach-billings' || $this->canViewCoachBillings(), 403);
        $this->activeTab = $tab;
        $this->resetTable();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')
                ->label('Einstellungen')
                ->icon('heroicon-o-cog-6-tooth')
                ->url(CourseSettings::getUrl())
                ->visible(fn (): bool => $this->canManageCourses()
                    || (auth()->user()?->can('coaches.manage') && auth()->user()?->can('coaches.view'))),
        ];
    }

    public function table(Table $table): Table
    {
        if ($this->activeTab === 'slots') {
            return CourseSlotTable::configure($table, $this);
        }

        if ($this->activeTab === 'bookings') {
            return $this->configureBookingsTable($table);
        }

        if ($this->activeTab === 'coach-billings') {
            return CoachBillingTable::configure($table, $this);
        }

        abort_unless(static::canAccess(), 403);
        $query = $this->scopeAccessibleCourses(Course::query())->with('coach');
        if ($this->canManageCourses()) {
            $query->with('slots.bookedSlots');
        }

        return $table
            ->headerActions([
                Action::make('create')
                    ->label('Neuer Kurs')
                    ->icon('heroicon-o-plus')
                    ->visible(fn (): bool => $this->canManageCourses() && $this->activeTab === 'courses' && Gate::allows('create', Course::class))
                    ->schema([
                        TextInput::make('title')->label('Titel')->required()->maxLength(255),
                        Textarea::make('description')->label('Beschreibung'),
                        Select::make('booking_type')
                            ->label('Kurstyp')
                            ->options(['per_course' => 'Alle Termine ein Gesamtpreis', 'per_slot' => 'Jeder Termin ein Preis'])
                            ->default('per_slot')
                            ->required()
                            ->live(),
                        TextInput::make('price')->label('Preis')->numeric()->minValue(0)
                            ->visible(fn (Get $get): bool => $get('booking_type') === 'per_course'),
                        TextInput::make('location')->label('Ort')->required()->maxLength(255),
                        TextInput::make('address')->label('Adresse')->maxLength(500),
                        TextInput::make('capacity')->label('Kapazität')->integer()->minValue(1),
                        Select::make('coach_id')
                            ->label('Trainer')
                            ->options(fn (): array => Coach::query()->where('active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->rule(Rule::exists('coaches', 'id')->where('active', true)),
                        TextInput::make('member_discount')->label('Mitglieder Rabatt')->numeric()->minValue(0),
                        Select::make('difficulty_level')->label('Schwierigkeitsgrad')->options([
                            'beginner' => 'Anfänger',
                            'intermediate' => 'Fortgeschrittene',
                            'advanced' => 'Fortgeschrittene+',
                            'expert' => 'Experte',
                        ]),
                        CheckboxList::make('sport_types')
                            ->label('Sportarten')
                            ->options(fn (): array => SportType::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->nestedRecursiveRules([Rule::exists('sport_types', 'id')]),
                        CheckboxList::make('equipment_items')
                            ->label('Benötigte Ausrüstung')
                            ->options(fn (): array => EquipmentItem::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->nestedRecursiveRules([Rule::exists('equipment_items', 'id')]),
                        CheckboxList::make('allowed_wallet_slugs')
                            ->label('Erlaubte Wallets (optional)')
                            ->options(Account::systemWalletDefinitions())
                            ->nestedRecursiveRules([Rule::in(array_keys(Account::systemWalletDefinitions()))]),
                    ])
                    ->action(function (array $data): void {
                        abort_unless($this->canManageCourses(), 403);
                        Gate::authorize('create', Course::class);

                        DB::transaction(function () use ($data): void {
                            $course = app(CourseService::class)->createCourse($data);
                            $course->sportTypes()->sync($data['sport_types'] ?? []);
                            $course->equipmentItems()->sync($data['equipment_items'] ?? []);
                        });

                        Notification::make()->title('Kurs erstellt')->success()->send();
                    }),
                CourseSlotTable::createAction($this),
            ])
            ->query($query)
            ->columns([
                TextColumn::make('title')->label('Titel')->searchable()->sortable(),
                TextColumn::make('coach.name')->label('Trainer')->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('period')
                    ->label('Zeitraum')
                    ->options(['upcoming' => 'Zukünftige', 'past' => 'Vergangene'])
                    ->placeholder('Alle')
                    ->default('upcoming')
                    ->query(function (Builder $query, array $data): Builder {
                        $period = ($data['value'] ?? null) ?: 'all';
                        if ($period === 'all') {
                            return $query;
                        }

                        return $query->whereHas('slots', fn (Builder $slots): Builder => CourseSlotTable::filterByPeriod($slots, $period));
                    }),
                SelectFilter::make('coach_id')
                    ->label('Trainer')
                    ->visible(fn (): bool => $this->canManageCourses())
                    ->options(fn (): array => Coach::query()->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->deferFilters(false)
            ->emptyStateHeading('Keine Kurse gefunden')
            ->emptyStateDescription('Prüfe den Zeitraum im Tabellenfilter. Mit „Alle Kurse“ werden auch vergangene Kurse und Kurse ohne Termine angezeigt.')
            ->recordActions([
                ActionGroup::make([
                    Action::make('edit')
                        ->label('Bearbeiten')
                        ->visible(fn (Course $record): bool => $this->canManageCourses() && Gate::allows('update', $record))
                        ->schema([
                            TextInput::make('title')->label('Titel')->required()->maxLength(255),
                            Textarea::make('description')->label('Beschreibung'),
                            TextInput::make('address')->label('Adresse')->maxLength(500),
                            Select::make('difficulty_level')->label('Schwierigkeitsgrad')->options([
                                'beginner' => 'Anfänger', 'intermediate' => 'Fortgeschrittene',
                                'advanced' => 'Fortgeschrittene+', 'expert' => 'Experte',
                            ]),
                            CheckboxList::make('sport_types')->label('Sportarten')
                                ->options(fn (): array => SportType::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->nestedRecursiveRules([Rule::exists('sport_types', 'id')]),
                            CheckboxList::make('equipment_items')->label('Benötigte Ausrüstung')
                                ->options(fn (): array => EquipmentItem::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->nestedRecursiveRules([Rule::exists('equipment_items', 'id')]),
                            CheckboxList::make('allowed_wallet_slugs')->label('Erlaubte Wallets (optional)')
                                ->options(Account::systemWalletDefinitions())
                                ->nestedRecursiveRules([Rule::in(array_keys(Account::systemWalletDefinitions()))]),
                        ])
                        ->fillForm(fn (Course $record): array => [
                            ...$record->only(['title', 'description', 'address', 'difficulty_level', 'allowed_wallet_slugs']),
                            'sport_types' => $record->sportTypes()->pluck('sport_types.id')->all(),
                            'equipment_items' => $record->equipmentItems()->pluck('equipment_items.id')->all(),
                        ])
                        ->action(function (Course $record, array $data): void {
                            abort_unless($this->canManageCourses(), 403);
                            Gate::authorize('update', $record);
                            DB::transaction(function () use ($record, $data): void {
                                app(CourseService::class)->updateCourse($record, $data);
                                $record->sportTypes()->sync($data['sport_types'] ?? []);
                                $record->equipmentItems()->sync($data['equipment_items'] ?? []);
                            });
                            Notification::make()->title('Kurs gespeichert')->success()->send();
                        }),
                    Action::make('delete')
                        ->label('Löschen')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('Der Kurs wird endgültig gelöscht. Diese Aktion kann nicht rückgängig gemacht werden.')
                        ->visible(fn (Course $record): bool => $this->canManageCourses() && Gate::allows('delete', $record))
                        ->action(function (Course $record): void {
                            abort_unless($this->canManageCourses(), 403);
                            $record = Course::query()->with('slots.bookedSlots')->findOrFail($record->getKey());
                            Gate::authorize('delete', $record);

                            app(CourseService::class)->deleteCourse($record);
                            Notification::make()->title('Kurs gelöscht')->success()->send();
                        }),
                ]),
            ])
            ->defaultSort('title')
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->enforcePaginationPageOptions();
    }

    private function configureBookingsTable(Table $table): Table
    {
        return $table
            ->query($this->bookingsQuery())
            ->columns([
                TextColumn::make('id')->label('Buchung')->sortable()->searchable(),
                TextColumn::make('created_at')->label('Datum')->date('d.m.Y')->sortable(),
                TextColumn::make('user.name')->label('Name')->searchable()->sortable(),
                TextColumn::make('course.title')->label('Kurs')->searchable()->sortable(),
                TextColumn::make('total_price')->label('Betrag')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.').' €')
                    ->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'paid' => 'Bezahlt',
                        'pending' => 'Ausstehend',
                        'partially_refunded' => 'Teilweise erstattet',
                        'refunded' => 'Erstattet',
                        default => ucfirst(str_replace('_', ' ', $state)),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        'partially_refunded' => 'info',
                        'refunded' => 'gray',
                        default => 'gray',
                    }),

            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'pending' => 'Ausstehend',
                    'paid' => 'Bezahlt',
                    'partially_refunded' => 'Teilweise erstattet',
                    'refunded' => 'Erstattet',
                ]),
            ])
            ->deferFilters(false)
            ->recordActions([
                Action::make('bookingDetails')
                    ->label('Details')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (CourseBooking $record): string => 'Buchung '.$record->getKey())
                    ->modalWidth('5xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Schließen')
                    ->modalContent(function (CourseBooking $record) {
                        abort_unless($this->bookingsQuery()->whereKey($record->getKey())->exists(), 404);

                        return view('filament.pages.course-booking-details', [
                            'booking' => $record->load([
                                'course',
                                'user.roles',
                                'bookingSlots.slot.course',
                                'payments.refunds',
                                'refunds',
                            ]),
                        ]);
                    }),
            ])
            ->emptyStateHeading('Keine Buchungen gefunden')
            ->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->defaultSort('created_at', 'desc')
            ->enforcePaginationPageOptions();
    }

    private function bookingsQuery(): Builder
    {
        abort_unless(static::canAccess() && $this->canViewBookings(), 403);

        $user = auth()->user();
        $query = CourseBooking::query()
            ->with(['course', 'user'])
            ->withCount('bookingSlots')
            ->where(function (Builder $payments): Builder {
                return $payments
                    ->whereHas('payments', fn (Builder $payment): Builder => $payment
                        ->whereIn('status', ['pending', 'open', 'paid']))
                    ->orWhereIn('payment_status', ['pending', 'open', 'paid']);
            });

        if (! $this->canManageCourses() && ! $user->can('coursebookings.view')) {
            $query->where('user_id', $user->getKey());
        }

        return $query;
    }
}
