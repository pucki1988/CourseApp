@include('filament.detail-layout-styles')

<div class="detail-layout">
    <x-filament::section heading="Trainerabrechnung">
        <dl class="detail-layout__summary">
            <div><dt>Monat</dt><dd>{{ $billing->periodLabel() }}</dd></div>
            <div><dt>Trainer</dt><dd>{{ $billing->coach->name }}</dd></div>
            <div><dt>Termine</dt><dd>{{ $billing->total_slots }}</dd></div>
            <div><dt>Gesamtauszahlung</dt><dd>{{ number_format($billing->total_compensation, 2, ',', '.') }} €</dd></div>
            <div><dt>Status</dt><dd>{{ \App\Filament\Tables\CoachBillingTable::statusLabel($billing->status) }}</dd></div>
            <div><dt>Versendet am</dt><dd>{{ $billing->mail_sent_at?->format('d.m.Y H:i') ?? '–' }}</dd></div>
        </dl>
        @if ($billing->notes)
            <div class="detail-layout__separated">Hinweis: {{ $billing->notes }}</div>
        @endif
    </x-filament::section>

    <x-filament::section heading="Terminpositionen">
        @forelse ($billing->items as $item)
            <div class="detail-layout__item">
                <div>
                    <p class="detail-layout__item-title">{{ $item->course_title }}</p>
                    <p class="detail-layout__item-meta">
                        {{ $item->date->format('d.m.Y') }} · {{ $item->start_time?->format('H:i') ?? '–' }}–{{ $item->end_time?->format('H:i') ?? '–' }}
                    </p>
                </div>
                <div>
                    <div>Teilnehmer: {{ $item->participant_count }}</div>
                    <strong>{{ number_format($item->compensation, 2, ',', '.') }} €</strong>
                </div>
            </div>
        @empty
            <p class="detail-layout__empty">Keine Terminpositionen vorhanden.</p>
        @endforelse
    </x-filament::section>
</div>
