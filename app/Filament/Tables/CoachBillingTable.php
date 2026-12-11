<?php

namespace App\Filament\Tables;

use App\Filament\Pages\CourseManagement;
use App\Models\Coach\Coach;
use App\Models\Coach\CoachMonthlyBilling;
use App\Services\Coach\CoachBillingService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class CoachBillingTable
{
    private static function query(CourseManagement $page): Builder
    {
        abort_unless(CourseManagement::canAccess() && $page->canViewCoachBillings(), 403);

        $query = CoachMonthlyBilling::query()->with('coach');
        $coach = auth()->user()->coach;

        // The existing billing view scopes even managers with a coach profile to that profile.
        if ($coach) {
            $query->where('coach_id', $coach->id);
        }

        return $query;
    }

    public static function configure(Table $table, CourseManagement $page): Table
    {
        return $table
            ->query(self::query($page)->orderByDesc('year')->orderByDesc('month'))
            ->headerActions([
                Action::make('runCoachBilling')
                    ->label('Abrechnung starten')
                    ->icon('heroicon-o-play')
                    ->visible(fn (): bool => $page->canManageCourses())
                    ->schema([
                        TextInput::make('month')->label('Abrechnungsmonat')->type('month')
                            ->default(fn (): string => now()->subMonthNoOverflow()->format('Y-m'))
                            ->required()->rule('date_format:Y-m'),
                        Select::make('coach_id')->label('Trainer')->placeholder('Alle')->searchable()
                            ->options(fn (): array => Coach::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->rule(Rule::exists('coaches', 'id')),
                        Checkbox::make('dry_run')->label('Testlauf')
                            ->helperText('Es werden keine E-Mails versendet; Abrechnungen können dennoch gespeichert werden.'),
                    ])
                    ->action(function (array $data) use ($page): void {
                        abort_unless($page->canManageCourses(), 403);
                        $output = app(CoachBillingService::class)->runBilling(
                            $data['month'],
                            isset($data['coach_id']) ? (int) $data['coach_id'] : null,
                            (bool) ($data['dry_run'] ?? false),
                        );
                        Notification::make()->title('Abrechnung abgeschlossen')->body($output)->success()->persistent()->send();
                    }),
            ])
            ->columns([
                TextColumn::make('period')->label('Monat')
                    ->state(fn (CoachMonthlyBilling $record): string => $record->periodLabel()),
                TextColumn::make('coach.name')->label('Trainer')->searchable(),
                TextColumn::make('total_slots')->label('Termine'),
                TextColumn::make('total_compensation')->label('Gesamtauszahlung')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.').' €'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => self::statusLabel($state))
                    ->color(fn (string $state): string => match ($state) {
                        'emailed' => 'success',
                        'dry_run' => 'gray',
                        'skipped_no_email' => 'warning',
                        'email_failed' => 'danger',
                        default => 'info',
                    }),
                TextColumn::make('mail_sent_at')->label('Versendet am')->dateTime('d.m.Y H:i')->placeholder('–'),
            ])
            ->filters([
                SelectFilter::make('billing_month')->label('Monat')
                    ->options(fn (): array => self::query($page)->without('coach')->distinct()->get(['year', 'month'])
                        ->mapWithKeys(fn ($billing): array => [
                            sprintf('%04d-%02d', $billing->year, $billing->month) => $billing->periodLabel(),
                        ])->all())
                    ->query(function (Builder $query, array $data): Builder {
                        $month = $data['value'] ?? null;
                        if (! is_string($month) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
                            return $query;
                        }

                        [$year, $month] = explode('-', $month);
                        return $query->where('year', (int) $year)->where('month', (int) $month);
                    }),
                SelectFilter::make('coach_id')->label('Trainer')
                    ->visible(fn (): bool => $page->canManageCourses())
                    ->options(fn (): array => Coach::query()->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->deferFilters(false)
            ->recordActions([
                ActionGroup::make([
                Action::make('coachBillingDetails')->label('Details')
                    ->modalHeading('Trainerabrechnung')->modalWidth('5xl')
                    ->modalSubmitAction(false)->modalCancelActionLabel('Schließen')
                    ->modalContent(function (CoachMonthlyBilling $record) use ($page) {
                        $billing = self::query($page)->with('items')->findOrFail($record->getKey());
                        return view('filament.pages.coach-billing-details', ['billing' => $billing]);
                    }),
                Action::make('rerunCoachBilling')->label(fn (CoachMonthlyBilling $record): string => match ($record->status) {
                    'dry_run' => 'Produktiv berechnen',
                    'skipped_no_email' => 'E-Mail eintragen und neu berechnen',
                    'email_failed' => 'E-Mail erneut senden und neu berechnen',
                    default => 'Neu berechnen',
                })
                    ->visible(fn (): bool => $page->canManageCourses())
                    ->requiresConfirmation()
                    ->modalDescription('Die Abrechnung wird überschrieben und gegebenenfalls erneut per E-Mail versendet.')
                    ->action(function (CoachMonthlyBilling $record) use ($page): void {
                        abort_unless($page->canManageCourses(), 403);
                        $record = self::query($page)->findOrFail($record->getKey());
                        $output = app(CoachBillingService::class)->rerunBillingForce((int) $record->getKey());
                        Notification::make()->title('Abrechnung abgeschlossen')->body($output)->success()->persistent()->send();
                    }),
                Action::make('deleteCoachBilling')->label('Löschen')->color('danger')
                    ->visible(fn (): bool => $page->canManageCourses())
                    ->requiresConfirmation()
                    ->action(function (CoachMonthlyBilling $record) use ($page): void {
                        abort_unless($page->canManageCourses(), 403);
                        $record = self::query($page)->findOrFail($record->getKey());
                        app(CoachBillingService::class)->deleteBilling((int) $record->getKey());
                        Notification::make()->title('Abrechnung gelöscht')->success()->send();
                    }), 
                ])
            ])
            ->emptyStateHeading('Keine Monatsabrechnungen vorhanden')
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->enforcePaginationPageOptions();
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'emailed' => 'Per E-Mail versendet',
            'dry_run' => 'Testlauf',
            'skipped_no_email' => 'Keine E-Mail-Adresse',
            'email_failed' => 'E-Mail fehlgeschlagen',
            default => 'Erstellt',
        };
    }
}
