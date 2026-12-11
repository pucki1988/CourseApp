@include('filament.detail-layout-styles')

<div class="detail-layout">
    <dl class="detail-layout__summary" aria-label="Punktestand">
        <div>
            <dt>Punktestand</dt>
            <dd>{{ $user->loyaltyAccount?->balance() ?? 0 }} Punkte</dd>
        </div>
    </dl>
    <x-filament::section heading="Transaktionen">
    <div class="detail-layout__payments">
        @forelse ($transactions as $transaction)
            <dl class="detail-layout__payment">
                <div>
                    <dt>Datum</dt>
                    <dd>{{ $transaction->created_at?->format('d.m.Y H:i') }}</dd>
                </div>
                <div>
                    <dt>Punkte</dt>
                    <dd>
                        <x-filament::badge :color="$transaction->type === 'earn' ? 'success' : 'danger'">
                            {{ $transaction->points }}
                        </x-filament::badge>
                    </dd>
                </div>
                <div>
                    <dt>Herkunft</dt>
                    <dd>{{ ucfirst($transaction->origin) }}</dd>
                </div>
            </dl>
        @empty
            <p class="detail-layout__empty">Keine Transaktionen vorhanden.</p>
        @endforelse
    </div>
    </x-filament::section>
</div>
