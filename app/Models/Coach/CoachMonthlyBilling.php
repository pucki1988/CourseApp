<?php

namespace App\Models\Coach;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoachMonthlyBilling extends Model
{
    protected $fillable = [
        'coach_id',
        'year',
        'month',
        'period_start',
        'period_end',
        'total_slots',
        'total_compensation',
        'status',
        'mail_recipient',
        'mail_sent_at',
        'notes',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'mail_sent_at' => 'datetime',
        'total_compensation' => 'decimal:2',
    ];

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->can('courses.manage')) {
            return $query;
        }

        return $query->whereHas('coach', fn (Builder $coach): Builder => $coach->where('user_id', $user->getKey()));
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CoachMonthlyBillingItem::class);
    }

    public function periodLabel(): string
    {
        return now()
            ->startOfMonth()
            ->setYear($this->year)
            ->setMonth($this->month)
            ->locale('de')
            ->translatedFormat('F Y');
    }
}
