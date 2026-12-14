<?php

namespace App\Filament\Tables;

use App\Actions\Course\CancelCourseSlotAction;
use App\Filament\Pages\CourseManagement;
use App\Models\Coach\Coach;
use App\Models\Course\Course;
use App\Models\Course\CourseSlot;
use App\Services\Course\CourseSlotService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Filament\Actions\ActionGroup;

class CourseSlotTable
{
    public static function filterByPeriod(Builder $query, string $period): Builder
    {
        if ($period === 'all') {
            return $query;
        }

        $now = now();
        $operator = $period === 'past' ? '<' : '>';
        $timeOperator = $period === 'past' ? '<=' : '>';

        return $query->whereNotNull('start_time')
            ->where(fn (Builder $dates): Builder => $dates
                ->whereDate('date', $operator, $now->toDateString())
                ->orWhere(fn (Builder $today): Builder => $today
                    ->whereDate('date', $now->toDateString())
                    ->whereTime('start_time', $timeOperator, $now->toTimeString())));
    }

    public static function createAction(CourseManagement $page): Action
    {
        return Action::make('createSlots')
            ->label('Termine erstellen')
            ->icon('heroicon-o-plus')
            ->visible(fn (): bool => $page->canManageCourses() && $page->activeTab === 'slots'
                && self::canCreateSlots())
            ->schema([
                Select::make('course_id')->label('Kurs')->required()->searchable()
                    ->options(fn (): array => Course::query()->orderBy('title')->pluck('title', 'id')->all())
                    ->rule(Rule::exists('courses', 'id')),
                DatePicker::make('date')->label('Datum')->required(),
                TimePicker::make('start_time')->label('Beginn')->seconds(false)->required(),
                TimePicker::make('end_time')->label('Ende')->seconds(false)->required()->after('start_time'),
                TextInput::make('price')->label('Preis pro Termin')->numeric()->minValue(0),
                TextInput::make('capacity')->label('Kapazität')->integer()->minValue(1),
                TextInput::make('min_participants')->label('Mindestteilnehmer')->integer()->minValue(1)->default(1)->required(),
                Select::make('interval')->label('Wiederholung')->options([
                    'daily' => 'Täglich', 'weekly' => 'Wöchentlich',
                    'bi_weekly' => 'Alle zwei Wochen', 'monthly' => 'Monatlich',
                ])->default('weekly')->required(),
                TextInput::make('repeat')->label('Weitere Termine')->helperText('0 erstellt nur den ersten Termin.')
                    ->integer()->minValue(0)->default(0)->required(),
            ])
            ->action(function (array $data) use ($page): void {
                abort_unless($page->canManageCourses(), 403);
                $course = Course::query()->findOrFail($data['course_id']);
                Gate::authorize('create', [CourseSlot::class, $course]);

                $firstDate = Carbon::parse($data['date']);
                $slots = [];
                for ($i = 0; $i <= (int) $data['repeat']; $i++) {
                    $date = match ($data['interval']) {
                        'daily' => $firstDate->copy()->addDays($i),
                        'weekly' => $firstDate->copy()->addWeeks($i),
                        'bi_weekly' => $firstDate->copy()->addWeeks($i * 2),
                        'monthly' => $firstDate->copy()->addMonths($i),
                    };
                    $slots[] = [
                        'date' => $date->toDateString(),
                        'start_time' => $data['start_time'],
                        'end_time' => $data['end_time'],
                        'price' => $data['price'] ?? null,
                        'capacity' => $data['capacity'] ?? null,
                        'min_participants' => $data['min_participants'],
                    ];
                }

                DB::transaction(fn () => app(CourseSlotService::class)->createSlots(['slots' => $slots], $course));
                Notification::make()->title('Termine erstellt')->success()->send();
            });
    }

    private static function canCreateSlots(): bool
    {
        foreach (Course::query()->cursor() as $course) {
            if (Gate::allows('create', [CourseSlot::class, $course])) {
                return true;
            }
        }

        return false;
    }

    public static function configure(Table $table, CourseManagement $page): Table
    {
        $query = CourseSlot::query()->with(['course.coach']);
        if ($page->canManageCourses()) {
            $query->withCount('bookedSlots');
        } else {
            $query->whereHas('course', fn (Builder $course): Builder => $page->scopeAccessibleCourses($course));
        }

        return $table
            ->query($query)
            ->headerActions([
                self::createAction($page),
            ])
            ->columns([
                TextColumn::make('course.title')->label('Kurs')->searchable()->sortable(),
                TextColumn::make('date')->label('Datum')->date('d.m.Y')->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'active' ? 'Aktiv' : 'Abgesagt')
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
                TextColumn::make('booked_slots_count')->label('Buchungen')
                    ->visible(fn (): bool => $page->canManageCourses()),
            ])
            ->filters([
                SelectFilter::make('period')->label('Zeitraum')
                    ->options(['upcoming' => 'Zukünftige', 'past' => 'Vergangene'])
                    ->placeholder('Alle')
                    ->default(fn (): string => in_array($page->defaultTableAction, ['slotCheckIn', 'slotDetails'], true) ? 'all' : 'upcoming')
                    ->query(fn (Builder $query, array $data): Builder => self::filterByPeriod($query, ($data['value'] ?? null) ?: 'all')),
                SelectFilter::make('coach_id')->label('Trainer')
                    ->visible(fn (): bool => $page->canManageCourses())
                    ->options(fn (): array => Coach::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['value'] ?? null, fn (Builder $query, $coach): Builder => $query
                            ->whereHas('course', fn (Builder $course): Builder => $course->where('coach_id', $coach)))),
                SelectFilter::make('status')->label('Status')->options(['active' => 'Aktiv', 'canceled' => 'Abgesagt']),
            ])
            ->deferFilters(false)
            ->emptyStateHeading('Keine Termine gefunden')
            ->emptyStateDescription('Prüfe den Zeitraum im Tabellenfilter. Mit „Alle Termine“ werden auch vergangene Termine angezeigt.')
            ->recordActions([
                ActionGroup::make([
                Action::make('slotDetails')->label('Details')
                    ->visible(fn (CourseSlot $record): bool => $page->canAccessSlot($record)
                        && ($page->canManageCourses() || Gate::allows('checkin', $record)))
                    ->modalWidth('5xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Schließen')
                    ->modalContent(function (CourseSlot $record) use ($page) {
                        abort_unless($page->canAccessSlot($record)
                            && ($page->canManageCourses() || Gate::allows('checkin', $record)), 403);

                        return view('filament.pages.course-slot-details', [
                            'slot' => $record->load(['course.coach.compensationTiers', 'bookingSlots.booking.user', 'reminders']),
                            'canManageCourses' => $page->canManageCourses(),
                        ]);
                    }),
                Action::make('slotCheckIn')->label('Check-in')
                    ->icon('heroicon-o-qr-code')
                    ->visible(fn (CourseSlot $record): bool => $record->status === 'active'
                        && $page->canAccessSlot($record) && Gate::allows('checkin', $record))
                    ->modalHeading('Check-in per QR-Code')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Schließen')
                    ->modalContent(function (CourseSlot $record) use ($page) {
                        abort_unless($page->canAccessSlot($record), 403);
                        Gate::authorize('checkin', $record);
                        abort_unless($record->status === 'active', 409);

                        return view('filament.pages.course-slot-checkin', ['slot' => $record->load('course')]);
                    }),
                Action::make('reschedule')->label('Verschieben')
                    ->visible(fn (CourseSlot $record): bool => $page->canManageCourses()
                        && $record->start_time !== null && Gate::allows('reschedule', $record))
                    ->schema([
                        DatePicker::make('date')->label('Datum')->required(),
                        TimePicker::make('start_time')->label('Beginn')->seconds(false)->required(),
                        TimePicker::make('end_time')->label('Ende')->seconds(false)->required()->after('start_time'),
                    ])
                    ->fillForm(fn (CourseSlot $record): array => [
                        'date' => Carbon::parse($record->date)->toDateString(),
                        'start_time' => $record->start_time?->format('H:i'),
                        'end_time' => $record->end_time?->format('H:i'),
                    ])
                    ->action(function (CourseSlot $record, array $data) use ($page): void {
                        abort_unless($page->canManageCourses(), 403);
                        $record = CourseSlot::query()->findOrFail($record->getKey());
                        abort_unless($record->start_time !== null, 409);
                        Gate::authorize('reschedule', $record);
                        app(CourseSlotService::class)->rescheduleSlot([...$data, 'id' => $record->getKey()]);
                        Notification::make()->title('Termin verschoben')->success()->send();
                    }),
                Action::make('cancel')->label('Absagen')->color('danger')
                    ->visible(fn (CourseSlot $record): bool => $page->canManageCourses()
                        && $record->status === 'active' && $record->start_time !== null && Gate::allows('cancel', $record))
                    ->requiresConfirmation()
                    ->schema([Textarea::make('reason')->label('Grund')->maxLength(1000)])
                    ->action(function (CourseSlot $record, array $data) use ($page): void {
                        abort_unless($page->canManageCourses(), 403);
                        $record = CourseSlot::query()->findOrFail($record->getKey());
                        abort_unless($record->status === 'active' && $record->start_time !== null, 409);
                        Gate::authorize('cancel', $record);
                        app(CancelCourseSlotAction::class)->execute($record, $data['reason'] ?? null);
                        Notification::make()->title('Termin abgesagt')->success()->send();
                    }),
            ])
            ])
            ->defaultSort('date','desc')
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->enforcePaginationPageOptions();
    }
}
