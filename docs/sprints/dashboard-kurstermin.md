# Sprint: Dashboard-Kurstermin

## Planung

- **Status:** Abgeschlossen
- **Ziel:** Nächsten relevanten Kurstermin auf dem Dashboard mit schnellem
  Zugriff auf den bestehenden Kamera-Check-in anzeigen.
- **Ticket:** [Dashboard: nächster Kurstermin und Kamera-Check-in](../tickets/dashboard-naechster-kurstermin.md)
- **Abhängigkeiten:** Filament-Dashboard, Trainer-Kurs-Zuordnung,
  Kursverwaltungsrecht, Check-in-Policy und bestehende Terminaktion.
- **Entscheidungen:** `courses.manage` hat Vorrang vor dem Trainerprofil;
  laufende Termine bleiben bis zum Ende sichtbar, ohne Endzeit nur bis zum
  Beginn. Der Scanner ist für alle entsprechend Berechtigten verfügbar.
- **Datenbank:** Keine Änderung.

## Implementierungsstand und Abschluss

- **Implementierung:** Widget für den nächsten aktiven Termin mit
  rollenabhängiger Sicht, Leerzustand und direktem Einstieg in den bestehenden
  Kamera-Check-in.
- **Tests und Review:** Zwölf gezielte Tests mit 168 Assertions erfolgreich;
  Pint-Prüfung für neue PHP-Dateien und die Kursseite erfolgreich. Bestehende
  Check-in- und Filtertests erfolgreich; keine Migration.
- **Tatsächlich geänderte Dateien:**
  - `app/Filament/Pages/CourseManagement.php`
  - `app/Filament/Tables/CourseSlotTable.php`
  - `app/Filament/Widgets/NextCourseSlot.php`
  - `resources/views/filament/widgets/next-course-slot.blade.php`
  - `tests/Feature/NextCourseSlotWidgetTest.php`
  - `docs/business-rules.md`
  - `docs/tickets/dashboard-naechster-kurstermin.md`
  - `docs/sprints/dashboard-kurstermin.md`
- **Offene Punkte:** Physischer Kamerascan im Zielbrowser und gesonderte
  MySQL-Prüfung nicht durchgeführt; der Scanner selbst wurde nicht verändert.
- **Git-Abschluss:** Ticket-Commit.
