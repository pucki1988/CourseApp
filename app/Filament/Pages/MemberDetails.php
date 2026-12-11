<?php

namespace App\Filament\Pages;

use App\Models\Member\Member;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;

class MemberDetails extends Page
{
    protected static ?string $slug = 'members/{member}/details';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Mitgliedsdetails';

    protected string $view = 'filament.pages.member-details';

    #[Locked]
    public Member $member;

    public static function canAccess(): bool
    {
        return MemberManagement::canAccess();
    }

    public function mount(Member $member): void
    {
        abort_unless(static::canAccess(), 403);

        $this->member = $member->load([
            'user', 'cards.checkinToken', 'groups', 'departments', 'statusHistory',
            'memberships.type', 'memberships.payer', 'families.members', 'bankAccounts',
        ]);
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
    }
}
