<x-filament-panels::page>
    <div class="flex flex-wrap gap-2">
        @foreach (['departments' => 'Sparten', 'groups' => 'Gruppen', 'membership-types' => 'Mitgliedschaftstypen'] as $tab => $label)
            <x-filament::button
                :color="$activeTab === $tab ? 'primary' : 'gray'"
                :outlined="$activeTab !== $tab"
                wire:click="setActiveTab('{{ $tab }}')"
            >
                {{ $label }}
            </x-filament::button>
        @endforeach
    </div>

    {{ $this->table }}
</x-filament-panels::page>
