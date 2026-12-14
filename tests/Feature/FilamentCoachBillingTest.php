<?php

use App\Filament\Pages\CourseManagement;
use App\Models\Coach\Coach;
use App\Models\Coach\CoachMonthlyBilling;
use App\Models\User;
use App\Services\Coach\CoachBillingService;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function billingUser(array $permissions): User
{
    foreach (['courses.manage', 'courses.coachview'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

function billingFor(Coach $coach, int $month = 2): CoachMonthlyBilling
{
    return CoachMonthlyBilling::create([
        'coach_id' => $coach->id,
        'year' => 2026,
        'month' => $month,
        'period_start' => sprintf('2026-%02d-01', $month),
        'period_end' => sprintf('2026-%02d-28', $month),
        'total_slots' => 1,
        'total_compensation' => 42.50,
        'status' => 'email_failed',
        'notes' => 'E-Mail fehlgeschlagen',
    ]);
}

it('shows coach billing overview filters and detailed positions', function () {
    $this->travelTo(now()->setDate(2026, 12, 31));
    $this->actingAs(billingUser(['courses.manage']));
    $coach = Coach::create(['name' => 'Trainer Eins', 'active' => true]);
    $otherCoach = Coach::create(['name' => 'Trainer Zwei', 'active' => true]);
    $billing = billingFor($coach);
    $other = billingFor($otherCoach, 3);
    $billing->items()->create([
        'date' => '2026-02-12', 'course_title' => 'Pilates',
        'start_time' => '10:00', 'end_time' => '11:00',
        'participant_count' => 7, 'compensation' => 42.50,
    ]);

    $this->get('/admin/courses')->assertOk()->assertSee('Trainerabrechnungen');
    $component = Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'coach-billings')
        ->assertCanSeeTableRecords([$billing, $other])
        ->filterTable('billing_month', '2026-02')
        ->assertCanSeeTableRecords([$billing])
        ->assertCanNotSeeTableRecords([$other])
        ->filterTable('billing_month', null)
        ->filterTable('coach_id', $otherCoach->id)
        ->assertCanSeeTableRecords([$other])
        ->assertCanNotSeeTableRecords([$billing])
        ->filterTable('coach_id', null)
        ->mountTableAction('coachBillingDetails', $billing);

    $content = $component->instance()->getMountedAction()->getModalContent()->render();
    expect($content)->toContain(
        'detail-layout', 'Februar 2026', 'Trainer Eins', '42,50', 'E-Mail fehlgeschlagen',
        'Pilates', '12.02.2026', '10:00', '11:00', 'Teilnehmer: 7',
    );
});

it('runs, recalculates and deletes coach billings for managers', function () {
    $this->actingAs(billingUser(['courses.manage']));
    $coach = Coach::create(['name' => 'Trainer', 'active' => true]);
    $billing = billingFor($coach);
    $service = Mockery::mock(CoachBillingService::class)->makePartial();
    $service->shouldReceive('runBilling')->once()->with('2026-02', $coach->id, true)->andReturn('Testlauf abgeschlossen');
    $service->shouldReceive('rerunBillingForce')->once()->with($billing->id)->andReturn('Neu berechnet');
    $this->app->instance(CoachBillingService::class, $service);

    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'coach-billings')
        ->callTableAction('runCoachBilling', data: ['month' => '2026-02', 'coach_id' => $coach->id, 'dry_run' => true])
        ->assertHasNoTableActionErrors()
        ->callTableAction('rerunCoachBilling', $billing)
        ->assertHasNoTableActionErrors()
        ->callTableAction('deleteCoachBilling', $billing)
        ->assertHasNoTableActionErrors();
    $this->assertDatabaseMissing('coach_monthly_billings', ['id' => $billing->id]);
});

it('limits coaches to their own billings and denies billing management', function () {
    $trainer = billingUser([]);
    $coach = Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $otherCoach = Coach::create(['name' => 'Andere', 'active' => true]);
    $own = billingFor($coach);
    $other = billingFor($otherCoach);
    $own->items()->create([
        'date' => '2026-02-12', 'course_title' => 'Eigene Position',
        'participant_count' => 3, 'compensation' => 42.50,
    ]);
    $this->actingAs($trainer);

    $this->get('/admin/courses')->assertOk()->assertSee('Meine Abrechnungen');
    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'coach-billings')
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$other])
        ->assertTableActionHidden('rerunCoachBilling', $own)
        ->assertTableActionHidden('deleteCoachBilling', $own);

    $component = Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'coach-billings')
        ->mountTableAction('coachBillingDetails', $own);
    expect($component->instance()->getMountedAction()->getModalContent()->render())->toContain('Eigene Position');

    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'coach-billings')
        ->mountTableAction('coachBillingDetails', $other)
        ->assertActionNotMounted();
    Livewire::withQueryParams([
        'activeTab' => 'coach-billings',
        'tableAction' => 'coachBillingDetails',
        'tableActionRecord' => $other->id,
    ])->test(CourseManagement::class)
        ->call('mountDefaultActions')
        ->assertActionNotMounted();

    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'coach-billings')
        ->mountTableAction('deleteCoachBilling', $own)
        ->assertActionNotMounted();
    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'coach-billings')
        ->mountTableAction('rerunCoachBilling', $own)
        ->assertActionNotMounted();
    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'coach-billings')
        ->mountTableAction('runCoachBilling')
        ->assertActionNotMounted();
    $this->assertDatabaseHas('coach_monthly_billings', ['id' => $own->id]);

    $unauthorized = billingUser([]);
    $this->actingAs($unauthorized);
    $this->get('/admin/courses?activeTab=coach-billings')->assertForbidden();
});

it('reports a failed billing command instead of returning success', function () {
    Artisan::shouldReceive('call')->once()->andReturn(1);
    Artisan::shouldReceive('output')->once()->andReturn('Abrechnung fehlgeschlagen');

    app(CoachBillingService::class)->runBilling('2026-02');
})->throws(RuntimeException::class, 'Abrechnung fehlgeschlagen');

it('validates billing input and executes the real billing command', function () {
    $this->actingAs(billingUser(['courses.manage']));

    Livewire::test(CourseManagement::class)
        ->call('setActiveTab', 'coach-billings')
        ->callTableAction('runCoachBilling', data: ['month' => 'invalid', 'dry_run' => true])
        ->assertHasTableActionErrors(['month'])
        ->unmountAction()
        ->callTableAction('runCoachBilling', data: ['month' => '2026-02', 'dry_run' => true])
        ->assertHasNoTableActionErrors()
        ->assertNotified('Abrechnung abgeschlossen');
});
