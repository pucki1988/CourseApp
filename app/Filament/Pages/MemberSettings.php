<?php

namespace App\Filament\Pages;

use App\Models\Member\Department;
use App\Models\Member\Member;
use App\Models\Member\MemberGroup;
use App\Models\Member\MembershipType;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MemberSettings extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'member-settings';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Mitgliedereinstellungen';

    protected string $view = 'filament.pages.member-settings';

    public string $activeTab = 'departments';

    public static function canAccess(): bool
    {
        return MemberManagement::canAccess();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(in_array($this->activeTab, ['departments', 'groups', 'membership-types'], true), 403);
    }

    public function setActiveTab(string $tab): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(in_array($tab, ['departments', 'groups', 'membership-types'], true), 404);
        $this->activeTab = $tab;
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        abort_unless(static::canAccess(), 403);

        return match ($this->activeTab) {
            'departments' => $this->configureMemberCatalog($table, Department::class, 'Sparte'),
            'groups' => $this->configureMemberCatalog($table, MemberGroup::class, 'Gruppe'),
            'membership-types' => $this->configureMembershipTypes($table),
            default => abort(404),
        };
    }

    /** @param class-string<Department|MemberGroup> $modelClass */
    private function configureMemberCatalog(Table $table, string $modelClass, string $label): Table
    {
        $fields = fn (): array => [
            TextInput::make('name')->label('Name')->trim()->required()->maxLength(255)
                ->unique($modelClass, 'name', ignoreRecord: true)
                ->validationMessages([
                    'required' => 'Bitte einen Namen eingeben.',
                    'max' => 'Der Name darf höchstens 255 Zeichen lang sein.',
                    'unique' => 'Dieser Name ist bereits vergeben.',
                ]),
            ...($modelClass === Department::class
                ? [TextInput::make('blsv_id')->label('Verbands-ID')->trim()->maxLength(255)
                    ->validationMessages(['max' => 'Die Verbands-ID darf höchstens 255 Zeichen lang sein.'])]
                : []),
            Select::make('member_ids')
                ->label('Mitglieder')
                ->multiple()
                ->searchable()
                ->options(function (?Model $record) use ($modelClass): array {
                    $relation = $modelClass === Department::class ? 'departments' : 'groups';

                    return Member::query()
                        ->where(function (Builder $query) use ($record, $relation): void {
                            $query->whereNull('deceased_at');
                            if ($record !== null) {
                                $query->orWhereHas($relation, fn (Builder $related): Builder => $related->whereKey($record->getKey()));
                            }
                        })
                        ->orderBy('last_name')->orderBy('first_name')
                        ->get()
                        ->mapWithKeys(fn (Member $member): array => [
                            $member->getKey() => trim($member->first_name.' '.$member->last_name)
                                .' ('.($member->birth_date?->format('d.m.Y') ?? '-').')',
                        ])->all();
                })
                ->rules(['array'])
                ->nestedRecursiveRules([Rule::exists('members', 'id')]),
        ];

        return $table
            ->query($modelClass::query())
            ->columns([
                TextColumn::make('name')->label($label)->searchable()->sortable(),
                ...($modelClass === Department::class
                    ? [TextColumn::make('blsv_id')->label('Verbands-ID')->placeholder('-')]
                    : []),
            ])
            ->headerActions([
                Action::make('create')->label($label.' erstellen')->icon('heroicon-o-plus')
                    ->schema($fields())
                    ->action(function (array $data) use ($modelClass, $label): void {
                        abort_unless(static::canAccess(), 403);
                        DB::transaction(function () use ($modelClass, $data): void {
                            $record = $modelClass::query()->create([
                                'name' => trim($data['name']),
                                ...($modelClass === Department::class ? ['blsv_id' => filled($data['blsv_id'] ?? null) ? trim($data['blsv_id']) : null] : []),
                            ]);
                            $record->members()->sync($data['member_ids'] ?? []);
                        });
                        Notification::make()->title($label.' erstellt')->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('edit')->label('Bearbeiten')->schema($fields())
                    ->fillForm(fn (Model $record): array => [
                        ...$record->only($modelClass === Department::class ? ['name', 'blsv_id'] : ['name']),
                        'member_ids' => $record->members()->pluck('members.id')->all(),
                    ])
                    ->action(function (Model $record, array $data) use ($modelClass, $label): void {
                        abort_unless(static::canAccess(), 403);
                        DB::transaction(function () use ($record, $data, $modelClass): void {
                            $record->update([
                                'name' => trim($data['name']),
                                ...($modelClass === Department::class ? ['blsv_id' => filled($data['blsv_id'] ?? null) ? trim($data['blsv_id']) : null] : []),
                            ]);
                            $record->members()->sync($data['member_ids'] ?? []);
                        });
                        Notification::make()->title($label.' aktualisiert')->success()->send();
                    }),
            ])
            ->defaultSort('name');
    }

    private function configureMembershipTypes(Table $table): Table
    {
        $fields = fn (): array => [
            TextInput::make('name')->label('Name')->trim()->required()->maxLength(255)
                ->validationMessages([
                    'required' => 'Bitte einen Namen eingeben.',
                    'max' => 'Der Name darf höchstens 255 Zeichen lang sein.',
                ]),
            TextInput::make('slug')->label('Slug')->trim()->required()->alphaDash()->maxLength(255)
                ->unique(MembershipType::class, 'slug', ignoreRecord: true)
                ->validationMessages([
                    'required' => 'Bitte einen Slug eingeben.',
                    'alpha_dash' => 'Der Slug darf nur Buchstaben, Zahlen, Bindestriche und Unterstriche enthalten.',
                    'max' => 'Der Slug darf höchstens 255 Zeichen lang sein.',
                    'unique' => 'Dieser Slug ist bereits vergeben.',
                ]),
            TextInput::make('base_amount')->label('Betrag (€)')->numeric()->minValue(0)->maxValue(99999999.99)->required()
                ->validationMessages([
                    'required' => 'Bitte einen Betrag eingeben.',
                    'numeric' => 'Der Betrag muss eine Zahl sein.',
                    'min' => 'Der Betrag darf nicht negativ sein.',
                    'max' => 'Der Betrag ist zu hoch.',
                ]),
            Select::make('billing_mode')->label('Abrechnungsmodus')
                ->options(['recurring' => 'Wiederkehrend', 'one_time' => 'Einmalig'])
                ->default('recurring')->required()->live()
                ->validationMessages(['required' => 'Bitte einen Abrechnungsmodus auswählen.', 'in' => 'Bitte einen gültigen Abrechnungsmodus auswählen.']),
            Select::make('billing_interval')->label('Intervall')
                ->options(['monthly' => 'Monatlich', 'quarterly' => 'Vierteljährlich', 'semi_annual' => 'Halbjährlich', 'annual' => 'Jährlich'])
                ->default('monthly')
                ->validationMessages(['in' => 'Bitte ein gültiges Intervall auswählen.']),
            Textarea::make('conditions')->label('Bedingungen (JSON)')
                ->rules(['nullable', 'json'])
                ->validationMessages(['json' => 'Die Bedingungen müssen gültiges JSON sein.'])
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (filled($value) && ! is_array(json_decode($value, true))) {
                        $fail('Die Bedingungen müssen ein JSON-Objekt oder ein JSON-Array sein.');
                    }
                }),
            TextInput::make('sort_order')->label('Sortierung')->integer()->minValue(0)->maxValue(4294967295)->default(0)->required()
                ->validationMessages([
                    'required' => 'Bitte eine Sortierung eingeben.',
                    'integer' => 'Die Sortierung muss eine ganze Zahl sein.',
                    'min' => 'Die Sortierung darf nicht negativ sein.',
                    'max' => 'Die Sortierung ist zu hoch.',
                ]),
            Toggle::make('active')->label('Aktiv')->default(true),
            Toggle::make('is_club_membership')->label('Vereinsmitgliedschaft'),
        ];

        $attributes = fn (array $data): array => [
            'name' => trim($data['name']),
            'slug' => trim($data['slug']),
            'base_amount' => $data['base_amount'],
            'billing_mode' => $data['billing_mode'],
            'billing_interval' => $data['billing_mode'] === 'one_time' ? null : ($data['billing_interval'] ?? null),
            'conditions' => filled($data['conditions'] ?? null) ? json_decode($data['conditions'], true, 512, JSON_THROW_ON_ERROR) : null,
            'active' => $data['active'] ?? false,
            'is_club_membership' => $data['is_club_membership'] ?? false,
            'sort_order' => $data['sort_order'],
        ];

        return $table
            ->query(MembershipType::query())
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('slug')->label('Slug'),
                TextColumn::make('base_amount')->label('Betrag (€)'),
                TextColumn::make('billing_mode')->label('Abrechnungsmodus')
                    ->formatStateUsing(fn (string $state): string => $state === 'one_time' ? 'Einmalig' : 'Wiederkehrend'),
                TextColumn::make('billing_interval_label')->label('Intervall'),
                TextColumn::make('active')->label('Aktiv')->formatStateUsing(fn ($state): string => $state ? 'Ja' : 'Nein'),
                TextColumn::make('is_club_membership')->label('Vereinsmitgliedschaft')->formatStateUsing(fn ($state): string => $state ? 'Ja' : 'Nein'),
                TextColumn::make('sort_order')->label('Sortierung'),
            ])
            ->headerActions([
                Action::make('create')->label('Mitgliedschaftstyp erstellen')->icon('heroicon-o-plus')
                    ->schema($fields())
                    ->action(function (array $data) use ($attributes): void {
                        abort_unless(static::canAccess(), 403);
                        MembershipType::query()->create($attributes($data));
                        Notification::make()->title('Mitgliedschaftstyp erstellt')->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('edit')->label('Bearbeiten')->schema($fields())
                    ->fillForm(fn (MembershipType $record): array => [
                        ...$record->only(['name', 'slug', 'base_amount', 'billing_mode', 'billing_interval', 'active', 'is_club_membership', 'sort_order']),
                        'conditions' => $record->conditions === null ? null : json_encode($record->conditions, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ])
                    ->action(function (MembershipType $record, array $data) use ($attributes): void {
                        abort_unless(static::canAccess(), 403);
                        $record->update($attributes($data));
                        Notification::make()->title('Mitgliedschaftstyp aktualisiert')->success()->send();
                    }),
                Action::make('delete')->label('Löschen')->color('danger')->requiresConfirmation()
                    ->action(function (MembershipType $record): void {
                        abort_unless(static::canAccess(), 403);
                        DB::transaction(function () use ($record): void {
                            $type = MembershipType::query()->lockForUpdate()->findOrFail($record->getKey());
                            if ($type->memberships()->exists()) {
                                Notification::make()->title('Mitgliedschaftstyp kann nicht gelöscht werden: Er wird bereits verwendet.')->danger()->send();

                                return;
                            }
                            $type->delete();
                            Notification::make()->title('Mitgliedschaftstyp gelöscht')->success()->send();
                        });
                    }),
            ])
            ->defaultSort('sort_order');
    }
}
