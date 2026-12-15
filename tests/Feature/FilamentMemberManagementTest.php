<?php

use App\Filament\Pages\MemberDetails;
use App\Filament\Pages\MemberManagement;
use App\Models\Member\Member;
use App\Models\User;
use App\Services\Member\MemberImportService;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function memberForFilament(array $attributes = []): Member
{
    static $number = 0;

    return Member::create(array_merge([
        'first_name' => 'Anna',
        'last_name' => 'Beispiel',
        'birth_date' => '1990-01-02',
        'entry_date' => '2020-01-01',
        'external_id' => 'FILAMENT-'.++$number,
        'city' => 'Berlin',
        'zip_code' => '10115',
        'street' => 'Teststraße 1',
        'gender' => 'female',
    ], $attributes));
}

function memberManager(array $permissions = ['members.manage', 'members.view']): User
{
    foreach (['members.manage', 'members.view', 'members.update'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

it('shows both views and provides search and status filters', function () {
    $manager = memberManager();
    $active = memberForFilament();
    $exited = memberForFilament(['first_name' => 'Berta', 'last_name' => 'Andere', 'left_at' => '2025-01-01']);

    $this->actingAs($manager)
        ->get('/admin/members')
        ->assertOk()
        ->assertSee('Anna')
        ->assertSee(MemberDetails::getUrl(['member' => $active]));

    $this->get(route('member_management.members.index'))
        ->assertOk()
        ->assertSee(MemberManagement::getUrl());
    $this->get(route('member_management.members.show', $active))
        ->assertOk()
        ->assertSee('Anna');

    Livewire::test(MemberManagement::class)
        ->assertCanSeeTableRecords([$active])
        ->assertCanNotSeeTableRecords([$exited])
        ->searchTable('Anna Beispiel')
        ->assertCanSeeTableRecords([$active])
        ->searchTable('')
        ->filterTable('status', 'exited')
        ->assertCanSeeTableRecords([$exited])
        ->assertCanNotSeeTableRecords([$active])
        ->filterTable('status', 'all')
        ->assertCanSeeTableRecords([$active, $exited]);
});

it('shows member details and links to the old editable view', function () {
    $manager = memberManager();
    $member = memberForFilament();
    $member->statusHistory()->create(['action' => 'joined', 'action_date' => '2020-01-01']);
    $member->bankAccounts()->create([
        'account_holder' => 'Anna Beispiel',
        'iban' => 'DE89370400440532013000',
        'status' => 'active',
    ]);

    $this->actingAs($manager)
        ->get(MemberDetails::getUrl(['member' => $member]))
        ->assertOk()
        ->assertSee('class="detail-layout"', false)
        ->assertSee('detail-layout__pair', false)
        ->assertSee('Anna Beispiel')
        ->assertSee('02.01.1990')
        ->assertSee('Beigetreten')
        ->assertSee('DE89 **** **** 3000')
        ->assertDontSee('DE89370400440532013000')
        ->assertSee(route('member_management.members.show', $member))
        ->assertSee(MemberManagement::getUrl());
});

it('shows members without an entry date in both detail views', function () {
    $member = memberForFilament(['entry_date' => null, 'left_at' => '2025-01-01']);
    $this->actingAs(memberManager())
        ->get(MemberDetails::getUrl(['member' => $member]))
        ->assertOk()
        ->assertSee('Eintritt');
    $this->get(route('member_management.members.show', $member))
        ->assertOk()
        ->assertSee('Eintritt');
});

it('requires both member permissions for panel and detail access', function () {
    $manager = memberManager(['members.manage']);
    $member = memberForFilament();

    $this->actingAs($manager)
        ->get('/admin/members')
        ->assertForbidden();
    $this->get(MemberDetails::getUrl(['member' => $member]))->assertForbidden();
    $this->get(route('member_management.members.index'))->assertForbidden();
});

it('denies member pages to user administrators without member permissions', function () {
    $manager = memberManager([]);
    Permission::findOrCreate('users.manage', 'web');
    Permission::findOrCreate('users.view', 'web');
    $manager->givePermissionTo(['users.manage', 'users.view']);
    $member = memberForFilament();

    $this->actingAs($manager)->get('/admin/members')->assertForbidden();
    $this->get(MemberDetails::getUrl(['member' => $member]))->assertForbidden();
});

it('requires update permission to import and reports the result', function () {
    $manager = memberManager();
    $this->actingAs($manager);

    Livewire::test(MemberManagement::class)->assertActionHidden(TestAction::make('import')->table());

    $manager->givePermissionTo('members.update');
    $service = Mockery::mock(MemberImportService::class);
    $service->shouldReceive('importData')->once()->andReturn(3);
    $this->app->instance(MemberImportService::class, $service);

    Livewire::test(MemberManagement::class)
        ->assertActionVisible(TestAction::make('import')->table())
        ->callAction(TestAction::make('import')->table())
        ->assertNotified('3 Mitglieder neu importiert');
});

it('rejects missing members', function () {
    $this->actingAs(memberManager())
        ->get('/admin/members/999999/details')
        ->assertNotFound();
});
