<x-filament-panels::page>
    <div class="space-y-6">
        <p>Die Vorlage enthält die benötigten Spalten. CSV-Dateien müssen UTF-8 und Semikolon als Trennzeichen verwenden. Excel-Dateien müssen im XLSX-Format vorliegen und dürfen nur ein Tabellenblatt enthalten.</p>
        <p>Eine Datei darf höchstens 5.000 Datenzeilen enthalten. Die externe ID ist immer erforderlich. Für neue Mitglieder sind zusätzlich Vorname, Nachname, Geburtsdatum, Straße, PLZ, Ort und Geschlecht erforderlich. Das Eintrittsdatum ist optional.</p>
        <p>Datumsangaben: TT.MM.JJJJ oder JJJJ-MM-TT. Geschlecht: weiblich, männlich oder divers. Mehrere Gruppen oder Sparten mit | trennen. Leere Felder erhalten vorhandene Werte.</p>
        <p>Externe ID und PLZ in Excel als Text formatieren, damit führende Nullen erhalten bleiben.</p>
        <p>Der separate Import aus der Vereinssoftware kann aktive Mitglieder später löschen, wenn deren externe ID dort nicht vorhanden ist.</p>

        <x-filament::button wire:click="downloadTemplate" color="gray">
            Vorlage herunterladen
        </x-filament::button>

        @if (! $this->hasPrivateStorage())
            <p role="alert">Der Import ist nicht verfügbar. Er benötigt den privaten lokalen Dateispeicher. Bitte wende dich an die Administration.</p>
        @else
        <div>
            <label for="member-import-file">CSV- oder Excel-Datei</label>
            <input id="member-import-file" type="file" wire:model="file" accept=".csv,.xlsx" class="block mt-2">
            @error('file') <p role="alert">{{ $message }}</p> @enderror
        </div>

        <x-filament::button wire:click="previewFile" wire:loading.attr="disabled" wire:target="file,previewFile">
            Datei prüfen
        </x-filament::button>

        @if ($previewCounts)
            <p>{{ $previewCounts['new'] }} neu, {{ $previewCounts['changed'] }} geändert, {{ $previewCounts['unchanged'] }} unverändert.</p>
        @endif

        @if ($importErrors)
            <div role="alert">
                <p>Der Import enthält Fehler:</p>
                <ul>
                    @foreach ($importErrors as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($fingerprint)
            <x-filament::button wire:click="confirmImport" wire:loading.attr="disabled" wire:target="confirmImport">
                Import bestätigen
            </x-filament::button>
        @endif

        @if ($file)
            <x-filament::button wire:click="cancelImport" color="gray">Abbrechen</x-filament::button>
        @endif
        @endif
    </div>
</x-filament-panels::page>
