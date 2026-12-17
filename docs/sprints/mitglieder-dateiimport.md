# Sprint: Mitglieder-Dateiimport

## Planung

- **Status:** Abgeschlossen
- **Ziel:** CSV- und XLSX-Dateien mit Vorschau sicher importieren.
- **Ticket:** [Mitglieder per Datei importieren](../tickets/mitglieder-dateiimport.md)
- **Abhängigkeiten:** Mitgliederverwaltung, Gruppen und Sparten, OpenSpout.
- **Datenbank:** Keine Änderung vorgesehen.
- **Entscheidung:** XLSX-Dateien dürfen nur ein Tabellenblatt enthalten.
- **Entscheidung:** Höchstens 5.000 nichtleere Datenzeilen pro Datei.
- **Entscheidung:** Dateiimport nur mit privatem lokalem Livewire-Uploadspeicher.

## Implementierungsstand und Abschluss

- **Implementierung:** CSV-/XLSX-Dateiimport mit Vorlage, Validierung,
  Vorschau, Bestätigung und Abgleich anhand der MySQL-Kollation.
- **Tests und Review:** 31 gezielte Tests mit 189 Assertions und Pint
  erfolgreich. MySQL wurde mit synthetischen Daten in sitzungsgebundenen
  temporären Tabellen getestet.
- **Tatsächlich geänderte Dateien:**
  - `app/Exceptions/MemberFileImportException.php`
  - `app/Filament/Pages/MemberFileImportPage.php`
  - `app/Filament/Pages/MemberManagement.php`
  - `app/Services/Member/MemberFileImport.php`
  - `resources/views/filament/pages/member-file-import.blade.php`
  - `tests/Feature/MemberFileImportTest.php`
  - `docs/domain-model.md`
  - `docs/business-rules.md`
  - `docs/features/mitglieder-dateiimport.md`
  - `docs/tickets/mitglieder-dateiimport.md`
  - `docs/sprints/mitglieder-dateiimport.md`
- **Offene Punkte und Abweichungen:** Keine separate visuelle Prüfung. Der
  bestehende Vereinssoftware-Import bleibt unverändert und kann weiterhin
  aktive Mitglieder löschen, die in seiner Quelle nicht enthalten sind.
  Eine andere MySQL-Kollation als `utf8mb4_unicode_ci` wird abgelehnt.
- **Git-Abschluss:** Ticket-Commit.
