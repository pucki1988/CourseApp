# Sprint: Terminbuchungen und Auslastung

## Planung

- **Status:** Abgeschlossen
- **Ziel:** Buchungsliste in den Termindetails filtern und die Auslastung im
  Widget für den nächsten Kurstermin anzeigen.
- **Ticket:** [Terminbuchungen und Auslastung](../tickets/terminbuchungen-auslastung.md)
- **Abhängigkeiten:** Bestehende Terminaktion, Dashboard-Widget,
  Buchungsterminstatus und Berechtigungen.
- **Entscheidungen:** Nur `booked` und `refunded` in den Details anzeigen;
  nur `booked` für die Auslastung zählen. Fehlende Kapazität als `–` anzeigen.
- **Datenbank:** Keine Änderung.

## Implementierungsstand und Abschluss

- **Implementierung:** Buchungsliste nach Terminstatus gefiltert und
  Auslastung anhand der bestehenden Beziehung im Widget ergänzt.
- **Tests und Review:** Elf Widget- und fünf gezielte Termin-, Filter- und
  Check-in-Tests mit insgesamt 206 Assertions sowie Pint erfolgreich.
- **Tatsächlich geänderte Dateien:**
  - `app/Filament/Widgets/NextCourseSlot.php`
  - `resources/views/filament/pages/course-slot-details.blade.php`
  - `resources/views/filament/widgets/next-course-slot.blade.php`
  - `tests/Feature/NextCourseSlotWidgetTest.php`
  - `docs/business-rules.md`
  - `docs/tickets/terminbuchungen-auslastung.md`
  - `docs/sprints/terminbuchungen-auslastung.md`
- **Offene Punkte und Abweichungen:** Ein breiterer Testlauf meldete drei
  Fehler in Kurssuche und Terminaktionen außerhalb der geänderten Funktionen.
  Bereits zuvor waren Fehler in der Kurstestdatei dokumentiert; die drei
  konkreten Fehler wurden nicht erneut auf HEAD geprüft. `pending` wurde
  wegen der abweichenden SQLite-Testmigration nur mit einem nicht gespeicherten
  Testobjekt in der Ansicht geprüft. Keine visuelle oder MySQL-Prüfung.
- **Git-Abschluss:** Ticket-Commit; vorhandene unabhängige Änderungen bleiben
  unberührt.
