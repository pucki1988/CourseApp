<?php

use App\Filament\Pages\CourseManagement;
use App\Models\Accounting\Account;
use App\Models\Coach\Coach;
use App\Models\Course\Course;
use App\Models\Course\EquipmentItem;
use App\Models\Course\SportType;
use App\Models\Loyalty\LoyaltyAccount;
use App\Models\Member\Card;
use App\Models\Member\Member;
use App\Models\User;
use App\Services\Course\CourseService;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function courseManager(array $permissions = ['courses.manage']): User
{
    foreach (array_unique([...$permissions, 'courses.manage', 'courses.create', 'courses.update', 'courses.delete']) as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

function filamentCourse(array $attributes = []): Course
{
    return Course::create(array_merge([
        'title' => 'Yoga',
        'booking_type' => 'per_slot',
        'location' => 'Halle',
    ], $attributes));
}

it('shows courses with upcoming appointments and supports search and filters', function () {
    $this->travelTo(now()->setDate(2026, 12, 10)->setTime(10, 0));
    $manager = courseManager(['courses.manage', 'courses.update']);
    $coach = Coach::create(['name' => 'Trainer Eins', 'active' => true]);
    $otherCoach = Coach::create(['name' => 'Trainer Zwei', 'active' => true]);
    $upcoming = filamentCourse(['title' => 'Yoga', 'coach_id' => $coach->id]);
    $upcoming->slots()->create(['date' => '2026-12-10', 'start_time' => '10:01', 'status' => 'active']);
    $other = filamentCourse(['title' => 'Tanzen', 'coach_id' => $otherCoach->id]);
    $other->slots()->create(['date' => '2026-12-11', 'start_time' => '08:00', 'status' => 'active']);
    $past = filamentCourse(['title' => 'Vorbei']);
    $past->slots()->create(['date' => '2026-12-10', 'start_time' => '09:59', 'status' => 'active']);
    $canceled = filamentCourse(['title' => 'Abgesagt']);
    $canceled->slots()->create(['date' => '2026-12-11', 'start_time' => '08:00', 'status' => 'canceled']);
    $withoutSlots = filamentCourse(['title' => 'Entwurf']);

    $this->actingAs($manager)->get('/admin/courses')
        ->assertOk()
        ->assertSee('Yoga')
        ->assertSee(route('course_management.courses.show', $upcoming))
        ->assertSee(route('course_management.courses.index'))
        ->assertDontSee('Vorbei');

    Livewire::test(CourseManagement::class)
        ->assertCanSeeTableRecords([$upcoming, $other, $canceled])
        ->assertCanNotSeeTableRecords([$past, $withoutSlots])
        ->searchTable('Yoga')
        ->assertCanSeeTableRecords([$upcoming])
        ->assertCanNotSeeTableRecords([$other])
        ->searchTable('')
        ->filterTable('coach_id', $coach->id)
        ->assertCanSeeTableRecords([$upcoming])
        ->assertCanNotSeeTableRecords([$other])
        ->filterTable('coach_id', null)
        ->filterTable('period', 'past')
        ->assertCanSeeTableRecords([$past])
        ->assertCanNotSeeTableRecords([$upcoming, $other, $canceled, $withoutSlots])
        ->filterTable('period', 'all')
        ->assertCanSeeTableRecords([$upcoming, $other, $past, $canceled, $withoutSlots]);
});

it('filters past courses and appointments through the table filter', function () {
    $this->travelTo(now()->setDate(2026, 12, 10)->setTime(12, 0));
    $this->actingAs(courseManager());
    $course = filamentCourse(['title' => 'Vergangener Kurs']);
    $slot = $course->slots()->create([
        'date' => '2026-12-07', 'start_time' => '10:00', 'end_time' => '11:00',
    ]);
    $draft = filamentCourse(['title' => 'Kurs ohne Termine']);

    $this->get('/admin/courses')
        ->assertOk()
        ->assertSee('Keine Kurse gefunden')
        ->assertSee('Alle Kurse')
        ->assertDontSee('setPeriod(', false);

    Livewire::test(CourseManagement::class)
        ->assertSet('tableFilters.period.value', 'upcoming')
        ->assertCanNotSeeTableRecords([$course, $draft])
        ->filterTable('period', 'past')
        ->assertSet('tableFilters.period.value', 'past')
        ->assertCanSeeTableRecords([$course])
        ->assertCanNotSeeTableRecords([$draft])
        ->filterTable('period', 'all')
        ->assertCanSeeTableRecords([$course, $draft])
        ->removeTableFilter('period')
        ->assertCanSeeTableRecords([$course, $draft])
        ->resetTableFilters()
        ->assertCanNotSeeTableRecords([$course, $draft])
        ->call('setActiveTab', 'slots')
        ->assertCanNotSeeTableRecords([$slot])
        ->filterTable('period', 'all')
        ->assertCanSeeTableRecords([$slot])
        ->removeTableFilter('period')
        ->assertCanSeeTableRecords([$slot])
        ->resetTableFilters()
        ->assertCanNotSeeTableRecords([$slot]);
});

it('shows all records when the period select is cleared in either table', function () {
    $this->travelTo(now()->setDate(2026, 12, 10)->setTime(12, 0));
    $this->actingAs(courseManager());
    $past = filamentCourse(['title' => 'Vergangener Kurs']);
    $pastSlot = $past->slots()->create(['date' => '2026-12-07', 'start_time' => '10:00']);
    $future = filamentCourse(['title' => 'Zukünftiger Kurs']);
    $futureSlot = $future->slots()->create(['date' => '2026-12-12', 'start_time' => '10:00']);
    $draft = filamentCourse(['title' => 'Entwurf']);

    Livewire::test(CourseManagement::class)
        ->assertCanSeeTableRecords([$future])
        ->assertCanNotSeeTableRecords([$past, $draft])
        ->set('tableFilters.period.value', '')
        ->assertCanSeeTableRecords([$past, $future, $draft])
        ->filterTable('period', 'past')
        ->assertCanSeeTableRecords([$past])
        ->assertCanNotSeeTableRecords([$future, $draft])
        ->filterTable('period', null)
        ->assertCanSeeTableRecords([$past, $future, $draft])
        ->call('setActiveTab', 'slots')
        ->assertCanSeeTableRecords([$futureSlot])
        ->assertCanNotSeeTableRecords([$pastSlot])
        ->set('tableFilters.period.value', '')
        ->assertCanSeeTableRecords([$pastSlot, $futureSlot])
        ->filterTable('period', 'past')
        ->assertCanSeeTableRecords([$pastSlot])
        ->assertCanNotSeeTableRecords([$futureSlot])
        ->filterTable('period', null)
        ->assertCanSeeTableRecords([$pastSlot, $futureSlot]);
});

it('lets trainers view only their own past appointments through the table filter', function () {
    $trainer = courseManager([]);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $otherCoach = Coach::create(['name' => 'Andere', 'active' => true]);
    $own = filamentCourse(['coach_id' => $coach->id]);
    $other = filamentCourse(['coach_id' => $otherCoach->id]);
    $past = $own->slots()->create(['date' => now()->subDay()->toDateString(), 'start_time' => '12:00']);
    $foreign = $other->slots()->create(['date' => now()->subDay()->toDateString(), 'start_time' => '12:00']);

    $this->actingAs($trainer);
    Livewire::test(CourseManagement::class)
        ->assertCanNotSeeTableRecords([$past, $foreign])
        ->set('tableFilters.period.value', '')
        ->assertCanSeeTableRecords([$past])
        ->assertCanNotSeeTableRecords([$foreign])
        ->filterTable('period', 'past')
        ->assertCanSeeTableRecords([$past])
        ->assertCanNotSeeTableRecords([$foreign]);
});

it('keeps the previous course page and links to the filament view', function () {
    $this->actingAs(courseManager());
    $service = Mockery::mock(CourseService::class);
    $service->shouldReceive('listCourses')->once()->andReturn(collect());
    $this->app->instance(CourseService::class, $service);

    $this->get(route('course_management.courses.index'))
        ->assertOk()
        ->assertSee(CourseManagement::getUrl());
});

it('restricts panel and course page access to course managers', function () {
    $this->actingAs(courseManager([]))->get('/admin/courses')->assertForbidden();

    $otherManager = courseManager([]);
    Permission::findOrCreate('members.manage', 'web');
    Permission::findOrCreate('members.view', 'web');
    $otherManager->givePermissionTo(['members.manage', 'members.view']);
    $this->actingAs($otherManager)->get('/admin/courses')->assertForbidden();
});

it('creates courses with all related settings', function () {
    $this->actingAs(courseManager(['courses.manage', 'courses.create', 'courses.update']));
    $coach = Coach::create(['name' => 'Trainer', 'active' => true]);
    $sport = SportType::create(['name' => 'Yoga']);
    $equipment = EquipmentItem::create(['name' => 'Matte']);

    Livewire::test(CourseManagement::class)
        ->callAction('create', data: [
            'title' => 'Neuer Kurs',
            'description' => 'Beschreibung',
            'booking_type' => 'per_course',
            'price' => 20,
            'location' => 'Halle',
            'address' => 'Straße 1',
            'capacity' => 12,
            'coach_id' => $coach->id,
            'member_discount' => 2,
            'difficulty_level' => 'beginner',
            'sport_types' => [$sport->id],
            'equipment_items' => [$equipment->id],
            'allowed_wallet_slugs' => [Account::WALLET_SPORTS_VOUCHER],
        ])
        ->assertHasNoActionErrors();

    $course = Course::where('title', 'Neuer Kurs')->firstOrFail();
    expect($course->coach_id)->toBe($coach->id)
        ->and($course->price)->toEqual(20)
        ->and($course->allowed_wallet_slugs)->toBe([Account::WALLET_SPORTS_VOUCHER])
        ->and($course->sportTypes->modelKeys())->toBe([$sport->id])
        ->and($course->equipmentItems->modelKeys())->toBe([$equipment->id]);
});

it('shows only a trainers own appointments even when all dates are selected', function () {
    $trainer = courseManager([]);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $otherCoach = Coach::create(['name' => 'Andere', 'active' => true]);
    $own = filamentCourse(['title' => 'Eigener Kurs', 'coach_id' => $coach->id]);
    $other = filamentCourse(['title' => 'Fremder Kurs', 'coach_id' => $otherCoach->id]);
    $upcoming = $own->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00', 'end_time' => '13:00']);
    $past = $own->slots()->create(['date' => now()->subDay()->toDateString(), 'start_time' => '12:00', 'end_time' => '13:00']);
    $foreign = $other->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00', 'end_time' => '13:00']);

    $this->actingAs($trainer)->get('/admin/courses')
        ->assertOk()->assertSee('Eigener Kurs')->assertDontSee('Fremder Kurs');
    $this->get(route('course_management.coachview.trainer'))
        ->assertOk()->assertSee(CourseManagement::getUrl());
    Livewire::test(CourseManagement::class)
        ->assertSet('activeTab', 'slots')
        ->assertActionHidden('createSlots')
        ->assertCanSeeTableRecords([$upcoming])
        ->assertCanNotSeeTableRecords([$past, $foreign])
        ->filterTable('period', 'all')
        ->assertCanSeeTableRecords([$upcoming, $past])
        ->assertCanNotSeeTableRecords([$foreign])
        ->call('setActiveTab', 'courses')
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$other]);
});

it('gives managers with a trainer profile access to all appointments', function () {
    $manager = courseManager();
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $manager->id]);
    $otherCoach = Coach::create(['name' => 'Andere', 'active' => true]);
    $own = filamentCourse(['coach_id' => $coach->id]);
    $other = filamentCourse(['coach_id' => $otherCoach->id]);
    $ownSlot = $own->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);
    $otherSlot = $other->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);

    $this->actingAs($manager);
    Livewire::test(CourseManagement::class)
        ->assertSet('activeTab', 'courses')
        ->assertCanSeeTableRecords([$own, $other])
        ->call('setActiveTab', 'slots')
        ->assertCanSeeTableRecords([$ownSlot, $otherSlot]);
});

it('keeps trainers courses restricted across filters and hides management actions', function () {
    $trainer = courseManager(['courses.update', 'courses.delete', 'courses.create']);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $otherCoach = Coach::create(['name' => 'Andere', 'active' => true]);
    $own = filamentCourse(['title' => 'Mein aktueller Kurs', 'coach_id' => $coach->id]);
    $past = filamentCourse(['title' => 'Mein früherer Kurs', 'coach_id' => $coach->id]);
    $draft = filamentCourse(['title' => 'Mein Entwurf', 'coach_id' => $coach->id]);
    $foreign = filamentCourse(['title' => 'Fremder Kurs', 'coach_id' => $otherCoach->id]);
    $unassigned = filamentCourse(['title' => 'Ohne Trainer']);
    $own->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);
    $past->slots()->create(['date' => now()->subDay()->toDateString(), 'start_time' => '12:00']);
    $foreign->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);
    $unassigned->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);

    $this->actingAs($trainer);
    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'courses')
        ->assertTableFilterHidden('coach_id')
        ->assertActionHidden('create')
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$past, $draft, $foreign, $unassigned])
        ->assertTableActionHidden('edit', $own)
        ->assertTableActionHidden('details', $own)
        ->assertTableActionHidden('delete', $own)
        ->filterTable('period', 'past')
        ->assertCanSeeTableRecords([$past])
        ->assertCanNotSeeTableRecords([$own, $foreign, $unassigned])
        ->removeTableFilter('period')
        ->assertCanSeeTableRecords([$own, $past, $draft])
        ->assertCanNotSeeTableRecords([$foreign, $unassigned])
        ->searchTable('Fremder')
        ->assertCanNotSeeTableRecords([$foreign]);
});

it('filters appointments by time, status and trainer without losing history', function () {
    $this->travelTo(now()->setDate(2026, 12, 10)->setTime(10, 0));
    $this->actingAs(courseManager());
    $coach = Coach::create(['name' => 'Trainer', 'active' => true]);
    $otherCoach = Coach::create(['name' => 'Andere', 'active' => true]);
    $course = filamentCourse(['coach_id' => $coach->id]);
    $otherCourse = filamentCourse(['coach_id' => $otherCoach->id]);
    $past = $course->slots()->create(['date' => '2026-12-10', 'start_time' => '09:59']);
    $boundary = $course->slots()->create(['date' => '2026-12-10', 'start_time' => '10:00']);
    $future = $course->slots()->create(['date' => '2026-12-10', 'start_time' => '10:01']);
    $canceled = $course->slots()->create(['date' => '2026-12-11', 'start_time' => '10:00', 'status' => 'canceled']);
    $other = $otherCourse->slots()->create(['date' => '2026-12-11', 'start_time' => '10:00']);
    $noTime = $course->slots()->create(['date' => '2026-12-12']);

    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'slots')
        ->assertCanSeeTableRecords([$future, $canceled, $other])
        ->assertCanNotSeeTableRecords([$past, $boundary, $noTime])
        ->filterTable('coach_id', $coach->id)
        ->assertCanNotSeeTableRecords([$other])
        ->filterTable('status', 'canceled')
        ->assertCanSeeTableRecords([$canceled])
        ->assertCanNotSeeTableRecords([$future])
        ->filterTable('status', null)
        ->filterTable('period', 'past')
        ->assertCanSeeTableRecords([$past, $boundary])
        ->assertCanNotSeeTableRecords([$future, $other])
        ->filterTable('period', 'all')
        ->assertCanSeeTableRecords([$past, $boundary, $future, $canceled, $noTime]);
});

it('creates recurring appointments for a course and creates their reminders', function () {
    $manager = courseManager();
    $manager->assignRole(Role::findOrCreate('manager', 'web'));
    $course = filamentCourse();
    $this->actingAs($manager);
    $date = now()->addDays(10)->startOfDay();

    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'slots')
        ->callAction('createSlots', data: [
            'course_id' => $course->id,
            'date' => $date->toDateString(),
            'start_time' => '12:00',
            'end_time' => '13:00',
            'price' => 10,
            'capacity' => 12,
            'min_participants' => 2,
            'interval' => 'weekly',
            'repeat' => 2,
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Termine erstellt');

    expect($course->slots()->count())->toBe(3)
        ->and($course->slots()->get()->map(fn ($slot) => $slot->date->toDateString())->all())
        ->toBe([$date->toDateString(), $date->copy()->addWeek()->toDateString(), $date->copy()->addWeeks(2)->toDateString()])
        ->and($course->slots()->first()->reminders()->count())->toBe(2);
});

it('prevents trainers from reaching management actions for their own or other appointments', function () {
    $trainer = courseManager([]);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $own = filamentCourse(['coach_id' => $coach->id]);
    $other = filamentCourse();
    $slot = $own->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);
    $foreign = $other->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);

    $this->actingAs($trainer);
    Livewire::test(CourseManagement::class)
        ->assertTableActionHidden('slotDetails', $slot)
        ->assertTableActionHidden('reschedule', $slot)
        ->assertTableActionHidden('cancel', $slot)
        ->assertCanNotSeeTableRecords([$foreign]);

    expect($slot->fresh()->status)->toBe('active')
        ->and($foreign->fresh()->status)->toBe('active');
});

it('shows appointment bookings, reminders and settlement in filament', function () {
    $this->actingAs(courseManager());
    $course = filamentCourse();
    $slot = $course->slots()->create([
        'date' => now()->addDay()->toDateString(),
        'start_time' => '12:00', 'end_time' => '13:00', 'capacity' => 10,
    ]);
    $participant = User::factory()->create(['name' => 'Teilnehmerin']);
    $booking = $course->bookings()->create([
        'user_id' => $participant->id, 'total_price' => 10, 'booking_type' => 'per_slot',
    ]);
    $slot->bookingSlots()->create(['course_booking_id' => $booking->id, 'price' => 10, 'status' => 'booked']);
    $slot->reminders()->create(['type' => 'info', 'minutes_before' => 120]);

    $component = Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'slots')
        ->mountTableAction('slotDetails', $slot);

    $content = $component->instance()->getMountedAction()->getModalContent()->render();
    expect($content)->toContain(
        'class="detail-layout"',
        'detail-layout__summary',
        'Yoga',
        'Auslastung &amp; Abrechnung',
        'Teilnehmerin',
        'Gebucht',
        'Termin-Erinnerung',
        '120 Minuten vorher',
        '9,50',
        '1 / 10',
    );
});

it('shows bookings without offering check-in in booking details', function () {
    $this->actingAs(courseManager(['courses.manage', 'courseslots.checkin']));
    $course = filamentCourse();
    $slot = $course->slots()->create([
        'date' => now()->addDay()->toDateString(),
        'start_time' => '12:00',
        'end_time' => '13:00',
        'capacity' => 10,
    ]);
    $participant = User::factory()->create(['name' => 'Buchungsteilnehmer']);
    $booking = $course->bookings()->create([
        'user_id' => $participant->id,
        'total_price' => 10,
        'booking_type' => 'per_slot',
        'status' => 'paid',
        'payment_status' => 'paid',
        'redeemed_points' => 25,
        'points_restored' => false,
        'coupon_code' => 'FILAMENT25',
        'coupon_discount' => 2.5,
        'coupon_usage_id' => 42,
    ]);
    $bookingSlot = $slot->bookingSlots()->create([
        'course_booking_id' => $booking->id,
        'price' => 10,
        'status' => 'booked',
    ]);
    $payment = $booking->payments()->create([
        'amount' => 10,
        'method' => 'ideal',
        'provider' => 'mollie',
        'provider_payment_id' => 'tr_test_123',
        'reference' => 'Kursbuchung '.$booking->id,
        'status' => 'paid',
        'paid_at' => now(),
    ]);
    $payment->refunds()->create([
        'amount' => 2,
        'currency' => 'EUR',
        'status' => 'refunded',
        'provider_refund_id' => 're_test_123',
        'completed_at' => now(),
    ]);
    $payment->refunds()->create([
        'amount' => 1,
        'currency' => 'EUR',
        'status' => 'pending',
        'provider_refund_id' => 're_pending_123',
    ]);
    $booking->refunds()->create([
        'amount' => 2,
        'reason' => 'Termin abgesagt',
        'status' => 'completed',
        'refunded_at' => now(),
    ]);
    $unpaidParticipant = User::factory()->create(['name' => 'Unbezahlte Buchung']);
    $unpaidBooking = $course->bookings()->create([
        'user_id' => $unpaidParticipant->id,
        'total_price' => 10,
        'booking_type' => 'per_slot',
        'status' => 'pending',
        'payment_status' => 'open',
    ]);
    $unpaidBookingSlot = $slot->bookingSlots()->create([
        'course_booking_id' => $unpaidBooking->id,
        'price' => 10,
        'status' => 'booked',
    ]);

    $component = Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'bookings')
        ->assertCanSeeTableRecords([$booking, $unpaidBooking])
        ->filterTable('status', 'paid')
        ->assertCanSeeTableRecords([$booking])
        ->assertCanNotSeeTableRecords([$unpaidBooking])
        ->filterTable('status', null)
        ->searchTable('Buchungsteilnehmer')
        ->assertCanSeeTableRecords([$booking])
        ->assertCanNotSeeTableRecords([$unpaidBooking])
        ->searchTable('')
        ->mountTableAction('bookingDetails', $booking);
    $content = $component->instance()->getMountedAction()->getModalContent()->render();
    expect($component->instance()->getMountedAction()->getModalWidth())->toBe('5xl');

    expect($content)->toContain(
        'Buchungsteilnehmer',
        'detail-layout__summary',
        'detail-layout__pair',
        'Gebuchte Termine',
        '12:00',
        'Zahlungen',
        'mollie',
        'ideal',
        'tr_test_123',
        'Rückerstattungen',
        're_test_123',
        're_pending_123',
        'Buchungserstattungen',
        'Termin abgesagt',
        'Treuepunkte eingelöst',
        '25',
        'FILAMENT25',
        '2,50 €',
        'Coupon-Verwendung',
        '8,00 €',
    );

    expect($content)->not->toContain('wire:click="checkInBookingSlot');
    $component->call('checkInBookingSlot', $bookingSlot->id)->assertForbidden();
});

function checkInFixture(array $courseAttributes = [], string $bookingStatus = 'paid'): array
{
    $account = LoyaltyAccount::create(['type' => 'user']);
    $participant = User::factory()->create(['loyalty_account_id' => $account->id]);
    $course = filamentCourse($courseAttributes);
    $slot = $course->slots()->create([
        'date' => now()->addDay()->toDateString(),
        'start_time' => '12:00',
        'end_time' => '13:00',
        'status' => 'active',
    ]);
    $booking = $course->bookings()->create([
        'user_id' => $participant->id,
        'total_price' => 10,
        'booking_type' => 'per_slot',
        'status' => $bookingStatus,
    ]);
    $bookingSlot = $slot->bookingSlots()->create([
        'course_booking_id' => $booking->id,
        'price' => 10,
        'status' => 'booked',
    ]);

    return [$slot, $bookingSlot, $participant, $account, $booking];
}

it('checks in manually only from the matching appointment details and awards points once', function () {
    $this->actingAs(courseManager(['courses.manage', 'courseslots.checkin']));
    [$slot, $bookingSlot, , $account] = checkInFixture();
    [, $otherBookingSlot] = checkInFixture();

    $component = Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'slots')
        ->mountTableAction('slotDetails', $slot);
    expect($component->instance()->getMountedAction()->getModalContent()->render())
        ->toContain('wire:click="checkInBookingSlot('.$bookingSlot->id.')"');
    $component->call('checkInBookingSlot', $otherBookingSlot->id)->assertNotFound();

    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'slots')
        ->mountTableAction('slotDetails', $slot)
        ->call('checkInBookingSlot', $bookingSlot->id)
        ->assertNotified('Check-in erfolgreich')
        ->call('checkInBookingSlot', $bookingSlot->id)
        ->assertNotified('Check-in nicht möglich');

    expect($bookingSlot->fresh()->checked_in_at)->not->toBeNull()
        ->and($account->transactions()->count())->toBe(1)
        ->and((int) $account->balance())->toBe(1)
        ->and($otherBookingSlot->fresh()->checked_in_at)->toBeNull();
});

it('scans active user and card tokens only for the selected appointment', function () {
    $this->actingAs(courseManager(['courses.manage', 'courseslots.checkin']));
    [$slot, $bookingSlot, $participant, $account] = checkInFixture();
    [$otherSlot, , $otherUser] = checkInFixture();
    $member = Member::create([
        'user_id' => $participant->id, 'first_name' => 'Test', 'last_name' => 'Person',
        'birth_date' => '1990-01-01', 'entry_date' => '2020-01-01', 'external_id' => 'CHECKIN-1',
        'city' => 'Berlin', 'zip_code' => '10115', 'street' => 'Teststrasse 1', 'gender' => 'female',
    ]);
    $card = Card::create(['member_id' => $member->id, 'active' => true]);
    $component = Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'slots')
        ->assertTableActionVisible('slotCheckIn', $slot)
        ->mountTableAction('slotCheckIn', $slot);
    expect($component->instance()->getMountedAction()->getModalContent()->render())
        ->toContain('course-slot-qr-reader-'.$slot->id, 'scanCheckIn', 'Kamerazugriff');

    $component->call('scanCheckIn', 'invalid')->assertNotified('Check-in nicht möglich')
        ->call('scanCheckIn', $otherUser->checkinToken->token)->assertNotified('Check-in nicht möglich');
    expect($bookingSlot->fresh()->checked_in_at)->toBeNull();

    $card->revoke();
    $component->call('scanCheckIn', $card->checkinToken->token)->assertNotified('Check-in nicht möglich');
    $card->update(['active' => true, 'revoked_at' => null]);
    $card->checkinToken->revoke();
    $component->call('scanCheckIn', $card->checkinToken->token)->assertNotified('Check-in nicht möglich');
    $participant->checkinToken->revoke();
    $component->call('scanCheckIn', $participant->checkinToken->token)->assertNotified('Check-in nicht möglich');
    expect($bookingSlot->fresh()->checked_in_at)->toBeNull();

    $activeToken = $participant->issueCheckinToken()->token;
    $component->call('scanCheckIn', $activeToken)->assertNotified('Check-in erfolgreich')
        ->call('scanCheckIn', $activeToken)->assertNotified('Check-in nicht möglich');
    expect($account->transactions()->count())->toBe(1)
        ->and($otherSlot->bookingSlots()->first()->checked_in_at)->toBeNull();

    [$cardSlot, $cardBooking, $cardUser, $cardAccount] = checkInFixture();
    $cardMember = Member::create([
        'user_id' => $cardUser->id, 'first_name' => 'Karte', 'last_name' => 'Test',
        'birth_date' => '1990-01-01', 'entry_date' => '2020-01-01', 'external_id' => 'CHECKIN-2',
        'city' => 'Berlin', 'zip_code' => '10115', 'street' => 'Teststrasse 1', 'gender' => 'female',
    ]);
    $activeCard = Card::create(['member_id' => $cardMember->id, 'active' => true]);
    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'slots')
        ->mountTableAction('slotCheckIn', $cardSlot)
        ->call('scanCheckIn', $activeCard->checkinToken->token)
        ->assertNotified('Check-in erfolgreich');
    expect($cardBooking->fresh()->checked_in_at)->not->toBeNull()
        ->and($cardAccount->transactions()->count())->toBe(1);
});

it('rejects invalid check-in states and unauthorized appointment access', function () {
    $trainer = courseManager(['courseslots.checkin']);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    [$slot, $bookingSlot, $participant, $account, $booking] = checkInFixture(['coach_id' => $coach->id], 'pending');
    [$foreignSlot] = checkInFixture();
    $this->actingAs($trainer);

    $component = Livewire::test(CourseManagement::class)
        ->assertCanNotSeeTableRecords([$foreignSlot])
        ->assertTableActionVisible('slotDetails', $slot)
        ->assertTableActionVisible('slotCheckIn', $slot)
        ->mountTableAction('slotDetails', $slot);
    $content = $component->instance()->getMountedAction()->getModalContent()->render();
    expect($content)->toContain('Teilnahme')->not->toContain('Umsatz', 'Trainervergütung');
    $component->call('checkInBookingSlot', $bookingSlot->id)->assertNotified('Check-in nicht möglich');

    $booking->update(['status' => 'paid']);
    $bookingSlot->update(['status' => 'canceled']);
    Livewire::test(CourseManagement::class)
        ->mountTableAction('slotCheckIn', $slot)
        ->call('scanCheckIn', $participant->checkinToken->token)
        ->assertNotified('Check-in nicht möglich');
    $bookingSlot->update(['status' => 'booked']);
    $slot->update(['status' => 'canceled']);
    Livewire::test(CourseManagement::class)
        ->mountTableAction('slotDetails', $slot)
        ->call('checkInBookingSlot', $bookingSlot->id)
        ->assertNotified('Check-in nicht möglich');
    expect($account->transactions()->count())->toBe(0);

    $slot->update(['status' => 'active']);
    $booking->update(['status' => 'partially_refunded']);
    Livewire::test(CourseManagement::class)
        ->mountTableAction('slotCheckIn', $slot)
        ->call('scanCheckIn', $participant->checkinToken->token)
        ->assertNotified('Check-in erfolgreich');
    expect($account->transactions()->count())->toBe(1);

    $trainer->revokePermissionTo('courseslots.checkin');
    Livewire::test(CourseManagement::class)->assertTableActionHidden('slotDetails', $slot);
    Livewire::test(CourseManagement::class)->call('scanCheckIn', $participant->checkinToken->token)->assertForbidden();
});

it('limits the booking tab to the authenticated users own bookings', function () {
    $trainer = courseManager([]);
    Permission::findOrCreate('coursebookings.view.own', 'web');
    $trainer->givePermissionTo('coursebookings.view.own');
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $ownCourse = filamentCourse(['title' => 'Eigener Kurs', 'coach_id' => $coach->id]);
    $otherCourse = filamentCourse(['title' => 'Fremder Kurs']);
    $ownSlot = $ownCourse->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);
    $otherSlot = $otherCourse->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);
    $otherParticipant = User::factory()->create();
    $booking = $ownCourse->bookings()->create([
        'user_id' => $trainer->id,
        'total_price' => 10,
        'booking_type' => 'per_slot',
        'status' => 'paid',
        'payment_status' => 'paid',
    ]);
    $ownSlot->bookingSlots()->create([
        'course_booking_id' => $booking->id,
        'price' => 10,
        'status' => 'booked',
    ]);
    $otherBooking = $otherCourse->bookings()->create([
        'user_id' => $otherParticipant->id,
        'total_price' => 10,
        'booking_type' => 'per_slot',
        'status' => 'paid',
        'payment_status' => 'paid',
    ]);
    $otherSlot->bookingSlots()->create([
        'course_booking_id' => $otherBooking->id,
        'price' => 10,
        'status' => 'booked',
    ]);

    $this->actingAs($trainer);

    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'bookings')
        ->assertCanSeeTableRecords([$booking])
        ->assertCanNotSeeTableRecords([$otherBooking]);
});

it('edits course data in filament', function () {
    $this->actingAs(courseManager(['courses.manage', 'courses.update']));
    $course = filamentCourse();
    $course->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);
    $sport = SportType::create(['name' => 'Pilates']);

    Livewire::test(CourseManagement::class)
        ->callTableAction('edit', $course, data: [
            'title' => 'Aktualisiert',
            'description' => 'Neu',
            'address' => 'Adresse',
            'sport_types' => [$sport->id],
            'equipment_items' => [],
            'allowed_wallet_slugs' => [],
        ])->assertHasNoActionErrors()->assertNotified('Kurs gespeichert');

    expect($course->fresh()->title)->toBe('Aktualisiert')
        ->and($course->fresh()->sportTypes->modelKeys())->toBe([$sport->id]);
});

it('reschedules and cancels authorized appointments', function () {
    $manager = courseManager(['courses.manage', 'courseslots.reschedule', 'courseslots.cancel']);
    $this->actingAs($manager);
    $course = filamentCourse();
    $slot = $course->slots()->create([
        'date' => now()->addDays(4)->toDateString(),
        'start_time' => '12:00', 'end_time' => '13:00', 'min_participants' => 1,
    ]);
    $newDate = now()->addDays(5)->toDateString();

    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'slots')
        ->callTableAction('reschedule', $slot, data: [
            'date' => $newDate, 'start_time' => '14:00', 'end_time' => '15:00',
        ])->assertHasNoActionErrors()->assertNotified('Termin verschoben')
        ->callTableAction('cancel', $slot, data: ['reason' => 'Ausfall'])
        ->assertHasNoActionErrors()->assertNotified('Termin abgesagt');

    expect($slot->fresh()->date->toDateString())->toBe($newDate)
        ->and($slot->fresh()->status)->toBe('canceled');
});

it('validates creation and hides actions without permissions', function () {
    $manager = courseManager();
    $this->actingAs($manager);
    $course = filamentCourse();
    $course->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);

    Livewire::test(CourseManagement::class)
        ->assertActionHidden('create')
        ->assertTableActionHidden('details', $course)
        ->assertTableActionHidden('delete', $course);

    $manager->givePermissionTo('courses.create');
    Livewire::test(CourseManagement::class)
        ->callAction('create', data: ['title' => '', 'location' => '', 'booking_type' => 'per_slot'])
        ->assertHasActionErrors(['title' => 'required', 'location' => 'required']);

    expect(Course::count())->toBe(1);
});

it('allows creation without update access and makes drafts available under all courses', function () {
    $this->actingAs(courseManager(['courses.manage', 'courses.create']));

    Livewire::test(CourseManagement::class)
        ->callAction('create', data: [
            'title' => 'Entwurf',
            'booking_type' => 'per_slot',
            'location' => 'Halle',
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Kurs erstellt');

    $course = Course::where('title', 'Entwurf')->firstOrFail();
    Livewire::test(CourseManagement::class)
        ->assertCanNotSeeTableRecords([$course])
        ->filterTable('period', 'all')
        ->assertCanSeeTableRecords([$course])
        ->assertTableActionHidden('details', $course);
});

it('rejects invalid related settings when creating a course', function () {
    $this->actingAs(courseManager(['courses.manage', 'courses.create']));

    Livewire::test(CourseManagement::class)
        ->callAction('create', data: [
            'title' => 'Ungültig',
            'booking_type' => 'per_slot',
            'location' => 'Halle',
            'sport_types' => [999999],
            'equipment_items' => [999999],
            'allowed_wallet_slugs' => ['unknown'],
        ])
        ->assertHasActionErrors();

    $this->assertDatabaseMissing('courses', ['title' => 'Ungültig']);
});

it('rechecks course access when a livewire request is made', function () {
    $manager = courseManager(['courses.manage', 'courses.create']);
    $this->actingAs($manager);
    $component = Livewire::test(CourseManagement::class);
    $manager->revokePermissionTo('courses.manage');

    $component->call('$refresh')->assertForbidden();
});

it('allows authorized deletion but protects courses with booked slots', function () {
    $this->actingAs(courseManager(['courses.manage', 'courses.delete']));
    $deletable = filamentCourse(['title' => 'Löschbar']);
    $deletable->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);
    $booked = filamentCourse(['title' => 'Gebucht']);
    $slot = $booked->slots()->create(['date' => now()->addDay()->toDateString(), 'start_time' => '12:00']);
    $booking = $booked->bookings()->create(['total_price' => 0, 'booking_type' => 'per_slot']);
    $slot->bookingSlots()->create(['course_booking_id' => $booking->id, 'price' => 0, 'status' => 'booked']);

    Livewire::test(CourseManagement::class)
        ->assertTableActionHidden('delete', $booked)
        ->assertTableActionVisible('delete', $deletable)
        ->callTableAction('delete', $deletable)
        ->assertNotified('Kurs gelöscht');

    $this->assertDatabaseMissing('courses', ['id' => $deletable->id]);
    $this->assertDatabaseHas('courses', ['id' => $booked->id]);
});
