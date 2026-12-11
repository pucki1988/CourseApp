<?php

use App\Filament\Pages\UserDetails;
use App\Filament\Pages\UserManagement;
use App\Models\Accounting\Account;
use App\Models\Member\Member;
use App\Models\User;
use App\Notifications\TestWebPushNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('shows frontend and backend users to users with user management permissions', function () {
    Permission::create(['name' => 'users.manage', 'guard_name' => 'web']);
    Permission::create(['name' => 'users.view', 'guard_name' => 'web']);

    $manager = User::factory()->create();
    $manager->givePermissionTo(['users.manage', 'users.view']);
    expect($manager->can('users.manage'))->toBeTrue()
        ->and($manager->can('users.view'))->toBeTrue();

    $frontendUser = User::factory()->create(['name' => 'Frontend Test User']);

    $adminRole = Role::create(['name' => 'admin', 'guard_name' => 'web']);
    $backendUser = User::factory()->create(['name' => 'Backend Test User']);
    $backendUser->assignRole($adminRole);

    $customRole = Role::create(['name' => 'custom', 'guard_name' => 'web']);
    $customUser = User::factory()->create(['name' => 'Custom Role User']);
    $customUser->assignRole($customRole);

    $this->actingAs($manager)
        ->get('/admin/users')
        ->assertOk()
        ->assertSee('Frontend Test User')
        ->assertSee('Backend Test User')
        ->assertSee('Custom Role User')
        ->assertSee('admin')
        ->assertSee(UserDetails::getUrl(['user' => $frontendUser]))
        ->assertSee(UserDetails::getUrl(['user' => $backendUser]));

    Livewire::test(UserManagement::class)
        ->searchTable('Backend Test User')
        ->assertCanSeeTableRecords([$backendUser])
        ->assertCanNotSeeTableRecords([$frontendUser, $customUser]);
});

it('denies access to users without both user management permissions', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin/users')
        ->assertForbidden();
});

it('shows membership requests to users with the request permission', function () {
    Permission::create(['name' => 'users.manage', 'guard_name' => 'web']);
    Permission::create(['name' => 'users.view.requested_membership', 'guard_name' => 'web']);

    $manager = User::factory()->create();
    $manager->givePermissionTo(['users.manage', 'users.view.requested_membership']);

    User::factory()->create([
        'name' => 'Membership Request User',
        'member_requested' => true,
    ]);

    $this->actingAs($manager)
        ->get('/admin/users')
        ->assertOk()
        ->assertSee('Mitgliedsanfragen')
        ->assertSee('Membership Request User')
        ->assertSee('Mitglied zuweisen')
        ->assertSee('Ablehnen')
        ->assertDontSee('wire:click="setActiveTab(\'users\')"');
});

it('shows user details in the Filament panel', function () {
    Permission::create(['name' => 'users.manage', 'guard_name' => 'web']);
    Permission::create(['name' => 'users.view', 'guard_name' => 'web']);

    $manager = User::factory()->create();
    $manager->givePermissionTo(['users.manage', 'users.view']);
    $target = User::factory()->create([
        'name' => 'Filament Detail User',
        'email' => 'filament-detail@example.test',
        'receives_news' => true,
    ]);

    $this->actingAs($manager)
        ->get(UserDetails::getUrl(['user' => $target]))
        ->assertOk()
        ->assertSee('class="detail-layout"', false)
        ->assertSee('detail-layout__pair', false)
        ->assertSee('Filament Detail User')
        ->assertSee('filament-detail@example.test')
        ->assertSee('Rollen und Berechtigungen')
        ->assertSee('Mitglied zuordnen')
        ->assertSee('Check-in-Token');
});

it('denies access to Filament user details without user view permission', function () {
    Permission::create(['name' => 'users.manage', 'guard_name' => 'web']);
    Permission::create(['name' => 'users.view', 'guard_name' => 'web']);

    $manager = User::factory()->create();
    $manager->givePermissionTo('users.manage');
    $target = User::factory()->create();

    $this->actingAs($manager)
        ->get(UserDetails::getUrl(['user' => $target]))
        ->assertForbidden();
});

it('updates roles without allowing a non-admin to alter protected roles', function () {
    Permission::create(['name' => 'users.manage', 'guard_name' => 'web']);
    Permission::create(['name' => 'users.view', 'guard_name' => 'web']);
    Permission::create(['name' => 'users.view.own', 'guard_name' => 'web']);
    Role::create(['name' => 'admin', 'guard_name' => 'web']);
    Role::create(['name' => 'member', 'guard_name' => 'web']);

    $manager = User::factory()->create();
    $manager->givePermissionTo(['users.manage', 'users.view']);

    $target = User::factory()->create();
    $target->assignRole('admin');

    $this->actingAs($manager);

    Livewire::test(UserDetails::class, ['user' => $target])
        ->callAction('updateAccess', data: [
            'roles' => ['member'],
            'permissions' => ['users.view.own'],
        ])
        ->assertHasNoFormErrors();

    expect($target->fresh()->getRoleNames()->sort()->values()->all())
        ->toBe(['admin', 'member'])
        ->and($target->fresh()->getDirectPermissions()->pluck('name')->all())
        ->toBe(['users.view.own']);
});

it('assigns an available member from the Filament user details page', function () {
    Permission::create(['name' => 'users.manage', 'guard_name' => 'web']);
    Permission::create(['name' => 'users.view', 'guard_name' => 'web']);

    $manager = User::factory()->create();
    $manager->givePermissionTo(['users.manage', 'users.view']);

    $target = User::factory()->create();
    $member = Member::create([
        'first_name' => 'Ada',
        'last_name' => 'Example',
        'birth_date' => '1990-01-02',
        'entry_date' => '2026-01-01',
        'external_id' => 'FILAMENT-MEMBER-001',
        'city' => 'Berlin',
        'zip_code' => '10115',
        'street' => 'Example Straße 1',
        'gender' => 'diverse',
    ]);

    $this->actingAs($manager);

    $page = Livewire::test(UserDetails::class, ['user' => $target])
        ->callAction('assignMember', data: ['member_id' => $member->getKey()])
        ->assertHasNoFormErrors();

    expect($member->fresh()->getAttribute('user_id'))->toBe($target->getKey());

    $page->callAction('unassignMember')->assertHasNoFormErrors();

    expect($member->fresh()->getAttribute('user_id'))->toBeNull();
});

it('places detail actions in their matching sections and keeps them functional', function () {
    Permission::create(['name' => 'users.manage', 'guard_name' => 'web']);
    Permission::create(['name' => 'users.view', 'guard_name' => 'web']);

    $manager = User::factory()->create();
    $manager->givePermissionTo(['users.manage', 'users.view']);
    $target = User::factory()->create(['account_id' => Account::create()->getKey()]);
    $target->updatePushSubscription('https://example.com/push/details', 'key', 'token', 'aes128gcm');

    $response = $this->actingAs($manager)->get(UserDetails::getUrl(['user' => $target]))->assertOk();

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
    $xpath = new DOMXPath($document);

    $sections = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' detail-layout ')]/section[contains(concat(' ', normalize-space(@class), ' '), ' fi-section ')] | //div[contains(concat(' ', normalize-space(@class), ' '), ' detail-layout ')]/div[contains(concat(' ', normalize-space(@class), ' '), ' detail-layout__pair ')]/section[contains(concat(' ', normalize-space(@class), ' '), ' fi-section ')]");
    expect($sections->length)->toBe(6);

    foreach ([
        'Benutzer' => 'Treuepunkteübersicht',
        'Check-in-Token' => 'Token rotieren',
        'Mitglied' => 'Mitglied zuordnen',
        'Rollen und Berechtigungen' => 'Rollen und Berechtigungen',
        'Wallets' => 'Salden abgleichen',
        'Web Push' => 'Test-Push senden',
    ] as $heading => $label) {
        $section = $xpath->query("//section[./header//h2[normalize-space(.)='$heading']]")->item(0);
        expect($section)->not->toBeNull();
        $buttons = $xpath->query('.//button', $section);
        $this->assertTrue(
            collect(iterator_to_array($buttons))->contains(fn (DOMNode $button) => str_contains($button->textContent, $label)),
            "Action [$label] missing in section [$heading].",
        );
    }

    Notification::fake();
    $page = Livewire::test(UserDetails::class, ['user' => $target])
        ->assertActionVisible('sendTestPush')
        ->assertActionVisible('refreshWalletBalances')
        ->mountAction('loyaltyTransactions')
        ->assertActionMounted('loyaltyTransactions');

    expect($page->instance()->getMountedAction()->getModalContent()->render())
        ->toContain('class="detail-layout"', 'Keine Transaktionen vorhanden.');

    $page->unmountAction()
        ->callAction('refreshWalletBalances')
        ->callAction('rotateCheckinToken')
        ->callAction('sendTestPush')
        ->assertHasNoFormErrors();

    expect($page->instance()->getCachedHeaderActions())->toBeEmpty();
    expect($target->checkinTokens()->count())->toBe(2)
        ->and($target->checkinTokens()->whereNull('revoked_at')->count())->toBe(1);
    Notification::assertSentTo($target, TestWebPushNotification::class);
});

it('hides actions when a user has no wallets or push subscriptions', function () {
    Permission::create(['name' => 'users.manage', 'guard_name' => 'web']);
    Permission::create(['name' => 'users.view', 'guard_name' => 'web']);

    $manager = User::factory()->create();
    $manager->givePermissionTo(['users.manage', 'users.view']);
    $target = User::factory()->create();

    $this->actingAs($manager);

    Livewire::test(UserDetails::class, ['user' => $target])
        ->assertActionHidden('sendTestPush')
        ->assertActionHidden('refreshWalletBalances')
        ->assertActionHidden('unassignMember');

    $this->get(UserDetails::getUrl(['user' => $target]))
        ->assertOk()
        ->assertDontSee('Test-Push senden')
        ->assertDontSee('Wallet-Salden abgleichen')
        ->assertDontSee('Mitgliedszuordnung aufheben');
});
