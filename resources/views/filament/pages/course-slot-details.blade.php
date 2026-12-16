@php
    $booked = $slot->bookingSlots->where('status', 'booked');
    $revenue = $booked->sum('price');
    $fees = $booked->count() * 0.5;
    $compensation = $slot->course->coach?->calculateCompensation($booked->count());
@endphp

@include('filament.detail-layout-styles')

<div class="detail-layout">
    <x-filament::section heading="Termin">
        <div class="detail-layout__item">
            <div>
                <h2 class="detail-layout__item-title">{{ $slot->course->title }}</h2>
                <p class="detail-layout__item-meta">
                    {{ $slot->date?->format('d.m.Y') ?? '–' }}
                    @if ($slot->start_time || $slot->end_time)
                        · {{ $slot->start_time?->format('H:i') ?? '–' }}–{{ $slot->end_time?->format('H:i') ?? '–' }} Uhr
                    @endif
                </p>
            </div>
            <x-filament::badge :color="$slot->status === 'active' ? 'success' : 'gray'">
                {{ $slot->status === 'active' ? 'Aktiv' : 'Abgesagt' }}
            </x-filament::badge>
        </div>

        <dl class="detail-layout__separated">
            <div>
                <dt class="text-xs font-medium text-gray-500">Trainer</dt>
                <dd class="mt-1">{{ $slot->course->coach?->name ?? '–' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500">Ort</dt>
                <dd class="mt-1">
                    {{ $slot->course->location ?: '–' }}
                    @if ($slot->course->address)
                        <span class="text-gray-500"> · {{ $slot->course->address }}</span>
                    @endif
                </dd>
            </div>
        </dl>
    </x-filament::section>

    <x-filament::section :heading="$canManageCourses ? 'Auslastung & Abrechnung' : 'Teilnahme'">
        <dl class="detail-layout__summary">
            <div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                <dt class="text-xs font-medium text-gray-500">Zusagen</dt>
                <dd class="mt-1 text-lg font-semibold">{{ $booked->count() }} / {{ $slot->capacity ?? '–' }}</dd>
            </div>
            <div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                <dt class="text-xs font-medium text-gray-500">Eingecheckt</dt>
                <dd class="mt-1 text-lg font-semibold">{{ $booked->whereNotNull('checked_in_at')->count() }}</dd>
            </div>
            @if ($canManageCourses)
            <div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                <dt class="text-xs font-medium text-gray-500">Umsatz</dt>
                <dd class="mt-1 text-lg font-semibold">{{ number_format($revenue, 2, ',', '.') }} €</dd>
            </div>
            <div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                <dt class="text-xs font-medium text-gray-500">Zahlungsgebühren</dt>
                <dd class="mt-1 text-lg font-semibold">{{ number_format($fees, 2, ',', '.') }} €</dd>
            </div>
            <div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                <dt class="text-xs font-medium text-gray-500">Netto</dt>
                <dd class="mt-1 text-lg font-semibold">{{ number_format($revenue - $fees, 2, ',', '.') }} €</dd>
            </div>
            <div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">
                <dt class="text-xs font-medium text-gray-500">Trainervergütung</dt>
                <dd class="mt-1 text-lg font-semibold">
                    {{ $compensation === null ? '–' : number_format($compensation, 2, ',', '.') . ' €' }}
                </dd>
            </div>
            @endif
        </dl>
    </x-filament::section>

    <x-filament::section heading="Buchungen">
        <div>
            @forelse ($slot->bookingSlots->whereIn('status', ['booked', 'refunded']) as $bookingSlot)
                @php
                    [$bookingStatus, $bookingColor] = match ($bookingSlot->status) {
                        'booked' => ['Gebucht', 'success'],
                        'canceled' => ['Storniert', 'gray'],
                        'refunded' => ['Erstattet', 'warning'],
                        'refund_failed' => ['Erstattung fehlgeschlagen', 'danger'],
                        default => [ucfirst(str_replace('_', ' ', $bookingSlot->status)), 'gray'],
                    };
                @endphp
                <div class="detail-layout__item">
                    <div>
                        <p class="detail-layout__item-title">{{ $bookingSlot->booking->user->name }}</p>
                        <p class="detail-layout__item-meta">
                            @if ($canManageCourses)
                                {{ number_format($bookingSlot->price, 2, ',', '.') }} €
                            @endif
                            @if ($bookingSlot->checked_in_at)
                                @if ($canManageCourses) · @endif Eingecheckt {{ $bookingSlot->checked_in_at->format('d.m.Y H:i') }}
                            @else
                                @if ($canManageCourses) · @endif Noch nicht eingecheckt
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-filament::badge :color="$bookingColor">{{ $bookingStatus }}</x-filament::badge>
                        @if (! $bookingSlot->checked_in_at && $bookingSlot->status === 'booked' && $slot->status === 'active' && \Illuminate\Support\Facades\Gate::allows('checkin', $slot))
                            <x-filament::button size="xs" wire:click="checkInBookingSlot({{ $bookingSlot->id }})"
                                :disabled="! \in_array($bookingSlot->booking->status, ['paid', 'partially_refunded'], true)">
                                Check-in
                            </x-filament::button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="detail-layout__empty">Keine Buchungen vorhanden.</p>
            @endforelse
        </div>
    </x-filament::section>

    <x-filament::section heading="Erinnerungen">
        <div class="detail-layout__payments">
            @forelse ($slot->reminders as $reminder)
                <div class="detail-layout__payment detail-layout__row">
                    <div>
                        <p class="detail-layout__item-title">
                            {{ match ($reminder->type) {
                                'info' => 'Termin-Erinnerung',
                                'min_participants_check' => 'Mindestteilnehmerprüfung',
                                default => ucfirst(str_replace('_', ' ', $reminder->type)),
                            } }}
                        </p>
                        <p class="detail-layout__item-meta">{{ $reminder->minutes_before }} Minuten vorher</p>
                    </div>
                    <div class="detail-layout__item-meta">
                        @if ($reminder->sent_at)
                            Gesendet {{ $reminder->sent_at->format('d.m.Y H:i') }}
                        @else
                            Noch nicht gesendet
                        @endif
                    </div>
                </div>
            @empty
                <p class="detail-layout__empty">Keine Erinnerungen vorhanden.</p>
            @endforelse
        </div>
    </x-filament::section>
</div>
