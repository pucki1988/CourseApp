<?php
namespace App\Services\User;

use App\Models\Accounting\Account;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Events\UserRegistered;
use App\Events\MembershipConfirmed;
use Spatie\Permission\Models\Role;
use App\Models\Loyalty\LoyaltyAccount;
use Illuminate\Database\Eloquent\Builder;

class UserService
{
    public function register(array $data): User
    {

        
        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'member_requested' => $data['member_requested'] ?? false,
        ]);

        #$user->assignRole('user');

        $centralAccount = Account::create();
        $user->account_id = $centralAccount->id;
        $user->save();


        $account = LoyaltyAccount::create(['type' => 'user']);
        $user->loyalty_account_id = $account->id;
        $user->save();

        event(new UserRegistered($user));

        return $user;
    }

    public function usersWithFrontendAccess(array $filters = [])
    {
        $perPage = (int) ($filters['per_page'] ?? 12);

        $users = $this->frontendAccessUsersQuery();

        if (!empty($filters['username'])) {
            $users->where('name', 'like', '%' . $filters['username'] . '%');
        }

        return $users->paginate($perPage);
    }

    public function frontendAccessUsersQuery(): Builder
    {
        return User::with(['roles', 'member'])
            ->where(function (Builder $query) {
                $query->where(function (Builder $query) {
                    $query->whereHas('roles', function (Builder $query) {
                        $query->whereIn('name', ['member', 'user']);
                    })
                        ->whereDoesntHave('roles', function (Builder $query) {
                            $query->whereIn('name', ['admin', 'manager', 'course_manager', 'member_manager']);
                        });
                })
                    ->orWhereDoesntHave('roles');
            });
    }

    public function usersWithBackendAccess(array $filters = [])
    {
        $users = User::with('roles')
            ->where(function ($query) {
                $query->whereHas('roles', function ($q) {
                    $q->whereIn('name', ['admin', 'manager', 'course_manager', 'member_manager']);
                })
                ;
            });

        if (!empty($filters['username'])) {
            $users->where('name', 'like', '%' . $filters['username'] . '%');
        }


        return $users->get();
    }

    public function usersWithMemberRequest(){
        return $this->memberRequestsQuery()->get();
    }

    public function memberRequestsQuery(): Builder
    {
        return User::query()
            ->where('member_requested', true)
            ->whereDoesntHave('member');
    }

    public function getAllRoles()
    {
        return Role::pluck('name');
    }

    public function disapproveMember(int $userId): void
    {
        $user = $this->memberRequestsQuery()
            ->whereKey($userId)
            ->firstOrFail();

        $user->update([
            'member_requested' => false,
        ]);
    }
}