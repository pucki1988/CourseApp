<?php

use App\Filament\Pages\MemberManagement;
use App\Filament\Pages\MemberSettings;
use App\Models\Member\Department;
use App\Models\Member\Member;
use App\Models\Member\MemberGroup;
use App\Models\Member\Membership;
use App\Models\Member\MembershipType;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function memberSettingsUser(array $permissions = ['members.manage', 'members.view']): User
{
    foreach (['members.manage', 'members.view'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

function memberSettingsMember(array $attributes = []): Member
{
    static $number = 0;

    return Member::query()->create(array_merge([
        'first_name' => 'Anna',
        'last_name' => 'Beispiel',
        'birth_date' => '1990-01-02',
        'entry_date' => '2020-01-01',
        'external_id' => 'SETTINGS-'.++$number,
        'city' => 'Berlin',
        'zip_code' => '10115',
        'street' => 'Teststraße 1',
        'gender' => 'female',
    ], $attributes));
}

function memberTypeData(array $overrides = []): array
{
    return array_replace([
        'name' => 'Familie',
        'slug' => 'family',
        'base_amount' => '20.00',
        'billing_mode' => 'recurring',
        'billing_interval' => 'monthly',
        'conditions' => '{"min_members":3}',
        'sort_order' => 10,
        'active' => true,
        'is_club_membership' => true,
    ], $overrides);
}

it('provides member settings through the header and retains all legacy pages', function () {
    $this->actingAs(memberSettingsUser());

    $this->get(MemberSettings::getUrl())->assertOk()
        ->assertSee('Sparten')->assertSee('Gruppen')->assertSee('Mitgliedschaftstypen');
    Livewire::test(MemberManagement::class)
        ->assertActionVisible('settings')
        ->assertActionHasUrl('settings', MemberSettings::getUrl());

    foreach (['member_management.departments.index', 'member_management.groups.index', 'member_management.membership_types.index'] as $route) {
        $this->get(route($route))->assertOk();
    }
});

it('requires both member permissions for the settings page and actions', function () {
    $user = memberSettingsUser(['members.manage']);
    $this->actingAs($user)->get(MemberSettings::getUrl())->assertForbidden();
    Livewire::test(MemberSettings::class)->assertForbidden();

    $user = memberSettingsUser(['members.view']);
    $this->actingAs($user)->get(MemberSettings::getUrl())->assertForbidden();
    Livewire::test(MemberSettings::class)->assertForbidden();
});

it('rechecks access when the component is hydrated', function () {
    $user = memberSettingsUser();
    $this->actingAs($user);
    $page = Livewire::test(MemberSettings::class);
    $user->revokePermissionTo('members.view');

    $page->call('setActiveTab', 'groups')->assertForbidden();
});

it('creates and edits departments with member assignments', function () {
    $this->actingAs(memberSettingsUser());
    $first = memberSettingsMember();
    $second = memberSettingsMember(['first_name' => 'Berta']);
    $deceased = memberSettingsMember(['first_name' => 'Clara', 'deceased_at' => '2024-01-01']);

    Livewire::test(MemberSettings::class)
        ->callAction(TestAction::make('create')->table(), data: [
            'name' => 'Turnen', 'blsv_id' => 'T123', 'member_ids' => [$first->id],
        ])->assertHasNoFormErrors()->assertNotified('Sparte erstellt');
    $department = Department::query()->where('name', 'Turnen')->firstOrFail();
    expect($department->blsv_id)->toBe('T123')
        ->and($department->members()->pluck('members.id')->all())->toBe([$first->id]);

    $department->members()->attach($deceased);
    Livewire::test(MemberSettings::class)
        ->mountAction(TestAction::make('edit')->table($department))
        ->assertSchemaStateSet(['member_ids' => [$first->id, $deceased->id]])
        ->fillForm(['name' => 'Turnen', 'blsv_id' => 'T123'])
        ->callMountedAction()
        ->assertHasNoFormErrors();
    expect($department->members()->pluck('members.id')->all())->toEqualCanonicalizing([$first->id, $deceased->id]);
    Livewire::test(MemberSettings::class)
        ->callAction(TestAction::make('edit')->table($department), data: [
            'name' => 'Turnen Plus', 'blsv_id' => 'T456', 'member_ids' => [$second->id, $deceased->id],
        ])->assertHasNoFormErrors()->assertNotified('Sparte aktualisiert');
    expect($department->fresh()->name)->toBe('Turnen Plus')
        ->and($department->fresh()->blsv_id)->toBe('T456')
        ->and($department->members()->pluck('members.id')->all())->toEqualCanonicalizing([$second->id, $deceased->id]);
});

it('creates and edits groups and validates names and member ids', function () {
    $this->actingAs(memberSettingsUser());
    $member = memberSettingsMember();

    Livewire::test(MemberSettings::class)->call('setActiveTab', 'groups')
        ->callAction(TestAction::make('create')->table(), data: ['name' => 'Kinder', 'member_ids' => [$member->id]])
        ->assertHasNoFormErrors()->assertNotified('Gruppe erstellt');
    $group = MemberGroup::query()->where('name', 'Kinder')->firstOrFail();
    expect($group->members()->whereKey($member->id)->exists())->toBeTrue();

    Livewire::test(MemberSettings::class)->call('setActiveTab', 'groups')
        ->callAction(TestAction::make('edit')->table($group), data: ['name' => 'Jugend', 'member_ids' => []])
        ->assertHasNoFormErrors()->assertNotified('Gruppe aktualisiert');
    expect($group->fresh()->name)->toBe('Jugend')->and($group->members()->count())->toBe(0);

    Livewire::test(MemberSettings::class)->call('setActiveTab', 'groups')
        ->callAction(TestAction::make('create')->table(), data: ['name' => 'Jugend', 'member_ids' => []])
        ->assertHasFormErrors(['name']);
    Livewire::test(MemberSettings::class)->call('setActiveTab', 'groups')
        ->callAction(TestAction::make('create')->table(), data: ['name' => ' Jugend ', 'member_ids' => []])
        ->assertHasFormErrors(['name']);
    Livewire::test(MemberSettings::class)->call('setActiveTab', 'groups')
        ->callAction(TestAction::make('create')->table(), data: ['name' => 'Andere', 'member_ids' => [999999]])
        ->assertHasFormErrors();
});

it('manages membership types and rejects invalid data', function () {
    $this->actingAs(memberSettingsUser());
    Livewire::test(MemberSettings::class)->call('setActiveTab', 'membership-types')
        ->callAction(TestAction::make('create')->table(), data: memberTypeData())
        ->assertHasNoFormErrors()->assertNotified('Mitgliedschaftstyp erstellt');
    $type = MembershipType::query()->where('slug', 'family')->firstOrFail();
    expect($type->conditions)->toBe(['min_members' => 3])
        ->and($type->billing_interval)->toBe('monthly')
        ->and($type->is_club_membership)->toBeTrue();

    Livewire::test(MemberSettings::class)->call('setActiveTab', 'membership-types')
        ->callAction(TestAction::make('edit')->table($type), data: memberTypeData([
            'name' => 'Einmalig', 'billing_mode' => 'one_time', 'conditions' => null,
            'active' => false, 'is_club_membership' => false,
        ]))->assertHasNoFormErrors()->assertNotified('Mitgliedschaftstyp aktualisiert');
    expect($type->fresh()->billing_interval)->toBeNull()
        ->and($type->fresh()->conditions)->toBeNull()
        ->and($type->fresh()->active)->toBeFalse();

    foreach ([
        ['slug' => 'family'],
        ['slug' => 'new', 'base_amount' => -1],
        ['slug' => 'new', 'base_amount' => 100000000],
        ['slug' => 'new', 'sort_order' => -1],
        ['slug' => 'new', 'conditions' => '{'],
        ['slug' => 'new', 'conditions' => '"text"'],
        ['slug' => 'new', 'billing_mode' => 'invalid'],
    ] as $invalid) {
        Livewire::test(MemberSettings::class)->call('setActiveTab', 'membership-types')
            ->callAction(TestAction::make('create')->table(), data: memberTypeData($invalid))
            ->assertHasFormErrors();
    }
});

it('only deletes membership types without memberships', function () {
    $this->actingAs(memberSettingsUser());
    $unused = MembershipType::query()->create(memberTypeData(['conditions' => null]));
    Livewire::test(MemberSettings::class)->call('setActiveTab', 'membership-types')
        ->callAction(TestAction::make('delete')->table($unused))
        ->assertNotified('Mitgliedschaftstyp gelöscht');
    expect(MembershipType::query()->whereKey($unused->id)->exists())->toBeFalse();

    $used = MembershipType::query()->create(memberTypeData(['slug' => 'used', 'conditions' => null]));
    $member = memberSettingsMember();
    Membership::query()->create([
        'membership_type_id' => $used->id, 'started_at' => '2024-01-01',
        'status' => 'active', 'payer_member_id' => $member->id,
    ]);
    Livewire::test(MemberSettings::class)->call('setActiveTab', 'membership-types')
        ->callAction(TestAction::make('delete')->table($used))
        ->assertNotified('Mitgliedschaftstyp kann nicht gelöscht werden: Er wird bereits verwendet.');
    expect(MembershipType::query()->whereKey($used->id)->exists())->toBeTrue();
});
