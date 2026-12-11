@include('filament.detail-layout-styles')

<div class="detail-layout">
    @php
        $refundedTotal = $booking->payments
            ->flatMap(fn ($payment) => $payment->refunds)
            ->where('status', 'refunded')
            ->sum('amount');
        $bookingStatus = match ($booking->status) {
            'paid' => 'Bezahlt',
            'pending' => 'Ausstehend',
            'partially_refunded' => 'Teilweise erstattet',
            'refunded' => 'Erstattet',
            default => ucfirst(str_replace('_', ' ', $booking->status)),
        };
    @endphp

    <dl class="detail-layout__summary" aria-label="Zusammenfassung">
        <div>
            <dt>Buchung</dt>
            <dd>{{ number_format((float) $booking->total_price, 2, ',', '.') }} €</dd>
        </div>
        <div>
            <dt>Erstattungen</dt>
            <dd>− {{ number_format((float) $refundedTotal, 2, ',', '.') }} €</dd>
        </div>
        <div>
            <dt>Gesamt</dt>
            <dd>{{ number_format((float) $booking->total_price - (float) $refundedTotal, 2, ',', '.') }} €</dd>
        </div>
    </dl>

    <div class="detail-layout__pair">
    <x-filament::section heading="Buchung">
        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-gray-500">Buchungsnummer</dt>
                <dd class="mt-1 font-medium">{{ $booking->id }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500">Datum</dt>
                <dd class="mt-1">{{ $booking->created_at?->format('d.m.Y H:i') ?? '–' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500">Kurs</dt>
                <dd class="mt-1 font-medium">{{ $booking->course->title }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500">Buchungsstatus</dt>
                <dd class="mt-1">
                    <x-filament::badge :color="$booking->status === 'paid' ? 'success' : ($booking->status === 'pending' ? 'danger' : 'gray')">
                        {{ $bookingStatus }}
                    </x-filament::badge>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500">Zahlungsstatus</dt>
                <dd class="mt-1">{{ ucfirst(str_replace('_', ' ', $booking->payment_status ?? '–')) }}</dd>
            </div>
            @if ($booking->payment_transaction_id)
                <div>
                    <dt class="text-xs font-medium text-gray-500">Transaktionsnummer</dt>
                    <dd class="mt-1 break-all">{{ $booking->payment_transaction_id }}</dd>
                </div>
            @endif
            @if ($booking->checkout_url)
                <div>
                    <dt class="text-xs font-medium text-gray-500">Checkout</dt>
                    <dd class="mt-1 break-all">{{ $booking->checkout_url }}</dd>
                </div>
            @endif
        </dl>
    </x-filament::section>

    <x-filament::section heading="Kunde">
        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-gray-500">Name</dt>
                <dd class="mt-1 font-medium">{{ $booking->user->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500">E-Mail</dt>
                <dd class="mt-1">{{ $booking->user->email ?? '–' }}</dd>
            </div>
            <div class="detail-layout__wide">
                <dt class="text-xs font-medium text-gray-500">Rollen</dt>
                <dd class="detail-layout__badges">
                    @forelse ($booking->user->getRoleNames() as $role)
                        <x-filament::badge>{{ $role }}</x-filament::badge>
                    @empty
                        <span class="text-gray-500">Keine Rollen</span>
                    @endforelse
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500">Treuepunkte eingelöst</dt>
                <dd class="mt-1">
                    <x-filament::badge :color="$booking->points_restored ? 'danger' : 'success'">
                        {{ $booking->redeemed_points ?? 0 }}
                    </x-filament::badge>
                    @if ($booking->points_restored)
                        <span class="ml-1 text-xs text-gray-500">zurückerstattet</span>
                    @endif
                </dd>
            </div>
        </dl>
    </x-filament::section>
    </div>

    @if ($booking->coupon_code || $booking->coupon_discount || $booking->coupon_usage_id)
        <x-filament::section heading="Coupon">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-gray-500">Code</dt>
                    <dd class="mt-1 font-medium">{{ $booking->coupon_code ?: '–' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500">Rabatt</dt>
                    <dd class="mt-1">
                        {{ $booking->coupon_discount === null ? '–' : number_format((float) $booking->coupon_discount, 2, ',', '.') . ' €' }}
                    </dd>
                </div>
                @if ($booking->coupon_usage_id)
                    <div>
                        <dt class="text-xs font-medium text-gray-500">Coupon-Verwendung</dt>
                        <dd class="mt-1">{{ $booking->coupon_usage_id }}</dd>
                    </div>
                @endif
            </dl>
        </x-filament::section>
    @endif

    <x-filament::section heading="Gebuchte Termine">
        <div class="divide-y divide-gray-200 dark:divide-white/10">
            @forelse ($booking->bookingSlots as $bookingSlot)
                <div class="detail-layout__item">
                    <div>
                        <p class="detail-layout__item-title">{{ $bookingSlot->slot->course->title }}</p>
                        <p class="detail-layout__item-meta">
                            {{ $bookingSlot->slot->date?->format('d.m.Y') ?? '–' }}
                            · {{ $bookingSlot->slot->start_time?->format('H:i') ?? '–' }}
                            @if ($booking->booking_type === 'per_slot')
                                · {{ number_format((float) $bookingSlot->price, 2, ',', '.') }} €
                            @endif
                            @if ($bookingSlot->checked_in_at)
                                · Eingecheckt {{ $bookingSlot->checked_in_at->format('d.m.Y H:i') }}
                            @endif
                        </p>
                    </div>

                    @if ($bookingSlot->checked_in_at)
                        <x-filament::badge color="success">Eingecheckt</x-filament::badge>
                    @elseif ($bookingSlot->status === 'booked' && $bookingSlot->slot->status === 'active' && \Illuminate\Support\Facades\Gate::allows('checkin', $bookingSlot->slot))
                        <x-filament::button
                            size="xs"
                            wire:click="checkInBookingSlot({{ $bookingSlot->id }})"
                            :disabled="! \in_array($booking->status, ['paid', 'partially_refunded'], true)"
                        >
                            Check-in
                        </x-filament::button>
                    @else
                        <x-filament::badge color="gray">
                            {{ $bookingSlot->status === 'booked' ? 'Noch nicht eingecheckt' : ucfirst(str_replace('_', ' ', $bookingSlot->status)) }}
                        </x-filament::badge>
                    @endif
                </div>
            @empty
                <p class="detail-layout__empty">Keine Termine zu dieser Buchung gefunden.</p>
            @endforelse
        </div>
    </x-filament::section>

    <x-filament::section heading="Zahlungen">
        <div class="detail-layout__payments">
            @forelse ($booking->payments as $payment)
                <div class="detail-layout__payment">
                    <dl class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-gray-500">Datum</dt>
                            <dd class="mt-1">{{ $payment->created_at?->format('d.m.Y H:i') ?? '–' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-500">Provider</dt>
                            <dd class="mt-1">{{ $payment->provider ?: '–' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-500">Zahlungsart</dt>
                            <dd class="mt-1">{{ $payment->method ?: '–' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-500">Betrag</dt>
                            <dd class="mt-1">{{ number_format((float) $payment->amount, 2, ',', '.') }} {{ $payment->currency ?? 'EUR' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-500">Status</dt>
                            <dd class="mt-1">
                                <x-filament::badge :color="$payment->status === 'paid' ? 'success' : ($payment->status === 'canceled' ? 'danger' : 'gray')">
                                    {{ ucfirst(str_replace('_', ' ', $payment->status)) }}
                                </x-filament::badge>
                            </dd>
                        </div>
                        @if ($payment->reference)
                            <div>
                                <dt class="text-xs font-medium text-gray-500">Referenz</dt>
                                <dd class="mt-1 break-all">{{ $payment->reference }}</dd>
                            </div>
                        @endif
                        @if ($payment->provider_payment_id)
                            <div>
                                <dt class="text-xs font-medium text-gray-500">Provider-Zahlungsnummer</dt>
                                <dd class="mt-1 break-all">{{ $payment->provider_payment_id }}</dd>
                            </div>
                        @endif
                        @if ($payment->paid_at)
                            <div>
                                <dt class="text-xs font-medium text-gray-500">Bezahlt am</dt>
                                <dd class="mt-1">{{ $payment->paid_at->format('d.m.Y H:i') }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($payment->refunds->isNotEmpty())
                        <div class="detail-layout__payment-refunds">
                            <h4 class="detail-layout__refund-heading">Rückerstattungen</h4>
                            <div>
                                @foreach ($payment->refunds as $refund)
                                    <dl class="detail-layout__refund">
                                        <div>
                                            <dt class="text-xs font-medium text-gray-500">Betrag</dt>
                                            <dd class="mt-1">{{ number_format((float) $refund->amount, 2, ',', '.') }} {{ $refund->currency }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-medium text-gray-500">Status</dt>
                                            <dd class="mt-1">
                                                <x-filament::badge :color="$refund->status === 'refunded' ? 'success' : ($refund->status === 'failed' || $refund->status === 'canceled' ? 'danger' : 'gray')">
                                                    {{ ucfirst(str_replace('_', ' ', $refund->status)) }}
                                                </x-filament::badge>
                                            </dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-medium text-gray-500">Datum</dt>
                                            <dd class="mt-1">{{ $refund->completed_at?->format('d.m.Y H:i') ?? '–' }}</dd>
                                        </div>
                                        @if ($refund->provider_refund_id)
                                            <div class="detail-layout__wide">
                                                <dt class="text-xs font-medium text-gray-500">Provider-Refundnummer</dt>
                                                <dd class="mt-1 break-all">{{ $refund->provider_refund_id }}</dd>
                                            </div>
                                        @endif
                                    </dl>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <p class="detail-layout__empty">Keine Zahlungen vorhanden.</p>
            @endforelse
        </div>
    </x-filament::section>

    @if ($booking->refunds->isNotEmpty())
        <x-filament::section heading="Buchungserstattungen">
            <div class="divide-y divide-gray-200 dark:divide-white/10">
                @foreach ($booking->refunds as $refund)
                    <dl class="detail-layout__refund">
                        <div>
                            <dt class="text-xs font-medium text-gray-500">Betrag</dt>
                            <dd class="mt-1">{{ number_format((float) $refund->amount, 2, ',', '.') }} €</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-500">Status</dt>
                            <dd class="mt-1">{{ ucfirst(str_replace('_', ' ', $refund->status)) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-500">Datum</dt>
                            <dd class="mt-1">{{ $refund->refunded_at?->format('d.m.Y H:i') ?? '–' }}</dd>
                        </div>
                        @if ($refund->reason)
                            <div class="detail-layout__wide">
                                <dt class="text-xs font-medium text-gray-500">Grund</dt>
                                <dd class="mt-1">{{ $refund->reason }}</dd>
                            </div>
                        @endif
                    </dl>
                @endforeach
            </div>
        </x-filament::section>
    @endif

</div>
