<x-filament-widgets::widget>
    <x-filament::section heading="Nächster Kurstermin">
        @if ($courseSlot)
            <div class="space-y-3">
                <p class="font-semibold">{{ $courseSlot->course->title }}</p>
                <p>
                    {{ $courseSlot->date->format('d.m.Y') }} · {{ $courseSlot->start_time->format('H:i') }} Uhr
                    @if ($courseSlot->end_time)
                        – {{ $courseSlot->end_time->format('H:i') }} Uhr
                    @endif
                </p>
                @if ($detailsUrl)
                    <x-filament::button :href="$detailsUrl" tag="a" color="gray" icon="heroicon-o-eye">
                        Termindetails
                    </x-filament::button>
                @endif
                @if ($checkInUrl)
                    <x-filament::button :href="$checkInUrl" tag="a" icon="heroicon-o-qr-code">
                        Kamera-Check-in öffnen
                    </x-filament::button>
                @endif
            </div>
        @else
            <p>Kein anstehender Kurstermin vorhanden.</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
