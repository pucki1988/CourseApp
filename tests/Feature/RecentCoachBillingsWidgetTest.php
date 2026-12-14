<?php

use App\Filament\Pages\CourseManagement;
use App\Filament\Widgets\RecentCoachBillings;
use App\Models\Coach\Coach;
use App\Models\Coach\CoachMonthlyBilling;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

function recentBilling(Coach $coach, int $year, int $month, float $total): CoachMonthlyBilling
{
    $start = sprintf('%04d-%02d-01', $year, $month);

    return CoachMonthlyBilling::create([
        'coach_id' => $coach->id,
        'year' => $year,
        'month' => $month,
        'period_start' => $start,
        'period_end' => $start,
        'total_slots' => 1,
        'total_compensation' => $total,
        'status' => 'generated',
    ]);
}

it('shows only the three newest own billing months to a trainer and links to the overview', function () {
    $trainer = User::factory()->create();
    $coach = Coach::create(['name' => 'Eigener Trainer', 'active' => true, 'user_id' => $trainer->id]);
    $other = Coach::create(['name' => 'Fremder Trainer', 'active' => true]);
    recentBilling($coach, 2025, 12, 10);
    recentBilling($coach, 2026, 1, 20);
    recentBilling($coach, 2026, 3, 30)->update(['status' => 'email_failed']);
    recentBilling($coach, 2026, 2, 40);
    recentBilling($other, 2026, 4, 50);

    $this->actingAs($trainer);
    $widget = Livewire::test(RecentCoachBillings::class)
        ->assertSeeInOrder(['März 2026', 'Februar 2026', 'Januar 2026'])
        ->assertDontSee('Dezember 2025')
        ->assertDontSee('Fremder Trainer')
        ->assertDontSee('April 2026')
        ->assertSee('30,00')
        ->assertSee('E-Mail fehlgeschlagen')
        ->assertSee('Alle Abrechnungen');
    expect(substr_count($widget->html(), '<article class="detail-layout__payment">'))->toBe(3);
    $this->get('/admin')->assertOk()->assertSeeLivewire(RecentCoachBillings::class);

    preg_match('/href="([^"]*activeTab=coach-billings[^"]*)"/', $widget->html(), $matches);
    expect($matches)->toHaveCount(2);
    $url = html_entity_decode($matches[1]);
    $this->get($url)->assertOk()->assertSee('Meine Abrechnungen');
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    Livewire::withQueryParams($query)->test(CourseManagement::class)
        ->assertSet('activeTab', 'coach-billings')
        ->assertSee('März 2026')
        ->assertDontSee('Fremder Trainer');
});

it('shows the latest billings overall to course management roles even with a coach profile', function (string $role) {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->create();
    $user->assignRole($role);
    $ownCoach = Coach::create(['name' => 'Eigener Trainer', 'active' => true, 'user_id' => $user->id]);
    $other = Coach::create(['name' => 'Fremder Trainer', 'active' => true]);
    $own = recentBilling($ownCoach, 2026, 1, 10);
    $older = recentBilling($other, 2025, 12, 20);
    $sameMonthFirst = recentBilling($ownCoach, 2026, 2, 30);
    $sameMonthSecond = recentBilling($other, 2026, 2, 40);

    $this->actingAs($user);
    Livewire::test(RecentCoachBillings::class)
        ->assertSeeInOrder(['40,00', '30,00', '10,00'])
        ->assertDontSee('20,00')
        ->assertSee('Fremder Trainer');
    Livewire::withQueryParams(['activeTab' => 'coach-billings'])->test(CourseManagement::class)
        ->assertSet('activeTab', 'coach-billings')
        ->assertCanSeeTableRecords([$own, $older, $sameMonthFirst, $sameMonthSecond])
        ->mountTableAction('coachBillingDetails', $sameMonthSecond);
})->with(['course_manager', 'manager', 'admin']);

it('shows an empty state and overview link without any billings', function () {
    $user = User::factory()->create();
    Coach::create(['name' => 'Trainer', 'active' => true, 'user_id' => $user->id]);
    $this->actingAs($user);

    Livewire::test(RecentCoachBillings::class)
        ->assertSee('Keine Monatsabrechnungen vorhanden.')
        ->assertSee('detail-layout__empty', false)
        ->assertSee('Alle Abrechnungen');
});

it('does not expose the widget or billing overview to an unrelated panel user', function () {
    $this->seed(RoleSeeder::class);
    $user = User::factory()->create();
    $user->assignRole('member_manager');
    $this->actingAs($user);

    $this->get('/admin')->assertOk()->assertDontSeeLivewire(RecentCoachBillings::class);
    Livewire::test(RecentCoachBillings::class)->assertForbidden();
    $this->get('/admin/courses?activeTab=coach-billings')->assertForbidden();
});
