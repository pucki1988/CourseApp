<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;
use App\Http\Controllers\Course\CheckinController;
use App\Filament\Pages\CourseSettings;

Route::redirect('/', '/login')->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/checkin/qr/{user}', [CheckinController::class, 'handle'])
    ->name('qr.checkin')
    ->middleware('signed');

Route::view('/card-balance', 'card-balance')->name('public.card-balance');




Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

     
    
    Volt::route('settings/profile', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('user-password.edit');
    Volt::route('settings/appearance', 'settings.appearance')->name('appearance.edit');

    Volt::route('settings/two-factor', 'settings.two-factor')
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('two-factor.show');
    
    

    Route::middleware('permission:courses.manage')->group(function () {
        
        Volt::route('/courses', 'course_management.courses.index')->name('course_management.courses.index');
        Volt::route('/courses/{course}', 'course_management.courses.show')->name('course_management.courses.show');
        
        Route::get('/course-settings/sport-types', fn () => redirect()->to(CourseSettings::getUrl(['activeTab' => 'sport-types'])))
            ->name('course_management.settings.sport-types');
        Route::get('/course-settings/equipment-items', fn () => redirect()->to(CourseSettings::getUrl(['activeTab' => 'equipment'])))
            ->name('course_management.settings.equipment-items');
        Route::get('/vouchers', fn () => redirect()->to(CourseSettings::getUrl(['activeTab' => 'vouchers'])))
            ->name('course_management.vouchers.index');
        Route::get('/coupons', fn () => redirect()->to(CourseSettings::getUrl(['activeTab' => 'coupons'])))
            ->name('course_management.coupons.index');
    });

    Route::middleware(['coach.linked'])->group(function () {
        Volt::route('/trainer-terms', 'course_management.coachview.index')->name('course_management.coachview.trainer');
    });

    Route::middleware(['permission:courses.manage|courses.coachview'])->group(function () {
        Volt::route('/coach-billings', 'course_management.coach_billings.index')->name('course_management.coach_billings.index');
    });

    Route::middleware(['permission:courses.manage|courses.coachview|coursebookingslots.view.own|courseslots.checkin'])->group(function () {
        Volt::route('/home', 'course_management.home.index')->name('course_management.home.index');
        Volt::route('/coach-view', 'course_management.coachview.index')->name('course_management.coachview.index');
    });

    Route::middleware(['permission:coaches.manage','permission:coaches.view'])->group(function () {
        Route::get('/coaches', fn () => redirect()->to(CourseSettings::getUrl(['activeTab' => 'coaches'])))
            ->name('course_management.coaches.index');
        Route::get('/coaches/{coach}/edit', fn () => redirect()->to(CourseSettings::getUrl(['activeTab' => 'coaches'])))
            ->name('course_management.coaches.edit');
        Route::get('/coaches/{coach}', fn () => redirect()->to(CourseSettings::getUrl(['activeTab' => 'coaches'])))
            ->name('.course_management.coaches.show');
    });

    Route::middleware(['permission:coursebookings.manage','permission:coursebookings.view'])->group(function () {
        Volt::route('/bookings', 'course_management.bookings.index')->name('course_management.bookings.index');
        Volt::route('/bookings/{booking}', 'course_management.bookings.show')->name('course_management.bookings.show');
    });
    
    Route::middleware(['permission:members.manage','permission:members.view'])->group(function () {
       Volt::route('/members', 'member_management.members.index')->name('member_management.members.index');
         Volt::route('/members/{member}', 'member_management.members.show')->name('member_management.members.show');
         Volt::route('/member-departments', 'member_management.departments.index')->name('member_management.departments.index');
         Volt::route('/member-groups', 'member_management.groups.index')->name('member_management.groups.index');
            Volt::route('/membership-types', 'member_management.membership_types.index')->name('member_management.membership_types.index');
            Volt::route('/member-families', 'member_management.families.index')->name('member_management.families.index');
            Volt::route('/payment-runs', 'member_management.payment_runs.index')->name('member_management.payment_runs.index');
    });

    Route::middleware(['permission:users.manage','permission:users.view'])->group(function () {
        Volt::route('/users', 'user_management.users.index')->name('user_management.users.index');
        Volt::route('/users/{user}', 'user_management.users.show')->name('user_management.users.show');
        Volt::route('/backend_user', 'user_management.users.backend_user')->name('user_management.users.backend_user');
        Volt::route('/cards', 'user_management.cards.index')->name('user_management.cards.index');
    });

    Route::middleware(['permission:users.manage','permission:users.view.requested_membership'])->group(function () {
        Volt::route('/member_request', 'user_management.users.member_request')->name('user_management.users.member_request');
    });

    Route::middleware(['permission:news.manage'])->group(function () {
        Volt::route('/news', 'news_management.news.index')->name('news_management.news.index');
        Volt::route('/news/areas', 'news_management.areas.index')->name('news_management.areas.index');
    });
});
