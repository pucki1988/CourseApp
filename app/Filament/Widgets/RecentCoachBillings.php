<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\CourseManagement;
use App\Models\Coach\CoachMonthlyBilling;
use Filament\Widgets\Widget;

class RecentCoachBillings extends Widget
{
    protected string $view = 'filament.widgets.recent-coach-billings';

    public static function canView(): bool
    {
        return CourseManagement::canAccess();
    }

    protected function getViewData(): array
    {
        abort_unless(static::canView(), 403);

        return [
            'billings' => CoachMonthlyBilling::query()
                ->accessibleBy(auth()->user())
                ->with('coach')
                ->orderByDesc('year')
                ->orderByDesc('month')
                ->orderByDesc('id')
                ->limit(3)
                ->get(),
            'overviewUrl' => CourseManagement::getUrl(parameters: ['activeTab' => 'coach-billings']),
        ];
    }
}
