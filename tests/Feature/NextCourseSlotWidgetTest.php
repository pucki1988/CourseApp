<?php

use App\Filament\Pages\CourseManagement;
use App\Filament\Widgets\NextCourseSlot;
use App\Models\Coach\Coach;
use App\Models\Course\Course;
use App\Models\Loyalty\LoyaltyAccount;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function widgetUser(array $permissions = []): User
{
    $user = User::factory()->create();
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
        $user->givePermissionTo($permission);
    }

    return $user;
}

function widgetCourse(string $title, ?Coach $coach = null): Course
{
    return Course::create([
        'title' => $title,
        'booking_type' => 'per_slot',
        'location' => 'Halle',
        'coach_id' => $coach?->id,
    ]);
}

it('shows the general next appointment for seeded course management roles', function (string $role) {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->create();
    $user->assignRole($role);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $user->id]);
    widgetCourse('Eigener Kurs', $coach)->slots()->create([
        'date' => now()->addDays(2)->toDateString(), 'start_time' => '12:00',
    ]);
    widgetCourse('Nächster Kurs')->slots()->create([
        'date' => now()->addDay()->toDateString(), 'start_time' => '12:00',
    ]);

    $this->actingAs($user);
    Livewire::test(NextCourseSlot::class)->assertSee('Nächster Kurs')->assertDontSee('Eigener Kurs')
        ->assertSee('tableAction=slotCheckIn', false)->assertSee('Termindetails');
})->with(['course_manager', 'admin', 'manager']);

it('shows only the next assigned appointment to a trainer and the general one to a course manager', function () {
    $this->travelTo(now()->setDate(2026, 12, 14)->setTime(10, 0));
    $trainer = widgetUser(['courseslots.checkin']);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $own = widgetCourse('Eigener Kurs', $coach);
    $own->slots()->create(['date' => '2026-12-14', 'start_time' => '11:00', 'end_time' => '12:00']);
    widgetCourse('Fremder Kurs')->slots()->create(['date' => '2026-12-14', 'start_time' => '10:30']);

    $this->actingAs($trainer);
    Livewire::test(NextCourseSlot::class)->assertSee('Eigener Kurs')->assertDontSee('Fremder Kurs')
        ->assertSee('Datum')->assertSee('14.12.2026')->assertSee('Uhrzeit')
        ->assertSee('11:00 Uhr')->assertSee('12:00 Uhr')
        ->assertSee('tableAction=slotCheckIn', false)->assertSee('Termindetails');
    $this->get('/admin')->assertOk()->assertSeeLivewire(NextCourseSlot::class);

    Permission::findOrCreate('courses.manage', 'web');
    $trainer->givePermissionTo('courses.manage');
    Livewire::test(NextCourseSlot::class)->assertSee('Fremder Kurs')->assertDontSee('Eigener Kurs');
});

it('shows booked attendance and capacity to managers and assigned trainers', function () {
    $trainer = widgetUser(['courseslots.checkin']);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $course = widgetCourse('Kurs mit Auslastung', $coach);
    $slot = $course->slots()->create([
        'date' => now()->addDay()->toDateString(), 'start_time' => '12:00', 'capacity' => 12,
    ]);

    foreach (['booked', 'booked', 'refunded', 'canceled', 'refund_failed'] as $status) {
        $booking = $course->bookings()->create([
            'user_id' => User::factory()->create()->id, 'total_price' => 10, 'booking_type' => 'per_slot',
        ]);
        $slot->bookingSlots()->create(['course_booking_id' => $booking->id, 'price' => 10, 'status' => $status]);
    }

    foreach ([$trainer, widgetUser(['courses.manage'])] as $user) {
        $this->actingAs($user);
        Livewire::test(NextCourseSlot::class)->assertSee('Auslastung')->assertSee('2 / 12');
    }

    $slot->update(['capacity' => null]);
    $slot->bookedSlots()->update(['status' => 'canceled']);
    Livewire::test(NextCourseSlot::class)->assertSee('0 / –');
});

it('only lists booked and refunded appointments in appointment details', function () {
    $trainer = widgetUser(['courseslots.checkin']);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $course = widgetCourse('Kurs mit Buchungen', $coach);
    $slot = $course->slots()->create([
        'date' => now()->addDay()->toDateString(), 'start_time' => '12:00', 'capacity' => 10,
    ]);

    foreach ([
        'booked' => 'Gebuchte Person',
        'refunded' => 'Erstattete Person',
        'canceled' => 'Stornierte Person',
        'refund_failed' => 'Fehlgeschlagene Person',
    ] as $status => $name) {
        $booking = $course->bookings()->create([
            'user_id' => User::factory()->create(['name' => $name])->id,
            'total_price' => 10, 'booking_type' => 'per_slot', 'status' => 'paid',
        ]);
        $slot->bookingSlots()->create(['course_booking_id' => $booking->id, 'price' => 10, 'status' => $status]);
    }

    foreach ([$trainer, widgetUser(['courses.manage'])] as $user) {
        $this->actingAs($user);
        $component = Livewire::test(CourseManagement::class)
            ->call('setActiveTab', 'slots')
            ->mountTableAction('slotDetails', $slot);
        $content = $component->instance()->getMountedAction()->getModalContent()->render();
        expect($content)->toContain('Gebuchte Person', 'Erstattete Person', '1 / 10')
            ->not->toContain('Stornierte Person', 'Fehlgeschlagene Person');
    }

    $slot->load(['course.coach.compensationTiers', 'bookingSlots.booking.user', 'reminders']);
    $slot->bookingSlots->firstWhere('status', 'canceled')->status = 'pending';
    expect(view('filament.pages.course-slot-details', ['slot' => $slot, 'canManageCourses' => true])->render())
        ->not->toContain('Stornierte Person');

    $slot->bookingSlots()->whereIn('status', ['booked', 'refunded'])->update(['status' => 'canceled']);
    $component = Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'slots')
        ->mountTableAction('slotDetails', $slot);
    expect($component->instance()->getMountedAction()->getModalContent()->render())
        ->toContain('Keine Buchungen vorhanden.');
});

it('selects active upcoming or running appointments and handles time boundaries', function () {
    $this->travelTo(now()->setDate(2026, 12, 14)->setTime(10, 0));
    $this->actingAs(widgetUser(['courses.manage']));
    widgetCourse('Abgesagt')->slots()->create(['date' => '2026-12-14', 'start_time' => '09:00', 'end_time' => '11:00', 'status' => 'canceled']);
    widgetCourse('Ohne Beginn')->slots()->create(['date' => '2026-12-14', 'start_time' => null, 'end_time' => '11:00']);
    widgetCourse('Ohne Ende')->slots()->create(['date' => '2026-12-14', 'start_time' => '09:00', 'end_time' => null]);
    widgetCourse('Zu Ende')->slots()->create(['date' => '2026-12-14', 'start_time' => '09:00', 'end_time' => '10:00']);
    $running = widgetCourse('Laufend')->slots()->create(['date' => '2026-12-14', 'start_time' => '09:30', 'end_time' => '10:30']);
    widgetCourse('Zukunft')->slots()->create(['date' => '2026-12-14', 'start_time' => '11:00']);

    Livewire::test(NextCourseSlot::class)->assertSee('Laufend')->assertDontSee('Abgesagt')
        ->assertDontSee('Ohne Ende')->assertDontSee('Zu Ende')->assertDontSee('Zukunft');
    $running->update(['status' => 'canceled']);
    Livewire::test(NextCourseSlot::class)->assertSee('Zukunft')->assertDontSee('tableAction=slotCheckIn', false);
    $this->travelTo(now()->setTime(11, 0));
    Livewire::test(NextCourseSlot::class)->assertSee('Kein anstehender Kurstermin vorhanden.')
        ->assertDontSee('Termindetails');
});

it('opens the existing scanner from the widget link and checks in the selected participant', function () {
    $this->travelTo(now()->setDate(2026, 12, 14)->setTime(10, 0));
    $trainer = widgetUser(['courseslots.checkin']);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $course = widgetCourse('Laufender Kurs', $coach);
    $slot = $course->slots()->create(['date' => '2026-12-14', 'start_time' => '09:30', 'end_time' => '10:30']);
    $account = LoyaltyAccount::create(['type' => 'user']);
    $participant = User::factory()->create(['loyalty_account_id' => $account->id]);
    $booking = $course->bookings()->create([
        'user_id' => $participant->id, 'total_price' => 10, 'booking_type' => 'per_slot', 'status' => 'paid',
    ]);
    $bookingSlot = $slot->bookingSlots()->create(['course_booking_id' => $booking->id, 'price' => 10, 'status' => 'booked']);
    $this->actingAs($trainer);

    $widget = Livewire::test(NextCourseSlot::class);
    $html = $widget->html();
    preg_match('/href="([^"]*tableAction=slotCheckIn[^"]*)"/', $html, $matches);
    expect($matches)->toHaveCount(2);
    $url = html_entity_decode($matches[1]);
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    expect($query['tableAction'])->toBe('slotCheckIn')
        ->and($query['tableActionRecord'])->toBe((string) $slot->id);
    $this->get($url)->assertOk()->assertSee('wire:init="mountDefaultActions"', false);

    $component = Livewire::withQueryParams($query)->test(CourseManagement::class)
        ->assertSet('activeTab', 'slots')
        ->call('mountDefaultActions');
    expect($component->instance()->getMountedAction()->getModalContent()->render())
        ->toContain('course-slot-qr-reader-'.$slot->id);
    $component->call('scanCheckIn', $participant->checkinToken->token)->assertNotified('Check-in erfolgreich');
    expect($bookingSlot->fresh()->checked_in_at)->not->toBeNull()->and($account->transactions()->count())->toBe(1);

    $this->actingAs(widgetUser(['courses.manage', 'courseslots.checkin']));
    $managerComponent = Livewire::withQueryParams($query)->test(CourseManagement::class)
        ->assertSet('activeTab', 'slots')
        ->call('mountDefaultActions');
    expect($managerComponent->instance()->getMountedAction()->getName())->toBe('slotCheckIn');
    $managerComponent
        ->call('scanCheckIn', $participant->checkinToken->token)
        ->assertNotified('Check-in nicht möglich');
});

it('does not expose foreign appointments or scanner access to unauthorized users', function () {
    $trainer = widgetUser();
    Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $foreign = widgetCourse('Fremder Kurs')->slots()->create([
        'date' => now()->addDay()->toDateString(), 'start_time' => '12:00',
    ]);
    $this->actingAs($trainer);
    Livewire::test(NextCourseSlot::class)->assertSee('Kein anstehender Kurstermin vorhanden.')
        ->assertDontSee('Fremder Kurs');
    Livewire::test(CourseManagement::class)->mountTableAction('slotCheckIn', $foreign)
        ->call('scanCheckIn', 'invalid')->assertForbidden();
    Livewire::withQueryParams([
        'tableAction' => 'slotCheckIn',
        'tableActionRecord' => $foreign->id,
    ])->test(CourseManagement::class)->call('mountDefaultActions')
        ->call('scanCheckIn', 'invalid')->assertForbidden();

    $own = widgetCourse('Eigener Kurs', $trainer->coach)->slots()->create([
        'date' => now()->addDay()->toDateString(), 'start_time' => '12:00',
    ]);
    Livewire::test(NextCourseSlot::class)->assertSee('Eigener Kurs')
        ->assertDontSee('tableAction=slotCheckIn', false)->assertDontSee('Termindetails');
    Livewire::withQueryParams([
        'tableAction' => 'slotCheckIn',
        'tableActionRecord' => $own->id,
    ])->test(CourseManagement::class)->call('mountDefaultActions')
        ->call('scanCheckIn', 'invalid')->assertForbidden();

    $this->actingAs(widgetUser());
    expect(NextCourseSlot::canView())->toBeFalse();
    Livewire::test(NextCourseSlot::class)->assertForbidden();
});

it('opens the displayed running appointment details for an authorized trainer and manager', function () {
    $this->travelTo(now()->setDate(2026, 12, 14)->setTime(10, 0));
    $trainer = widgetUser(['courseslots.checkin']);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $course = widgetCourse('Laufender Kurs', $coach);
    $slot = $course->slots()->create(['date' => '2026-12-14', 'start_time' => '09:30', 'end_time' => '10:30']);
    $account = LoyaltyAccount::create(['type' => 'user']);
    $participant = User::factory()->create(['loyalty_account_id' => $account->id]);
    $booking = $course->bookings()->create([
        'user_id' => $participant->id, 'total_price' => 10, 'booking_type' => 'per_slot', 'status' => 'paid',
    ]);
    $bookingSlot = $slot->bookingSlots()->create(['course_booking_id' => $booking->id, 'price' => 10, 'status' => 'booked']);
    $this->actingAs($trainer);

    $html = Livewire::test(NextCourseSlot::class)->assertSee('Termindetails')->html();
    preg_match('/href="([^"]*tableAction=slotDetails[^"]*)"/', $html, $matches);
    expect($matches)->toHaveCount(2);
    $url = html_entity_decode($matches[1]);
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    expect($query['tableActionRecord'])->toBe((string) $slot->id);
    $this->get($url)->assertOk()->assertSee('wire:init="mountDefaultActions"', false);

    $component = Livewire::withQueryParams($query)->test(CourseManagement::class)
        ->assertSet('activeTab', 'slots')->call('mountDefaultActions');
    $content = $component->instance()->getMountedAction()->getModalContent()->render();
    expect($content)->toContain('Laufender Kurs', $participant->name, 'Teilnahme')
        ->not->toContain('Umsatz', 'Trainervergütung');
    $component->call('checkInBookingSlot', $bookingSlot->id)->assertNotified('Check-in erfolgreich');
    expect($bookingSlot->fresh()->checked_in_at)->not->toBeNull();

    $this->actingAs(widgetUser(['courses.manage']));
    Livewire::test(NextCourseSlot::class)->assertSee('Termindetails')->assertDontSee('tableAction=slotCheckIn', false);
    $component = Livewire::withQueryParams($query)->test(CourseManagement::class)
        ->assertSet('activeTab', 'slots')->call('mountDefaultActions');
    expect($component->instance()->getMountedAction()->getModalContent()->render())
        ->toContain('Laufender Kurs', 'Umsatz', 'Trainervergütung');
});

it('rejects direct appointment detail requests without the existing authorization', function () {
    $trainer = widgetUser(['courseslots.checkin']);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $own = widgetCourse('Eigener Kurs', $coach)->slots()->create([
        'date' => now()->addDay()->toDateString(), 'start_time' => '12:00',
    ]);
    $foreign = widgetCourse('Fremder Kurs')->slots()->create([
        'date' => now()->addDay()->toDateString(), 'start_time' => '11:00',
    ]);
    $this->actingAs($trainer);

    $component = Livewire::withQueryParams([
        'tableAction' => 'slotDetails', 'tableActionRecord' => $foreign->id,
    ])->test(CourseManagement::class)->call('mountDefaultActions');
    expect($component->instance()->getMountedAction())->toBeNull();
    $component->call('checkInBookingSlot', 1)->assertForbidden();

    $trainer->revokePermissionTo('courseslots.checkin');
    Livewire::test(NextCourseSlot::class)->assertSee('Eigener Kurs')->assertDontSee('Termindetails');
    $component = Livewire::withQueryParams([
        'tableAction' => 'slotDetails', 'tableActionRecord' => $own->id,
    ])->test(CourseManagement::class)->call('mountDefaultActions');
    expect($component->instance()->getMountedAction())->toBeNull();
    $component->call('checkInBookingSlot', 1)->assertForbidden();
});
