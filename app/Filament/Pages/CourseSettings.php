<?php

namespace App\Filament\Pages;

use App\Models\Coach\Coach;
use App\Models\Coach\CoachCompensationTier;
use App\Models\Course\Course;
use App\Models\Course\EquipmentItem;
use App\Models\Course\SportType;
use App\Models\User;
use App\Rules\UniqueDiscountCode;
use App\Services\Coach\CoachService;
use App\Services\Course\CourseCouponService;
use BeyondCode\Vouchers\Models\Voucher;
use Binafy\LaravelDiscount\Enums\DiscountType;
use Binafy\LaravelDiscount\Models\Discount;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;


class CourseSettings extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'course-settings';

    protected static ?string $navigationLabel = 'Einstellungen';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Kurseinstellungen';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 35;

    protected string $view = 'filament.pages.course-settings';

    public string $activeTab = 'coupons';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ($user->can('courses.manage') || ($user->can('coaches.manage') && $user->can('coaches.view')));
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $requestedTab = request()->query('activeTab');

        if ($requestedTab !== null) {
            abort_unless(in_array($requestedTab, ['coupons', 'vouchers', 'coaches', 'sport-types', 'equipment'], true), 404);
            abort_unless($this->canViewTab($requestedTab), 403);
            $this->activeTab = $requestedTab;

            return;
        }

        if (! $this->canManageCourses()) {
            $this->activeTab = 'coaches';
        }
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless($this->canViewTab($this->activeTab), 403);
    }

    public function canManageCourses(): bool
    {
        return auth()->user()?->can('courses.manage') ?? false;
    }

    public function canManageCoaches(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->can('coaches.manage') && $user->can('coaches.view');
    }

    public function canViewTab(string $tab): bool
    {
        return match ($tab) {
            'coupons', 'vouchers', 'sport-types', 'equipment' => $this->canManageCourses(),
            'coaches' => $this->canManageCoaches(),
            default => false,
        };
    }

    public function setActiveTab(string $tab): void
    {
        abort_unless(in_array($tab, ['coupons', 'vouchers', 'coaches', 'sport-types', 'equipment'], true), 404);
        abort_unless($this->canViewTab($tab), 403);

        $this->activeTab = $tab;
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        abort_unless($this->canViewTab($this->activeTab), 403);

        return match ($this->activeTab) {
            'coupons' => $this->configureCouponsTable($table),
            'vouchers' => $this->configureVouchersTable($table),
            'coaches' => $this->configureCoachesTable($table),
            'sport-types' => $this->configureCatalogTable($table, SportType::class, 'Sportart'),
            'equipment' => $this->configureCatalogTable($table, EquipmentItem::class, 'Ausrüstung'),
            default => abort(404),
        };
    }

    private function configureCouponsTable(Table $table): Table
    {
        return $table
            ->query(Discount::query()
                ->whereIn('type', [
                    DiscountType::Percentage->value,
                    DiscountType::Fixed->value,
                    DiscountType::BuyXGetY->value,
                ])
                ->whereNotNull('code'))
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('code')->label('Code')->searchable()->copyable(),
                TextColumn::make('course_slots')
                    ->label('Freigeschaltete Termine')
                    ->state(fn (Discount $record): string => app(CourseCouponService::class)->slotRestrictionLabel($record)),
                TextColumn::make('type')
                    ->label('Rabatt')
                    ->state(fn (Discount $record): string => $record->type === DiscountType::BuyXGetY
                        ? ($record->conditions['buy'].' kaufen, '.$record->conditions['get'].' mit '.($record->conditions['get_discount_percentage'] ?? 100).'% Rabatt; max. '.($record->conditions['max_free_items'] ?? 'unbegrenzt').' Termine')
                        : $record->value.' '.($record->type === DiscountType::Percentage ? '%' : 'EUR')),
                TextColumn::make('used_count')
                    ->label('Einlösungen')
                    ->state(fn (Discount $record): string => $record->used_count.($record->usage_limit ? ' / '.$record->usage_limit : '')),
                TextColumn::make('is_active')->label('Status')->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktiv' : 'Inaktiv')
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                TextColumn::make('starts_at')->label('Gültig ab')->dateTime('d.m.Y H:i')->placeholder('Sofort'),
                TextColumn::make('expires_at')->label('Gültig bis')->dateTime('d.m.Y H:i')->placeholder('Unbegrenzt'),
            ])
            ->headerActions([
                Action::make('createCoupon')
                    ->label('Rabattcode erstellen')
                    ->icon('heroicon-o-plus')
                    ->visible(fn (): bool => $this->canManageCourses())
                    ->schema([
                        TextInput::make('name')->label('Name')->required()->maxLength(255),
                        TextInput::make('code')
                            ->label('Coupon-Code')
                            ->required()
                            ->maxLength(255)
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? strtoupper(trim($state)) : null)
                            ->rules([
                                'regex:/^\s*[A-Z0-9_-]+\s*$/i',
                                new UniqueDiscountCode,
                            ])
                            ->helperText('Buchstaben, Zahlen, Bindestrich und Unterstrich'),
                        Select::make('type')
                            ->label('Rabattart')
                            ->options([
                                'percentage' => 'Prozent',
                                'fixed' => 'Festbetrag in Euro',
                                'buy_x_get_y' => 'Kauf X Bekomme Y',
                            ])
                            ->default('percentage')
                            ->live()
                            ->required(),
                        TextInput::make('value')
                            ->label(fn (Get $get): string => $get('type') === 'fixed' ? 'Rabattwert in Euro' : 'Rabattwert in Prozent')
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(fn (Get $get): float => $get('type') === 'percentage' ? 100 : 99999999.99)
                            ->required(fn (Get $get): bool => $get('type') !== 'buy_x_get_y')
                            ->visible(fn (Get $get): bool => $get('type') !== 'buy_x_get_y'),
                        TextInput::make('buy')
                            ->label('Zu zahlende Termine (X)')
                            ->integer()->minValue(1)->maxValue(100000)
                            ->required(fn (Get $get): bool => $get('type') === 'buy_x_get_y')
                            ->visible(fn (Get $get): bool => $get('type') === 'buy_x_get_y'),
                        TextInput::make('get')
                            ->label('Rabattierte Termine pro Gruppe (Y)')
                            ->integer()->minValue(1)->maxValue(100000)
                            ->required(fn (Get $get): bool => $get('type') === 'buy_x_get_y')
                            ->visible(fn (Get $get): bool => $get('type') === 'buy_x_get_y'),
                        TextInput::make('get_discount_percentage')
                            ->label('Maximaler Rabatt für Termine (%)')
                            ->numeric()->minValue(0.01)->maxValue(100)
                            ->required(fn (Get $get): bool => $get('type') === 'buy_x_get_y')
                            ->visible(fn (Get $get): bool => $get('type') === 'buy_x_get_y'),
                        TextInput::make('max_free_items')
                            ->label('Maximal rabattierte Termine pro Buchung')
                            ->integer()->minValue(1)->maxValue(100000)
                            ->visible(fn (Get $get): bool => $get('type') === 'buy_x_get_y')
                            ->helperText('Leer lassen für unbegrenzt'),
                        Select::make('slot_ids')
                            ->label('Freigeschaltete Termine')
                            ->multiple()
                            ->searchable()
                            ->options(fn (): array => app(CourseCouponService::class)->slotOptions())
                            ->nestedRecursiveRules(['integer', 'distinct', Rule::exists('course_slots', 'id')])
                            ->helperText('Leer lassen, damit der Coupon für alle Termine gilt.'),
                        DateTimePicker::make('starts_at')->label('Gültig ab')->seconds(false),
                        DateTimePicker::make('expires_at')->label('Gültig bis')->seconds(false)->after('starts_at'),
                        TextInput::make('usage_limit')->label('Maximale Einlösungen insgesamt')
                            ->integer()->minValue(1)->maxValue(4294967295),
                        TextInput::make('usage_limit_per_user')->label('Maximale Einlösungen pro Benutzer')
                            ->integer()->minValue(1)->maxValue(4294967295),
                    ])
                    ->action(function (array $data): void {
                        abort_unless($this->canManageCourses(), 403);

                        Discount::query()->create([
                            'name' => $data['name'],
                            'code' => strtoupper(trim($data['code'])),
                            'type' => $data['type'],
                            'value' => $data['type'] === 'buy_x_get_y' ? 0 : $data['value'],
                            'conditions' => app(CourseCouponService::class)->withSlotRestriction($data['type'] === 'buy_x_get_y' ? array_filter([
                                'buy' => (int) $data['buy'],
                                'get' => (int) $data['get'],
                                'get_discount_percentage' => (float) $data['get_discount_percentage'],
                                'max_free_items' => filled($data['max_free_items'] ?? null) ? (int) $data['max_free_items'] : null,
                            ], fn ($value): bool => $value !== null) : null, $data['slot_ids'] ?? []),
                            'currency' => 'EUR',
                            'starts_at' => $data['starts_at'] ?? null,
                            'expires_at' => $data['expires_at'] ?? null,
                            'usage_limit' => $data['usage_limit'] ?? null,
                            'usage_limit_per_user' => $data['usage_limit_per_user'] ?? null,
                        ]);

                        Notification::make()->title('Rabattcode erstellt')->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('toggleCoupon')
                    ->label(fn (Discount $record): string => $record->is_active ? 'Deaktivieren' : 'Aktivieren')
                    ->icon(fn (Discount $record): string => $record->is_active ? 'heroicon-o-pause' : 'heroicon-o-play')
                    ->action(function (Discount $record): void {
                        abort_unless($this->canManageCourses(), 403);

                        $record->update(['is_active' => ! $record->is_active]);
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }

    private function configureVouchersTable(Table $table): Table
    {
        return $table
            ->query(Voucher::query()->with(['users.users']))
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->copyable(),
                TextColumn::make('amount')
                    ->label('Betrag')
                    ->state(fn (Voucher $record): string => '€ '.number_format(((int) $record->data->get('amount', 0)) / 100, 2, ',', '.')),
                TextColumn::make('data.order_id')->label('Bestellung')->placeholder('-')->searchable(),
                TextColumn::make('data.customer_email')->label('E-Mail')->placeholder('-')->searchable(),
                TextColumn::make('created_at')->label('Erstellt')->date('d.m.Y'),
                TextColumn::make('expires_at')->label('Gültig bis')->date('d.m.Y')->placeholder('-'),
                TextColumn::make('redeemed_by')
                    ->label('Eingelöst von')
                    ->state(fn (Voucher $record): string => $record->users->first()?->users->first()?->name
                        ?? ($record->users->isNotEmpty() ? 'Account #'.$record->users->first()->id : '-')),
                TextColumn::make('redeemed_at')
                    ->label('Eingelöst am')
                    ->state(fn (Voucher $record): ?string => $record->users->first()?->pivot?->redeemed_at
                        ? Carbon::parse($record->users->first()->pivot->redeemed_at)->format('d.m.Y H:i')
                        : null)
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')->badge()
                    ->state(fn (Voucher $record): string => $record->users->isNotEmpty()
                        ? 'Eingelöst'
                        : ($record->isExpired() ? 'Abgelaufen / Storniert' : 'Offen'))
                    ->color(fn (string $state): string => match ($state) {
                        'Eingelöst' => 'success',
                        'Offen' => 'info',
                        default => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'open' => 'Offen',
                        'redeemed' => 'Eingelöst',
                        'expired' => 'Abgelaufen / Storniert',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'redeemed' => $query->whereHas('users'),
                        'expired' => $query->whereDoesntHave('users')
                            ->whereNotNull('expires_at')->where('expires_at', '<=', now()),
                        'open' => $query->whereDoesntHave('users')
                            ->where(fn (Builder $query): Builder => $query->whereNull('expires_at')->orWhere('expires_at', '>', now())),
                        default => $query,
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }

    private function configureCoachesTable(Table $table): Table
    {
        return $table
            ->query(Coach::query()->with(['user', 'compensationTiers']))
            ->columns([
                TextColumn::make('name')->label('Trainer')->searchable()->sortable(),
                TextColumn::make('active')->label('Status')->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktiv' : 'Inaktiv')
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                TextColumn::make('user.name')->label('Zugewiesener Benutzer')->placeholder('Kein Benutzer'),
                TextColumn::make('compensation_tiers')
                    ->label('Vergütungsstufen')
                    ->state(fn (Coach $record): int => $record->compensationTiers->count()),
            ])
            ->headerActions([
                
                Action::make('createCoach')
                    ->label('Trainer erstellen')
                    ->icon('heroicon-o-plus')
                    ->visible(fn (): bool => $this->canManageCoaches() && Gate::allows('create', Course::class))
                    ->schema([
                        TextInput::make('name')->label('Name')->required()->maxLength(255),
                        Select::make('user_id')
                            ->label('User zuweisen')
                            ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()->nullable(),
                        Toggle::make('active')->label('Aktiv')->default(true),
                    ])
                    ->action(function (array $data, CoachService $service): void {
                        abort_unless($this->canManageCoaches() && Gate::allows('create', Course::class), 403);

                        $service->store($data);
                        Notification::make()->title('Trainer erstellt')->success()->send();
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                Action::make('editCoach')
                    ->label('Bearbeiten')
                    ->visible(fn (): bool => $this->canManageCoaches())
                    ->schema([
                        TextInput::make('name')->label('Name')->required()->maxLength(255),
                        Select::make('user_id')
                            ->label('User zuweisen')
                            ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()->nullable(),
                        Toggle::make('active')->label('Aktiv'),
                        Repeater::make('tiers')
                            ->label('Vergütungsmodell')
                            ->schema([
                                Hidden::make('id'),
                                TextInput::make('min_participants')->label('Minimale Teilnehmerzahl')->integer()->minValue(1)->required(),
                                TextInput::make('max_participants')->label('Maximale Teilnehmerzahl')->integer()->minValue(1)->gte('min_participants')->required(),
                                TextInput::make('compensation')->label('Vergütung (€)')->numeric()->minValue(0)->required(),
                            ])
                            ->defaultItems(0)
                            ->reorderable(false)
                            ->addActionLabel('Vergütungsstufe hinzufügen'),
                    ])
                    ->fillForm(fn (Coach $record): array => [
                        'name' => $record->name,
                        'user_id' => $record->user_id,
                        'active' => $record->active,
                        'tiers' => $record->compensationTiers->map(fn (CoachCompensationTier $tier): array => [
                            'id' => $tier->id,
                            'min_participants' => $tier->min_participants,
                            'max_participants' => $tier->max_participants,
                            'compensation' => $tier->compensation,
                        ])->all(),
                    ])
                    ->action(function (Coach $record, array $data, CoachService $service): void {
                        abort_unless($this->canManageCoaches(), 403);

                        $tiers = $data['tiers'] ?? [];
                        $tierIds = array_values(array_filter(array_map(
                            fn (array $tier): ?int => filled($tier['id'] ?? null) ? (int) $tier['id'] : null,
                            $tiers,
                        )));
                        abort_if(count($tierIds) !== count(array_unique($tierIds)), 422);

                        DB::transaction(function () use ($record, $data, $tiers, $tierIds, $service): void {
                            $service->update($record, [
                                'name' => $data['name'],
                                'user_id' => $data['user_id'] ?: null,
                                'active' => $data['active'] ?? false,
                            ]);

                            $record->compensationTiers()->whereNotIn('id', $tierIds)->delete();

                            foreach ($tiers as $sortOrder => $tierData) {
                                $tier = [
                                    'min_participants' => $tierData['min_participants'],
                                    'max_participants' => $tierData['max_participants'],
                                    'compensation' => $tierData['compensation'],
                                    'sort_order' => $sortOrder,
                                ];

                                if (filled($tierData['id'] ?? null)) {
                                    CoachCompensationTier::query()
                                        ->where('coach_id', $record->id)
                                        ->whereKey($tierData['id'])
                                        ->firstOrFail()
                                        ->update($tier);
                                } else {
                                    $record->compensationTiers()->create($tier);
                                }
                            }
                        });

                        Notification::make()->title('Trainer aktualisiert')->success()->send();
                    }),
                Action::make('deleteCoach')
                    ->label('Löschen')
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManageCoaches())
                    ->requiresConfirmation()
                    ->action(function (Coach $record, CoachService $service): void {
                        abort_unless($this->canManageCoaches(), 403);

                        $service->delete($record);
                        Notification::make()->title('Trainer gelöscht')->success()->send();
                    }),
            ])
            ])
            ->defaultSort('name')
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }

    /** @param class-string<Model> $modelClass */
    private function configureCatalogTable(Table $table, string $modelClass, string $label): Table
    {
        return $table
            ->query($modelClass::query())
            ->columns([
                TextColumn::make('name')->label($label)->searchable()->sortable(),
                TextColumn::make('description')->label('Beschreibung')->placeholder('-')->wrap(),
            ])
            ->headerActions([
                Action::make('create')
                    ->label($label.' erstellen')
                    ->icon('heroicon-o-plus')
                    ->visible(fn (): bool => Gate::allows('create', Course::class))
                    ->schema([
                        TextInput::make('name')->label('Name')->required()->maxLength(255)->unique($modelClass, 'name'),
                        Textarea::make('description')->label('Beschreibung'),
                    ])
                    ->action(function (array $data) use ($modelClass): void {
                        Gate::authorize('create', Course::class);
                        $modelClass::query()->create($data);
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                Action::make('edit')
                    ->label('Bearbeiten')
                    
                    ->visible(fn (): bool => auth()->user()?->can('courses.update') ?? false)
                    ->schema([
                        TextInput::make('name')->label('Name')->required()->maxLength(255)
                            ->unique($modelClass, 'name', ignoreRecord: true),
                        Textarea::make('description')->label('Beschreibung'),
                    ])
                    ->fillForm(fn (Model $record): array => $record->only(['name', 'description']))
                    ->action(function (Model $record, array $data): void {
                        abort_unless(auth()->user()?->can('courses.update'), 403);
                        $record->update($data);
                    }),
                Action::make('delete')
                    ->label('Löschen')
                    ->color('danger')
                    
                    ->visible(fn (): bool => auth()->user()?->can('courses.delete') ?? false)
                    ->requiresConfirmation()
                    ->action(function (Model $record): void {
                        abort_unless(auth()->user()?->can('courses.delete'), 403);
                        $record->delete();
                    }),
                ])
            ])
            ->defaultSort('name')
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }
}
