<x-filament-panels::page>
    <div class="flex flex-wrap gap-2">
        @can('users.view')
            <x-filament::button
                :color="$activeTab === 'users' ? 'primary' : 'gray'"
                :outlined="$activeTab !== 'users'"
                wire:click="setActiveTab('users')"
            >
                Benutzer
            </x-filament::button>
        @endcan

        @can('users.view.requested_membership')
            <x-filament::button
                :color="$activeTab === 'requests' ? 'primary' : 'gray'"
                :outlined="$activeTab !== 'requests'"
                wire:click="setActiveTab('requests')"
            >
                Mitgliedsanfragen
                <x-filament::badge color="warning">
                    {{ $this->memberRequestCount() }}
                </x-filament::badge>
            </x-filament::button>
        @endcan
    </div>

    {{ $this->table }}
</x-filament-panels::page>
