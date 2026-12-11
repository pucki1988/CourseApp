<x-filament-panels::page>
    <div class="flex flex-wrap gap-2">
        @foreach ([
            'coupons' => 'Rabattcodes',
            'vouchers' => 'Gutscheine',
            'coaches' => 'Trainer',
            'sport-types' => 'Sportarten',
            'equipment' => 'Ausrüstung',
        ] as $tab => $label)
            @if ($this->canViewTab($tab))
                <x-filament::button
                    :color="$activeTab === $tab ? 'primary' : 'gray'"
                    :outlined="$activeTab !== $tab"
                    wire:click="setActiveTab('{{ $tab }}')"
                >
                    {{ $label }}
                </x-filament::button>
            @endif
        @endforeach
    </div>

    {{ $this->table }}
</x-filament-panels::page>
