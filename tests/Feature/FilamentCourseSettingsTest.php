<?php

use App\Filament\Pages\CourseManagement;
use App\Filament\Pages\CourseSettings;
use App\Models\Coach\Coach;
use App\Models\Coach\CoachCompensationTier;
use App\Models\Course\EquipmentItem;
use App\Models\Course\Course;
use App\Models\Course\CourseSlot;
use App\Models\Course\SportType;
use App\Models\Shop\Order;
use App\Models\User;
use BeyondCode\Vouchers\Models\Voucher;
use Binafy\LaravelDiscount\Models\Discount;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function courseSettingsUser(array $permissions = ['courses.manage']): User
{
    foreach (array_unique([...$permissions, 'courses.manage', 'courses.create', 'courses.update', 'courses.delete']) as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

it('creates and displays a coupon restricted to course slots', function () {
    $this->actingAs(courseSettingsUser());
    $course = Course::create(['title' => 'Testkurs', 'booking_type' => 'per_slot']);
    $slot = CourseSlot::create([
        'course_id' => $course->id, 'date' => now()->addMonth()->toDateString(),
        'price' => 10, 'capacity' => 10, 'status' => 'active',
    ]);

    Livewire::test(CourseSettings::class)
        ->callAction(TestAction::make('createCoupon')->table(), data: [
            'name' => 'Termincoupon', 'code' => 'TERMINE', 'type' => 'fixed',
            'value' => '5', 'slot_ids' => [$slot->id],
        ])->assertHasNoFormErrors();
    $discount = Discount::where('code', 'TERMINE')->firstOrFail();
    expect($discount->conditions['rules'])->toBe([['type' => 'course_slots', 'slot_ids' => [$slot->id]]]);
    Livewire::test(CourseSettings::class)->assertSee('Testkurs');
    $slotId = $slot->id;
    $slot->delete();
    Livewire::test(CourseSettings::class)->assertSee('Gelöschter Termin #'.$slotId);
});

it('rejects invalid coupon slot ids', function () {
    $this->actingAs(courseSettingsUser());
    Livewire::test(CourseSettings::class)
        ->callAction(TestAction::make('createCoupon')->table(), data: [
            'name' => 'Ungültig', 'code' => 'INVALID', 'type' => 'fixed',
            'value' => '5', 'slot_ids' => [999999],
        ])->assertHasFormErrors();
    expect(Discount::where('code', 'INVALID')->exists())->toBeFalse();
});

it('provides all course settings through a single Filament page and redirects legacy pages', function () {
    $user = courseSettingsUser(['courses.manage', 'coaches.manage', 'coaches.view']);
    $this->actingAs($user);

    $this->get('/admin/course-settings')
        ->assertOk()
        ->assertSee('Rabattcodes')
        ->assertSee('Gutscheine')
        ->assertSee('Trainer')
        ->assertSee('Sportarten')
        ->assertSee('Ausrüstung');

    Livewire::test(CourseManagement::class)
        ->assertActionVisible('settings')
        ->assertActionHasUrl('settings', CourseSettings::getUrl());

    $this->get('/coupons')->assertRedirect(CourseSettings::getUrl(['activeTab' => 'coupons']));
    $this->get('/vouchers')->assertRedirect(CourseSettings::getUrl(['activeTab' => 'vouchers']));
    $this->get('/course-settings/sport-types')->assertRedirect(CourseSettings::getUrl(['activeTab' => 'sport-types']));
    $this->get('/course-settings/equipment-items')->assertRedirect(CourseSettings::getUrl(['activeTab' => 'equipment']));
    $this->get('/coaches')->assertRedirect(CourseSettings::getUrl(['activeTab' => 'coaches']));
    $this->get(CourseSettings::getUrl(['activeTab' => 'coaches']))->assertOk();
});

it('creates and toggles discount codes and manages course catalog entries', function () {
    $this->actingAs(courseSettingsUser(['courses.manage', 'courses.create', 'courses.update', 'courses.delete']));

    Livewire::test(CourseSettings::class)
        ->callAction(TestAction::make('createCoupon')->table(), data: [
            'name' => 'Sommeraktion',
            'code' => 'sommer10',
            'type' => 'percentage',
            'value' => '10',
        ])
        ->assertHasNoFormErrors();

    $coupon = Discount::query()->where('code', 'SOMMER10')->firstOrFail();
    expect($coupon->value)->toBe('10.00')
        ->and($coupon->currency)->toBe('EUR');

    Livewire::test(CourseSettings::class)
        ->callAction(TestAction::make('createCoupon')->table(), data: [
            'name' => 'Doppelter Code',
            'code' => ' sommer10 ',
            'type' => 'percentage',
            'value' => '5',
        ])
        ->assertHasFormErrors(['code']);

    Livewire::test(CourseSettings::class)
        ->callAction(TestAction::make('toggleCoupon')->table($coupon))
        ->assertHasNoFormErrors();

    expect($coupon->fresh()->is_active)->toBeFalse();

    Livewire::test(CourseSettings::class)
        ->call('setActiveTab', 'sport-types')
        ->callAction(TestAction::make('create')->table(), data: ['name' => 'Pilates', 'description' => 'Mattenkurs'])
        ->assertHasNoFormErrors();

    $sport = SportType::query()->where('name', 'Pilates')->firstOrFail();
    expect($sport->description)->toBe('Mattenkurs');

    Livewire::test(CourseSettings::class)
        ->call('setActiveTab', 'sport-types')
        ->callAction(TestAction::make('edit')->table($sport), data: ['name' => 'Pilates Plus', 'description' => 'Überarbeitet'])
        ->assertHasNoFormErrors();

    expect($sport->fresh()->name)->toBe('Pilates Plus');

    Livewire::test(CourseSettings::class)
        ->call('setActiveTab', 'equipment')
        ->callAction(TestAction::make('create')->table(), data: ['name' => 'Matte', 'description' => 'Yogamatte'])
        ->assertHasNoFormErrors();

    $equipment = EquipmentItem::query()->where('name', 'Matte')->firstOrFail();
    expect($equipment->description)->toBe('Yogamatte');

    Livewire::test(CourseSettings::class)
        ->call('setActiveTab', 'equipment')
        ->callAction(TestAction::make('delete')->table($equipment))
        ->assertHasNoFormErrors();

    expect(EquipmentItem::query()->whereKey($equipment->id)->exists())->toBeFalse();
});

it('shows existing vouchers in the read-only voucher tab', function () {
    $this->actingAs(courseSettingsUser());
    $order = Order::query()->create(['customer_email' => 'buyer@example.test']);
    $voucher = Voucher::query()->create([
        'model_type' => Order::class,
        'model_id' => $order->id,
        'code' => 'GIFT-2000',
        'data' => [
            'amount' => 2000,
            'order_id' => 'ORDER-42',
            'customer_email' => 'buyer@example.test',
        ],
        'expires_at' => now()->addYear(),
    ]);

    Livewire::test(CourseSettings::class)
        ->call('setActiveTab', 'vouchers')
        ->assertCanSeeTableRecords([$voucher])
        ->assertSee('ORDER-42')
        ->assertSee('buyer@example.test')
        ->assertSee('Offen');
});

it('supports coach profile and compensation tier management on the settings page', function () {
    $user = courseSettingsUser(['coaches.manage', 'coaches.view', 'courses.create']);
    $this->actingAs($user);

    Livewire::test(CourseSettings::class)
        ->call('setActiveTab', 'coaches')
        ->callAction(TestAction::make('createCoach')->table(), data: [
            'name' => 'Trainer Neu',
            'user_id' => null,
            'active' => true,
        ])
        ->assertHasNoFormErrors();

    $coach = Coach::query()->where('name', 'Trainer Neu')->firstOrFail();

    Livewire::test(CourseSettings::class)
        ->call('setActiveTab', 'coaches')
        ->callAction(TestAction::make('editCoach')->table($coach), data: [
            'name' => 'Trainer Aktualisiert',
            'user_id' => null,
            'active' => false,
            'tiers' => [[
                'min_participants' => 1,
                'max_participants' => 10,
                'compensation' => 45,
            ]],
        ])
        ->assertHasNoFormErrors();

    expect($coach->fresh()->name)->toBe('Trainer Aktualisiert')
        ->and($coach->fresh()->active)->toBeFalse()
        ->and(CoachCompensationTier::query()->where('coach_id', $coach->id)->value('compensation'))->toBe('45.00');
});

it('limits the trainer-only settings view to coaches', function () {
    $user = courseSettingsUser(['coaches.manage', 'coaches.view']);
    Coach::query()->create(['name' => 'Trainer', 'active' => true, 'user_id' => $user->id]);
    $this->actingAs($user);

    Livewire::test(CourseSettings::class)
        ->assertSet('activeTab', 'coaches')
        ->assertSee('Trainer')
        ->assertDontSee('Rabattcodes')
        ->call('setActiveTab', 'coupons')
        ->assertForbidden();

    Livewire::test(CourseManagement::class)
        ->assertActionVisible('settings')
        ->assertActionHasUrl('settings', CourseSettings::getUrl());
});
