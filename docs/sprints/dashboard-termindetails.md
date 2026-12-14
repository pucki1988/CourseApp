# Sprint: Dashboard-Termindetails

## Planung

- **Status:** Abgeschlossen
- **Ziel:** Die bestehenden Termindetails über das Dashboard-Widget öffnen.
- **Ticket:** [Termindetails über das Dashboard-Widget](../tickets/dashboard-termindetails.md)
- **Abhängigkeiten:** Widget für den nächsten Kurstermin, Terminaktion und
  deren bestehende Zugriffskontrolle.
- **Entscheidungen:** Bestehende Berechtigungen bleiben unverändert. Laufende
  Termine sind über den Direkteinstieg ebenso erreichbar.
- **Datenbank:** Keine Änderung.

## Implementierungsstand und Abschluss

- **Implementierung:** Detail-Button im Widget mit Direkteinstieg in die
  bestehende Terminaktion und unveränderten Berechtigungen.
- **Tests und Review:** Widget-, Detail-, Filter- und Check-in-Tests sowie
  Pint-Prüfung der Widget- und Kursseite und Widget-Tests erfolgreich.
- **Tatsächlich geänderte Dateien:**
  - `app/Filament/Pages/CourseManagement.php`
  - `app/Filament/Tables/CourseSlotTable.php`
  - `app/Filament/Widgets/NextCourseSlot.php`
  - `resources/views/filament/widgets/next-course-slot.blade.php`
  - `tests/Feature/NextCourseSlotWidgetTest.php`
  - `docs/business-rules.md`
  - `docs/tickets/dashboard-termindetails.md`
  - `docs/sprints/dashboard-termindetails.md`
- **Offene Punkte:** Keine gesonderte Browser- oder MySQL-Prüfung.
- **Git-Abschluss:** Ticket-Commit; eine bereits vorhandene unabhängige
  Textänderung am Check-in-Button bleibt uncommittet.
