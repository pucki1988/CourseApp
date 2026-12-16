<x-filament-widgets::widget>
    @include('filament.detail-layout-styles')

    <x-filament::section heading="Nächster Kurstermin">
        @if ($courseSlot)
            <div class="detail-layout">
                <div class="detail-layout__payment">
                    <p class="detail-layout__item-title">{{ $courseSlot->course->title }}</p>
                    <dl class="detail-layout__compact-top">
                        <div>
                            <dt>Datum</dt>
                            <dd>{{ $courseSlot->date->format('d.m.Y') }}</dd>
                        </div>
                        <div>
                            <dt>Uhrzeit</dt>
                            <dd>
                                {{ $courseSlot->start_time->format('H:i') }} Uhr
                                @if ($courseSlot->end_time)
                                    – {{ $courseSlot->end_time->format('H:i') }} Uhr
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Auslastung</dt>
                            <dd>{{ $courseSlot->booked_slots_count }} / {{ $courseSlot->capacity ?? '–' }}</dd>
                        </div>
                    </dl>
                </div>
                <div class="detail-layout__badges">
                    @if ($detailsUrl)
                        <x-filament::button :href="$detailsUrl" tag="a" color="gray" icon="heroicon-o-eye">
                            Termindetails
                        </x-filament::button>
                    @endif
                    @if ($checkInUrl)
                        <x-filament::button :href="$checkInUrl" tag="a" icon="heroicon-o-qr-code">
                            CheckIn 
                        </x-filament::button>
                    @endif
                </div>
            </div>
        @else
            <p class="detail-layout detail-layout__empty">Kein anstehender Kurstermin vorhanden.</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
