<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\CourseManagement;
use App\Models\Course\CourseSlot;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class NextCourseSlot extends Widget
{
    protected string $view = 'filament.widgets.next-course-slot';

    public static function canView(): bool
    {
        return CourseManagement::canAccess();
    }

    protected function getViewData(): array
    {
        abort_unless(static::canView(), 403);

        $now = now();
        $user = auth()->user();
        $query = CourseSlot::query()
            ->with('course')
            ->withCount('bookedSlots')
            ->where('status', 'active')
            ->whereNotNull('start_time')
            ->where(function (Builder $query) use ($now): void {
                $query->whereDate('date', '>', $now->toDateString())
                    ->orWhere(function (Builder $today) use ($now): void {
                        $today->whereDate('date', $now->toDateString())
                            ->where(function (Builder $times) use ($now): void {
                                $times->whereTime('start_time', '>', $now->toTimeString())
                                    ->orWhere(function (Builder $running) use ($now): void {
                                        $running->whereTime('start_time', '<=', $now->toTimeString())
                                            ->whereTime('end_time', '>', $now->toTimeString());
                                    });
                            });
                    });
            });

        if (! $user->can('courses.manage')) {
            $query->whereHas('course.coach', fn (Builder $coach): Builder => $coach->where('user_id', $user->getKey()));
        }

        /** @var CourseSlot|null $slot */
        $slot = $query->orderBy('date')->orderBy('start_time')->orderBy('id')->first();

        return [
            'courseSlot' => $slot,
            'detailsUrl' => $slot && ($user->can('courses.manage') || Gate::allows('checkin', $slot))
                ? CourseManagement::getUrl(parameters: [
                    'tableAction' => 'slotDetails',
                    'tableActionRecord' => $slot->getKey(),
                ])
                : null,
            'checkInUrl' => $slot && Gate::allows('checkin', $slot)
                ? CourseManagement::getUrl(parameters: [
                    'tableAction' => 'slotCheckIn',
                    'tableActionRecord' => $slot->getKey(),
                ])
                : null,
        ];
    }
}
