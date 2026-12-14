<x-filament-widgets::widget>
    @include('filament.detail-layout-styles')

    <x-filament::section heading="Letzte Trainerabrechnungen">
        <div class="detail-layout">
            @forelse ($billings as $billing)
                <article class="detail-layout__payment">
                    <div class="detail-layout__row">
                        <div>
                            <p class="detail-layout__item-title">{{ $billing->periodLabel() }}</p>
                            <p class="detail-layout__item-meta">{{ $billing->coach->name }} · {{ $billing->total_slots }} Termine</p>
                        </div>
                        <strong>{{ number_format($billing->total_compensation, 2, ',', '.') }} €</strong>
                    </div>
                    <div class="detail-layout__compact-top">
                        <x-filament::badge color="gray">
                            {{ \App\Filament\Tables\CoachBillingTable::statusLabel($billing->status) }}
                        </x-filament::badge>
                    </div>
                </article>
            @empty
                <p class="detail-layout__empty">Keine Monatsabrechnungen vorhanden.</p>
            @endforelse
            <div>
                <x-filament::button :href="$overviewUrl" tag="a" icon="heroicon-o-list-bullet">
                    Alle Abrechnungen
                </x-filament::button>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
