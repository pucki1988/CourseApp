<x-filament-panels::page>
    <div class="flex flex-wrap gap-2">
        <x-filament::button :color="$activeTab === 'courses' ? 'primary' : 'gray'" wire:click="setActiveTab('courses')">
            Kurse
        </x-filament::button>
        <x-filament::button :color="$activeTab === 'slots' ? 'primary' : 'gray'" wire:click="setActiveTab('slots')">
            Termine
        </x-filament::button>
        @if ($this->canViewBookings())
            <x-filament::button :color="$activeTab === 'bookings' ? 'primary' : 'gray'" wire:click="setActiveTab('bookings')">
                Buchungen
            </x-filament::button>
        @endif
        @if ($this->canViewCoachBillings())
            <x-filament::button :color="$activeTab === 'coach-billings' ? 'primary' : 'gray'" wire:click="setActiveTab('coach-billings')">
                {{ $this->canManageCourses() ? 'Trainerabrechnungen' : 'Meine Abrechnungen' }}
            </x-filament::button>
        @endif
    </div>
    {{ $this->table }}
</x-filament-panels::page>
