<x-filament-widgets::widget>
    <x-filament::section heading="Letzte Trainerabrechnungen">
        <div class="space-y-4">
            @forelse ($billings as $billing)
                <div>
                    <p class="font-semibold">{{ $billing->periodLabel() }} · {{ $billing->coach->name }}</p>
                    <p>{{ $billing->total_slots }} Termine · {{ number_format($billing->total_compensation, 2, ',', '.') }} €</p>
                    <p>{{ \App\Filament\Tables\CoachBillingTable::statusLabel($billing->status) }}</p>
                </div>
            @empty
                <p>Keine Monatsabrechnungen vorhanden.</p>
            @endforelse
            <x-filament::button :href="$overviewUrl" tag="a" icon="heroicon-o-list-bullet">
                Alle Abrechnungen
            </x-filament::button>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
